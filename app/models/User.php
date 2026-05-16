<?php

class User {
    public static function create($username, $password) {
        // Simulate saving user to the database (dummy logic for now)
        $hashedPassword = password_hash($password, PASSWORD_BCRYPT);
        return [
            'username' => $username,
            'password' => $hashedPassword,
        ];
    }
}