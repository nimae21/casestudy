<?php

class ReportController {
    public function index() {
        // Fetch report data
        $data = [
            'title' => 'Reports',
            'reports' => Report::all(),
        ];

        // Render the reports view
        view('reports', $data);
    }
}
