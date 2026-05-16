<?php

class Product {
    public static function all() {
        // Fetch all products (dummy data for now)
        return [
            ['id' => 1, 'name' => 'Product A', 'price' => 10.00, 'stock' => 100],
            ['id' => 2, 'name' => 'Product B', 'price' => 20.00, 'stock' => 50],
            ['id' => 3, 'name' => 'Product C', 'price' => 15.00, 'stock' => 75],
        ];
    }
}