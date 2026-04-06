<?php

namespace App\Services;

use App\Config;
use App\Models\UserModel;
use App\Repositories\IUserRepository;
use App\Repositories\StripePaymentRepository;
use App\Repositories\UserRepository;
use Stripe\Checkout\Session;
use Stripe\HttpClient\CurlClient;
use Stripe\Stripe;

class StripePremiumService
{
    private IUserRepository $users;
    private StripePaymentRepository $payments;

    public function __construct()
    {
        $this->users = new UserRepository();
        $this->payments = new StripePaymentRepository();
    }

    private function configureStripeHttpTimeouts(): void
    {
        $http = CurlClient::instance();
        $http->setTimeout(30);
        $http->setConnectTimeout(15);
    }

    /**
     * @return array{url: string, session_id: string}
     */
    public function createCheckoutSession(UserModel $user): array
    {
        $secret = Config::stripeSecretKey();
        if ($secret === '') {
            throw new \RuntimeException('Stripe is not configured (STRIPE_SECRET_KEY).');
        }
        Stripe::setApiKey($secret);
        $this->configureStripeHttpTimeouts();

        $success = Config::appPublicUrl() . '/premium?session_id={CHECKOUT_SESSION_ID}';
        $cancel = Config::appPublicUrl() . '/premium?cancelled=1';

        $priceId = Config::stripePremiumPriceId();
        $base = [
            'ui_mode' => 'hosted_page',
            'mode' => 'payment',
            'success_url' => $success,
            'cancel_url' => $cancel,
            'client_reference_id' => (string) $user->id,
            'metadata' => [
                'user_id' => (string) $user->id,
            ],
        ];
        if ($priceId !== '') {
            $session = Session::create(array_merge($base, [
                'line_items' => [
                    [
                        'price' => $priceId,
                        'quantity' => 1,
                    ],
                ],
            ]));
        } else {
            $session = Session::create(array_merge($base, [
                'line_items' => [
                    [
                        'price_data' => [
                            'currency' => 'eur',
                            'unit_amount' => Config::stripePremiumUnitAmountCents(),
                            'product_data' => [
                                'name' => 'Ride Lab Premium (1 year)',
                                'description' => 'Extended bike setups and advanced fit guidance — €4.99 one-time',
                            ],
                        ],
                        'quantity' => 1,
                    ],
                ],
            ]));
        }

        return $this->checkoutSessionPayload($session);
    }

    /**
     * @return array{url: string, session_id: string}
     */
    private function checkoutSessionPayload(Session $session): array
    {
        $raw = $session->toArray();
        $id = isset($raw['id']) ? (string) $raw['id'] : '';
        $url = isset($raw['url']) ? (string) $raw['url'] : '';
        if ($id === '') {
            throw new \RuntimeException('Stripe did not return a checkout session id.');
        }
        if ($url === '') {
            throw new \RuntimeException(
                'Stripe did not return a checkout URL (need hosted Checkout). Check Dashboard and API version.'
            );
        }

        return [
            'url' => $url,
            'session_id' => $id,
        ];
    }

    /**
     * Verifies Checkout Session with Stripe and grants premium access (idempotent).
     */
    public function verifyCheckoutSessionAndGrant(int $userId, string $sessionId): bool
    {
        $secret = Config::stripeSecretKey();
        if ($secret === '') {
            return false;
        }
        Stripe::setApiKey($secret);
        $this->configureStripeHttpTimeouts();

        $session = Session::retrieve($sessionId, [
            'expand' => ['payment_intent', 'line_items'],
        ]);

        if (($session->payment_status ?? '') !== 'paid') {
            return false;
        }

        $md = $session->metadata;
        $metaUser = 0;
        if ($md !== null && isset($md['user_id'])) {
            $metaUser = (int) $md['user_id'];
        }
        $refUser = (int) ($session->client_reference_id ?? 0);
        if ($metaUser !== $userId && $refUser !== $userId) {
            return false;
        }

        if ($this->payments->hasSession($sessionId)) {
            return PremiumHelper::isPremium($this->users->findById($userId));
        }

        $amount = (int) ($session->amount_total ?? 0);
        $currency = (string) ($session->currency ?? 'eur');

        $until = date('Y-m-d H:i:s', strtotime('+1 year'));
        $this->users->updatePremiumUntil($userId, $until);

        $this->payments->record($userId, $sessionId, $amount, $currency, 'paid');

        return true;
    }
}
