<?php

// Define routes here

$routes = [
    '/' => 'DashboardController@index',
    '/products' => 'ProductController@index',
    '/pos' => 'POSController@index',
    '/reports' => 'ReportController@index',
    '/inventory' => 'InventoryController@index',
    '/logout' => 'AuthController@logout',
    '/register' => 'RegisterController@index',
    '/register/store' => 'RegisterController@store',
    '/export_inventory' => 'ajax/export_inventory.php',
    '/transactions' => 'views/transactions.php',
    '/login' => 'auth/login.php',
];

return $routes;
