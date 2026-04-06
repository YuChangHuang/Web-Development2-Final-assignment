<?php

namespace App\Controllers\Api;

use App\Config;
use App\Framework\JsonInput;
use App\Services\PremiumHelper;
use App\Services\StripePremiumService;
use App\Services\UserService;

class PremiumApiController extends ApiController
{
    private StripePremiumService $stripe;

    public function __construct()
    {
        parent::__construct();
        $this->stripe = new StripePremiumService();
    }

    public function checkoutSession($vars = []): void
    {
        $user = $this->requireAuthUser();
        try {
            $session = $this->stripe->createCheckoutSession($user);
            $this->jsonResponse($session);
        } catch (\Throwable $e) {
            $this->jsonError($e->getMessage(), 500);
        }
    }

    public function status($vars = []): void
    {
        $user = $this->requireAuthUser();
        $this->jsonResponse([
            'premium' => PremiumHelper::isPremium($user),
            'premium_until' => $user->premium_until,
            'stripe_publishable_key' => Config::stripePublishableKey(),
            'checkout_amount_cents' => Config::stripePremiumUnitAmountCents(),
            'checkout_currency' => 'eur',
        ]);
    }

    /**
     * Server-side verification of Checkout Session after redirect (no webhook required for local demo).
     */
    public function verifySession($vars = []): void
    {
        $user = $this->requireAuthUser();
        $body = JsonInput::parseBody();
        $sessionId = trim((string) ($body['session_id'] ?? ''));
        if ($sessionId === '') {
            $this->jsonError('session_id is required', 400);
        }
        try {
            $ok = $this->stripe->verifyCheckoutSessionAndGrant((int) $user->id, $sessionId);
            if (!$ok) {
                $this->jsonError('Payment not completed or session mismatch', 400);
            }
        } catch (\Throwable $e) {
            $this->jsonError('Verification failed: ' . $e->getMessage(), 400);
        }
        $users = new UserService();
        $fresh = $users->findById((int) $user->id);
        $this->jsonResponse([
            'success' => true,
            'premium' => $fresh !== null && PremiumHelper::isPremium($fresh),
            'premium_until' => $fresh->premium_until ?? null,
        ]);
    }
}
