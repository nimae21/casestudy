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
];

return $routes;
