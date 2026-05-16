<?php

class Report {
    public static function all() {
        // Fetch all reports (dummy data for now)
        return [
            ['id' => 1, 'name' => 'Daily Sales', 'date' => '2026-05-14', 'total' => 500.00],
            ['id' => 2, 'name' => 'Weekly Sales', 'date' => '2026-05-07 to 2026-05-14', 'total' => 3500.00],
            ['id' => 3, 'name' => 'Monthly Sales', 'date' => 'May 2026', 'total' => 15000.00],
        ];
    }
}