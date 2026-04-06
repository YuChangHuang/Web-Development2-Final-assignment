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
}
