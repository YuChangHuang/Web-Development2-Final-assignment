<?php
/**
 * Checks the Stripe Checkout parameters (no network). Run: php app/tests/StripeCheckoutTest.php
 */
require __DIR__ . '/bootstrap.php';

use App\Models\UserModel;
use App\Services\StripePremiumService;

$failures = [];
$check = static function (bool $ok, string $msg) use (&$failures): void {
    if (!$ok) {
        $failures[] = $msg;
    }
};

$user = new UserModel();
$user->id = 7;
$user->email = 'buyer@example.com';
$item = ['price' => 'price_123', 'quantity' => 1];

foreach (['STRIPE_INVOICES', 'STRIPE_AUTOMATIC_TAX', 'STRIPE_TAX_ID'] as $k) {
    putenv($k);
}
$p = StripePremiumService::sessionParams($user, 'single', $item);
$check($p['payment_intent_data']['receipt_email'] === 'buyer@example.com', 'no receipt email');
$check($p['metadata'] === ['user_id' => '7', 'product' => 'single'], 'metadata wrong');
$check(!isset($p['invoice_creation']) && !isset($p['automatic_tax']) && !isset($p['tax_id_collection']), 'optional features on by default');

putenv('STRIPE_INVOICES=1');
putenv('STRIPE_AUTOMATIC_TAX=1');
putenv('STRIPE_TAX_ID=1');
$p = StripePremiumService::sessionParams($user, 'pass', $item);
$check(($p['invoice_creation']['enabled'] ?? false) === true, 'invoice not created');
$check(($p['automatic_tax']['enabled'] ?? false) === true && $p['billing_address_collection'] === 'required', 'tax not on');
$check(($p['tax_id_collection']['enabled'] ?? false) === true && $p['customer_creation'] === 'always', 'VAT number not collected');

if ($failures) {
    echo "FAILED:\n - " . implode("\n - ", $failures) . "\n";
    exit(1);
}
echo "All Stripe checkout checks passed.\n";
