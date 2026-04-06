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
    public ?string $created_at;
}
