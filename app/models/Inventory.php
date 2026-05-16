<?php

class Inventory {
    public static function all() {
        // Fetch all inventory items (dummy data for now)
        return [
            ['id' => 1, 'name' => 'Product A', 'quantity' => 50, 'price' => 10.00],
            ['id' => 2, 'name' => 'Product B', 'quantity' => 30, 'price' => 15.00],
            ['id' => 3, 'name' => 'Product C', 'quantity' => 20, 'price' => 20.00],
        ];
    }
}