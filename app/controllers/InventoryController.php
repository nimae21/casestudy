<?php

class InventoryController {
    public function index() {
        // Fetch inventory data
        $data = [
            'title' => 'Inventory',
            'items' => Inventory::all(),
        ];

        // Render the inventory view
        view('inventory', $data);
    }
}
