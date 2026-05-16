<?php

class DashboardController {
    public function index() {
        // Fetch data for the dashboard
        $data = [
            'title' => 'Dashboard',
            'totalSales' => 1000,
            'totalProducts' => 50,
            'lowStockCount' => 5,
            'recentSales' => [],
        ];

        // Render the dashboard view
        view('dashboard', $data);
    }
}
