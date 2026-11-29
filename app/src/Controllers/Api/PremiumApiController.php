<?php

namespace App\Controllers\Api;

use App\Framework\JsonInput;
use App\Services\PremiumHelper;
use App\Services\StripePremiumService;
use App\Services\UserService;

class PremiumApiController extends ApiController
{
    /** POST /api/premium/checkout-session  {"product": "single"|"pass"} */
    public function checkoutSession($vars = []): void
    {
        $user = $this->requireAuthUser();
        $product = (string) (JsonInput::parseBody()['product'] ?? '');
        if (!isset(StripePremiumService::PRODUCTS[$product])) {
            $this->jsonError('product must be "single" or "pass"', 400);
        }
        try {
            $this->jsonResponse((new StripePremiumService())->createCheckoutSession($user, $product));
        } catch (\Throwable $e) {
            error_log('Stripe checkout failed: ' . $e->getMessage());
            $this->jsonError('Could not open the payment page. Please try again later.', 502);
        }
    }

    /** GET /api/premium/status  (works logged out too, for the prices) */
    public function status($vars = []): void
    {
        $user = $this->optionalUser();
        $products = [];
        foreach (StripePremiumService::PRODUCTS as $key => $p) {
            $products[$key] = ['price_cents' => $p['cents'], 'currency' => 'eur', 'name' => $p['name']];
        }
        $this->jsonResponse([
            'premium' => $user !== null && PremiumHelper::isPremium($user),
            'premium_until' => $user?->premium_until,
            'report_credits' => $user?->report_credits ?? 0,
            'pass_months' => StripePremiumService::PASS_MONTHS,
            'products' => $products,
        ]);
    }

    /** POST /api/premium/verify-session  after the buyer returns from Stripe */
    public function verifySession($vars = []): void
    {
        $user = $this->requireAuthUser();
        $sessionId = trim((string) (JsonInput::parseBody()['session_id'] ?? ''));
        if (!preg_match('/^cs_[A-Za-z0-9_]+$/', $sessionId)) {
            $this->jsonError('session_id is required', 400);
        }
        try {
            $ok = (new StripePremiumService())->verifyCheckoutSessionAndGrant((int) $user->id, $sessionId);
        } catch (\Throwable $e) {
            error_log('Stripe verify failed: ' . $e->getMessage());
            $ok = false;
        }
        if (!$ok) {
            $this->jsonError('We could not confirm this payment yet. If you were charged, it will appear within a few minutes.', 400);
        }
        $fresh = (new UserService())->findById((int) $user->id);
        $this->jsonResponse([
            'success' => true,
            'premium' => PremiumHelper::isPremium($fresh),
            'premium_until' => $fresh?->premium_until,
            'report_credits' => $fresh?->report_credits ?? 0,
        ]);
    }

    /** POST /api/stripe/webhook  (called by Stripe; checked by signature, not login) */
    public function webhook($vars = []): void
    {
        $payload = (string) file_get_contents('php://input');
        $signature = (string) ($_SERVER['HTTP_STRIPE_SIGNATURE'] ?? '');
        try {
            $result = (new StripePremiumService())->handleWebhook($payload, $signature);
        } catch (\UnexpectedValueException | \Stripe\Exception\SignatureVerificationException $e) {
            $this->jsonError('Invalid webhook', 400);
        }
        $this->jsonResponse(['received' => true, 'result' => $result]);
    }
}
