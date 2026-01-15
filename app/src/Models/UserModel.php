<?php

namespace App\Models;

class UserModel
{
    public ?int $id;
    public string $username;
    public string $email;
    public string $password_hash;
    public ?string $created_at;
}
