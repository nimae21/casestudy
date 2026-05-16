<?php

class POSController {
    public function index() {
        // Fetch POS data (dummy data for now)
        $data = [
            'title' => 'Point of Sale',
            'cart' => [
                ['id' => 1, 'name' => 'Product A', 'price' => 10.00, 'quantity' => 2],
                ['id' => 2, 'name' => 'Product B', 'price' => 20.00, 'quantity' => 1],
            ],
            'total' => 40.00,
        ];

        // Render the POS view
        view('pos', $data);
    }
}
