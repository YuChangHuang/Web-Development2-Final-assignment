<?php

namespace App\Services;

use App\Config;
use App\Models\UserModel;
use App\Repositories\EventRepository;
use App\Repositories\PremiumRepository;
use Stripe\Checkout\Session;
use Stripe\HttpClient\CurlClient;
use Stripe\Stripe;
use Stripe\Webhook;

/**
 * Selling the personal sizing report with Stripe Checkout.
 *
 * Two products:
 *   single  EUR 9.99  one report (one credit)
 *   pass    EUR 19    unlimited reports and setup numbers everywhere for 6 months
 *
 * A purchase is granted by whichever arrives first: the buyer coming back to /premium
 * (verifyCheckoutSessionAndGrant) or Stripe's webhook (handleWebhook). Both go through
 * fulfil(), which records the payment once and grants once.
 */
class StripePremiumService
{
    public const PASS_MONTHS = 6;

    public const PRODUCTS = [
        'single' => [
            'cents' => 999,
            'name' => 'Ride Lab personal sizing report',
            'description' => 'One report: your best size of every bike, with stem, spacers, saddle height and bar width.',
        ],
        'pass' => [
            'cents' => 1900,
            'name' => 'Ride Lab sizing pass (6 months)',
            'description' => 'Unlimited sizing reports and setup numbers on every fit page for 6 months. Does not renew.',
        ],
    ];

    private PremiumRepository $premium;

    public function __construct()
    {
        $this->premium = new PremiumRepository();
    }

    private function stripe(): void
    {
        $secret = Config::stripeSecretKey();
        if ($secret === '') {
            throw new \RuntimeException('Payments are not set up yet.');
        }
        Stripe::setApiKey($secret);
        $http = CurlClient::instance();
        $http->setTimeout(30);
        $http->setConnectTimeout(15);
    }

    /**
     * @return array{url: string, session_id: string}
     */
    public function createCheckoutSession(UserModel $user, string $product): array
    {
        if (!isset(self::PRODUCTS[$product])) {
            throw new \InvalidArgumentException('Unknown product.');
        }
        $this->stripe();
        $p = self::PRODUCTS[$product];
        $priceId = Config::stripePriceId($product);
        $lineItem = $priceId !== ''
            ? ['price' => $priceId, 'quantity' => 1]
            : ['price_data' => [
                'currency' => 'eur',
                'unit_amount' => $p['cents'],
                // Consumer prices include VAT; with Stripe Tax on, it is taken out of this amount, not added.
                'tax_behavior' => 'inclusive',
                'product_data' => ['name' => $p['name'], 'description' => $p['description']],
            ], 'quantity' => 1];

        $session = Session::create(self::sessionParams($user, $product, $lineItem));

        $id = (string) ($session->id ?? '');
        $url = (string) ($session->url ?? '');
        if ($id === '' || $url === '') {
            throw new \RuntimeException('Stripe did not return a checkout page.');
        }
        return ['url' => $url, 'session_id' => $id];
    }

    /**
     * Checkout Session parameters. Stripe emails the receipt to receipt_email (also turn on
     * "Successful payments" under Settings > Customer emails in the Stripe dashboard).
     *
     * @param array<string, mixed> $lineItem
     * @return array<string, mixed>
     */
    public static function sessionParams(UserModel $user, string $product, array $lineItem): array
    {
        $meta = ['user_id' => (string) $user->id, 'product' => $product];
        $params = [
            'mode' => 'payment',
            'line_items' => [$lineItem],
            'success_url' => Config::appPublicUrl() . '/premium?session_id={CHECKOUT_SESSION_ID}',
            'cancel_url' => Config::appPublicUrl() . '/premium?cancelled=1',
            'client_reference_id' => (string) $user->id,
            'customer_email' => $user->email,
            'locale' => 'auto',
            'metadata' => $meta,
            'payment_intent_data' => ['metadata' => $meta, 'receipt_email' => $user->email],
        ];
        if (Config::stripeFlag('INVOICES')) {
            // A proper numbered invoice, which EU business buyers need for their VAT.
            $params['invoice_creation'] = [
                'enabled' => true,
                'invoice_data' => ['metadata' => $meta, 'description' => self::PRODUCTS[$product]['name']],
            ];
        }
        if (Config::stripeFlag('AUTOMATIC_TAX')) {
            // Stripe Tax adds the right VAT for the buyer's country; Checkout asks for the address it needs.
            $params['automatic_tax'] = ['enabled' => true];
            $params['billing_address_collection'] = 'required';
        }
        if (Config::stripeFlag('TAX_ID')) {
            // Stripe saves the VAT number on a customer, so Checkout must create one.
            $params['tax_id_collection'] = ['enabled' => true];
            $params['customer_creation'] = 'always';
        }
        return $params;
    }

