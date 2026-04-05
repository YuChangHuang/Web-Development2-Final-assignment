<?php

namespace App\Models;

class MyBikeModel
{
    public ?int $id;
    public int $user_id;
    public ?int $bike_id;
    public ?string $nickname;
    public ?string $notes;
    public ?string $image_url;
    public ?string $created_at;
    public ?string $updated_at;
    public ?BikeModel $bike = null; // Enriched bike data from bike_id
}
