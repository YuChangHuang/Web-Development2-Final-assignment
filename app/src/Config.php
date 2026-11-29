<?php

namespace App;

class Config
{
    public const DB_SERVER_NAME = 'mysql';
    public const DB_USERNAME = 'root';
    public const DB_PASSWORD = 'secret123';
    public const DB_NAME = 'ride_lab';

    /** HS256 secret for JWT — set JWT_SECRET in the environment for production */
    public static function jwtSecret(): string
    {
        $env = getenv('JWT_SECRET');
        if ($env !== false && $env !== '') {
            return $env;
        }
        return 'dev-only-change-me-in-production-use-long-random-string';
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

    public static function stripePremiumPriceId(): string
    {
        $env = getenv('STRIPE_PREMIUM_PRICE_ID');
        return $env !== false ? $env : '';
    }

    /**
     * Checkout amount in minor units (cents) when not using STRIPE_PREMIUM_PRICE_ID. Default €4.99.
     */
    public static function stripePremiumUnitAmountCents(): int
    {
        $env = getenv('STRIPE_PREMIUM_AMOUNT_CENTS');
        if ($env !== false && $env !== '') {
            return max(50, (int) $env);
        }
        return 499;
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

    public static function corsAllowedOrigin(): string
    {
        $env = getenv('CORS_ORIGIN');
        if ($env !== false && $env !== '') {
            return $env;
        }
        return '*';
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
}
