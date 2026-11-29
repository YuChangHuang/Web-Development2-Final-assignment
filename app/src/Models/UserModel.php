<?php

namespace App\Models;

class UserModel
{
    public ?int $id;
    public string $username;
    public string $email;
    public string $password_hash;
    /** @var 'user'|'admin' */
    public string $role = 'user';
    public ?string $premium_until = null;
    public int $report_credits = 0;
    public ?string $created_at;
}
