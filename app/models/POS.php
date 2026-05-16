<?php

class POS {
    public static function processTransaction($items) {
        // Simulate processing a transaction (dummy logic for now)
        $total = 0;
        foreach ($items as $item) {
            $total += $item['price'] * $item['quantity'];
        }
        return $total;
    }
}