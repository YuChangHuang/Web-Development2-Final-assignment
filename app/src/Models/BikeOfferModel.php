<?php

namespace App\Models;

class BikeOfferModel
{
    public ?int $id;
    public string $brand;
    public string $model;
    public string $retailer_key;
    public string $retailer_name;
    public string $product_url;
    public ?string $price;
    public ?string $currency;
    public int $is_active;
    public int $sort_order;
    public ?string $created_at;
    public ?string $updated_at;
}
