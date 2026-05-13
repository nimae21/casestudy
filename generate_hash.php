<?php
$password = 'admin123';
$hash = password_hash($password, PASSWORD_DEFAULT);
echo "Hash for 'admin123': " . $hash;
echo "<br><br>";
echo "Use this SQL to update the admin user:<br>";
echo "UPDATE users SET password_hash = '" . $hash . "' WHERE username = 'admin';";
?>