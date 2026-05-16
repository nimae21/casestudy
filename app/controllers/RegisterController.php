<?php

class RegisterController {
    public function index() {
        // Render the register view
        view('register');
    }

    public function store() {
        // Handle registration logic (dummy implementation for now)
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $username = $_POST['username'] ?? '';
            $password = $_POST['password'] ?? '';

            // Hash the password (dummy logic)
            $hashedPassword = password_hash($password, PASSWORD_BCRYPT);

            // Simulate saving to the database
            $success = true; // Replace with actual database logic

            if ($success) {
                header('Location: /dashboard');
                exit;
            } else {
                echo 'Registration failed.';
            }
        }
    }
}
