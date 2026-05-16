<?php

class BaseModel {
    protected static function connect() {
        // Simulate a database connection (dummy logic for now)
        return new PDO('mysql:host=localhost;dbname=casestudy', 'root', '');
    }
}