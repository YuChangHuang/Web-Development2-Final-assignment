<?php

namespace App;

/**
 * App configuration. Secrets come from environment variables, never from this file:
 * locally from the project's `.env` (loaded by docker compose, see `.env.example`),
 * on the live server from the server's `.env` (see deploy/DEPLOY.md).
 */
class Config
{
    private const DEV_JWT_SECRET = 'dev-only-change-me-in-production-use-long-random-string';

    public static function dbHost(): string
    {
        return self::env('DB_HOST', 'mysql');
    }

    public static function dbName(): string
    {
        return self::env('DB_NAME', 'ride_lab');
    }

    public static function dbUser(): string
    {
        return self::required('DB_USER');
    }

    public static function dbPassword(): string
    {
        return self::required('DB_PASSWORD');
    }

    /** "development" or "production". Anything other than "development" is treated as production. */
    public static function isDevelopment(): bool
    {
        return self::env('APP_ENV', 'production') === 'development';
    }

    /** HS256 secret for JWT. Production refuses to run with a missing, short or example secret. */
    public static function jwtSecret(): string
    {
        $env = getenv('JWT_SECRET');
        $secret = ($env !== false && $env !== '') ? $env : '';
        if (self::isDevelopment()) {
            return $secret !== '' ? $secret : self::DEV_JWT_SECRET;
        }
        $known = [self::DEV_JWT_SECRET, 'change-me-in-production', 'use-a-long-random-string-in-production'];
        if (strlen($secret) < 32 || in_array($secret, $known, true)) {
            error_log('JWT_SECRET must be set to a random string of at least 32 characters in production');
            throw new \RuntimeException('Server configuration error');
        }
        return $secret;
    }

    public static function jwtTtlSeconds(): int
    {
        $env = getenv('JWT_TTL_SECONDS');
        return $env !== false && $env !== '' ? (int) $env : 86400;
    }

    public static function stripeSecretKey(): string
    {
        $env = getenv('STRIPE_SECRET_KEY');
        return $env !== false ? $env : '';
    }

    public static function stripePublishableKey(): string
    {
        $env = getenv('STRIPE_PUBLISHABLE_KEY');
        return $env !== false ? $env : '';
    }

    /**
     * Optional Stripe Price ID per product (STRIPE_PRICE_SINGLE, STRIPE_PRICE_PASS). Empty: Checkout uses the
     * price in StripePremiumService::PRODUCTS.
     */
    public static function stripePriceId(string $product): string
    {
        return self::env('STRIPE_PRICE_' . strtoupper($product), '');
    }

    /** Signing secret of the Stripe webhook endpoint (whsec_...). */
    public static function stripeWebhookSecret(): string
    {
        return self::env('STRIPE_WEBHOOK_SECRET', '');
    }

    /** The built Vue index.html, which PHP fills in for the bike pages (see SeoController). */
    public static function spaIndexFile(): string
    {
        $env = getenv('SPA_INDEX_FILE');
        return $env !== false && $env !== '' ? $env : dirname(__DIR__) . '/public/index.html';
    }

    /**
     * Optional Stripe Checkout features, off unless set to 1:
     * STRIPE_INVOICES        a numbered invoice (PDF) for every purchase, emailed by Stripe
     * STRIPE_AUTOMATIC_TAX   Stripe Tax works out and adds VAT for the buyer's country (needs Stripe Tax set up)
     * STRIPE_TAX_ID          business buyers can enter their VAT number
     */
    public static function stripeFlag(string $name): bool
    {
        return in_array(strtolower(self::env('STRIPE_' . $name, '0')), ['1', 'true', 'yes', 'on'], true);
    }

    /** Public base URL of the SPA (used in Stripe success/cancel URLs), no trailing slash */
    public static function appPublicUrl(): string
    {
        $env = getenv('APP_PUBLIC_URL');
        if ($env !== false && $env !== '') {
            return rtrim($env, '/');
        }
        return 'http://localhost';
    }

    /**
     * Origin allowed to call the API from another site. Empty (the default) sends no CORS
     * headers, which is right when the SPA and API share one domain, as in production.
     */
    public static function corsAllowedOrigin(): string
    {
        return self::env('CORS_ORIGIN', '');
    }

    public static function freeMyBikeLimit(): int
    {
        return 3;
    }

    public static function premiumMyBikeLimit(): int
    {
        return 10;
    }

