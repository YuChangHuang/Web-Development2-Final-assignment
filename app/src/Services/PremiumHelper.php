<?php

namespace App\Services;

use App\Models\UserModel;

class PremiumHelper
{
    public static function isPremium(?UserModel $user): bool
    {
        if (!$user || $user->premium_until === null || $user->premium_until === '') {
            return false;
        }
        $t = strtotime($user->premium_until);
        if ($t === false) {
            return false;
        }
        return $t > time();
    }
}
