<?php

namespace App\Models;

use Phalcon\Mvc\Model;

class Product extends Model
{
    public ?int $id = null;
    public string $name = '';
    public float $price = 0.0;
    public string $category = '';
    public int $available = 0;
    public ?string $created_at = null;
    public ?string $updated_at = null;

    public function initialize(): void
    {
        $this->setSource('products');
    }

    public function beforeCreate(): void
    {
        $now = date('Y-m-d H:i:s');
        $this->created_at = $now;
        $this->updated_at = $now;
    }

    public function beforeUpdate(): void
    {
        $this->updated_at = date('Y-m-d H:i:s');
    }
}