    /**
     * Affiliate programs, keyed by bike_offers.retailer_key.
     *
     * link_template turns the plain product URL into a tracked affiliate link:
     *   {url}     the product URL, URL-encoded (for networks like AWIN that wrap the link)
     *   {raw_url} the product URL as stored
     *
     * While 'enabled' is false the button links straight to the shop, so the site works
     * before you are approved, it just earns nothing. Set 'enabled' to true once you have
     * replaced the placeholder IDs with the ones from your affiliate dashboard.
     *
     * GUESS: the networks below are where these shops ran programs when this was written.
     * Check each one when you apply, because programs move between networks.
     */
    /**
     * Outgoing mail (password reset links). Any SMTP service works, e.g. Brevo, Postmark, Mailgun.
     * Empty SMTP_HOST = no mail is sent; in development the link is written to the PHP error log.
     *
     * @return array{host: string, port: int, user: string, password: string, from: string, from_name: string, secure: string}|null
     */
    public static function smtp(): ?array
    {
        $host = self::env('SMTP_HOST', '');
        if ($host === '') {
            return null;
        }
        return [
            'host' => $host,
            'port' => (int) self::env('SMTP_PORT', '587'),
            'user' => self::env('SMTP_USER', ''),
            'password' => self::env('SMTP_PASSWORD', ''),
            'from' => self::env('MAIL_FROM', 'no-reply@' . (parse_url(self::appPublicUrl(), PHP_URL_HOST) ?: 'localhost')),
            'from_name' => self::env('MAIL_FROM_NAME', 'Ride Lab'),
            // "tls" (STARTTLS, port 587) or "ssl" (port 465)
            'secure' => self::env('SMTP_SECURE', 'tls'),
        ];
    }

    /**
     * Where "Shop this part" buttons in the sizing report go: a search at one parts shop, wrapped in that
     * shop's affiliate template from AFFILIATE_RETAILERS when the program is enabled. Check the search
     * address once your affiliate account is approved; {q} is replaced by the part, e.g. "road stem 90mm 6 degree".
     */
    public const PARTS_SHOP = [
        'retailer_key' => 'bike-discount',
        'name' => 'Bike-Discount',
        'search_url' => 'https://www.bike-discount.de/en/search?sSearch={q}',
    ];

    public const AFFILIATE_RETAILERS = [
        // Bike-Discount (Germany, ships across the EU). Program on AWIN.
        'bike-discount' => [
            'enabled' => false,
            'link_template' => 'https://www.awin1.com/cread.php?awinmid=AWIN_MERCHANT_ID&awinaffid=YOUR_AWIN_PUBLISHER_ID&ued={url}',
        ],
        // Canyon sells direct to consumers. Program on AWIN in several countries.
        'canyon' => [
            'enabled' => false,
            'link_template' => 'https://www.awin1.com/cread.php?awinmid=AWIN_MERCHANT_ID&awinaffid=YOUR_AWIN_PUBLISHER_ID&ued={url}',
        ],
        // These brands mostly sell through local dealers. Many have no public program, so they
        // stay plain links until you find one (check AWIN, Impact and Partnerize).
        'trek' => ['enabled' => false, 'link_template' => null],
        'specialized' => ['enabled' => false, 'link_template' => null],
        'cannondale' => ['enabled' => false, 'link_template' => null],
        'giant' => ['enabled' => false, 'link_template' => null],
        'pinarello' => ['enabled' => false, 'link_template' => null],
        'cervelo' => ['enabled' => false, 'link_template' => null],
        'scott' => ['enabled' => false, 'link_template' => null],
        'bmc' => ['enabled' => false, 'link_template' => null],
        'orbea' => ['enabled' => false, 'link_template' => null],
        'bianchi' => ['enabled' => false, 'link_template' => null],
        'colnago' => ['enabled' => false, 'link_template' => null],
        'santa-cruz' => ['enabled' => false, 'link_template' => null],
    ];

    private static function env(string $key, string $default): string
    {
        $value = getenv($key);
        return ($value === false || $value === '') ? $default : $value;
    }

    private static function required(string $key): string
    {
        $value = getenv($key);
        if ($value === false || $value === '') {
            // Fail loudly in the logs, but never show config details to visitors.
            error_log("Missing required environment variable: $key");
            throw new \RuntimeException('Server configuration error');
        }
        return $value;
    }
}
