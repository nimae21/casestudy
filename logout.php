<?php
require_once 'config.php';
logout_user();
header('Location: index.php');
exit;
?>