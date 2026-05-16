<?php

class ProductController {
    public function index() {
        // Fetch product data using the Product model
        $data = [
            'title' => 'Products',
            'products' => Product::all(),
        ];

        // Render the products view
        view('products', $data);
    }
}
s