    /**
     * Called when the buyer comes back from Stripe. Asks Stripe for the session, so it does not
     * trust anything in the URL. Returns false when the session is not paid or not this user's.
     */
    public function verifyCheckoutSessionAndGrant(int $userId, string $sessionId): bool
    {
        $this->stripe();
        $session = Session::retrieve($sessionId)->toArray();
        if ((int) ($session['metadata']['user_id'] ?? $session['client_reference_id'] ?? 0) !== $userId) {
            return false;
        }
        if (($session['payment_status'] ?? '') !== 'paid') {
            return false;
        }
        $this->fulfil($session);
        return true;
    }

    /**
     * Stripe webhook. Checks the signature, then handles:
     *   checkout.session.completed / checkout.session.async_payment_succeeded  grant the purchase
     *   charge.refunded                                                       take it back
     *
     * @return string what happened, for the response body and logs
     * @throws \UnexpectedValueException|\Stripe\Exception\SignatureVerificationException on a bad payload or signature
     */
    public function handleWebhook(string $payload, string $signature): string
    {
        $secret = Config::stripeWebhookSecret();
        if ($secret === '') {
            throw new \RuntimeException('STRIPE_WEBHOOK_SECRET is not set.');
        }
        $event = Webhook::constructEvent($payload, $signature, $secret)->toArray();
        $object = $event['data']['object'] ?? [];

        switch ($event['type'] ?? '') {
            case 'checkout.session.completed':
            case 'checkout.session.async_payment_succeeded':
                if (($object['payment_status'] ?? '') !== 'paid') {
                    return 'waiting for payment';
                }
                return $this->fulfil($object) ? 'granted' : 'already granted';
            case 'charge.refunded':
                $pi = (string) ($object['payment_intent'] ?? '');
                // Only a full refund takes the purchase back.
                if ($pi === '' || empty($object['refunded'])) {
                    return 'partial refund ignored';
                }
                return $this->premium->refund($pi, self::PASS_MONTHS) ? 'refunded' : 'unknown payment';
            default:
                return 'ignored';
        }
    }

    /**
     * @param array<string, mixed> $session a Checkout Session as an array
     * @return bool true when this call granted the purchase, false when it was granted before
     */
    private function fulfil(array $session): bool
    {
        $userId = (int) ($session['metadata']['user_id'] ?? $session['client_reference_id'] ?? 0);
        $product = (string) ($session['metadata']['product'] ?? '');
        if ($userId < 1 || !isset(self::PRODUCTS[$product])) {
            throw new \UnexpectedValueException('Checkout session without a user or product.');
        }
        $pi = $session['payment_intent'] ?? null;
        if (is_array($pi)) {
            $pi = $pi['id'] ?? null;
        }
        $granted = $this->premium->recordAndGrant(
            $userId,
            (string) $session['id'],
            $product,
            (int) ($session['amount_total'] ?? 0),
            (string) ($session['currency'] ?? 'eur'),
            $pi !== null ? (string) $pi : null,
            self::PASS_MONTHS
        );
        if ($granted) {
            // Counted here, not in the browser, so a buyer who closes the tab on Stripe still counts.
            try {
                (new EventRepository())->add('purchase', '/premium', $product, null);
            } catch (\Throwable $e) {
                error_log('Purchase event not stored: ' . $e->getMessage());
            }
        }
        return $granted;
    }
}
