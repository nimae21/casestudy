<?php
session_start();

// Destroy session and redirect to login
session_destroy();
header('Location: /auth/login.php');
exit;
?>