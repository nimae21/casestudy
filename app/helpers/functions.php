<?php

function view($path, $data = []) {
    extract($data);
    include __DIR__ . '/../../views/' . $path . '.php';
}

function redirect($url) {
    header('Location: ' . $url);
    exit;
}

function env($key, $default = null) {
    return $_ENV[$key] ?? $default;
}
