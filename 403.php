<?php
http_response_code(403);
?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>403 Forbidden</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light text-center">
    <div class="container py-5">
        <h1 class="display-4 text-danger">403 Forbidden</h1>
        <p class="lead">You do not have permission to access this page.</p>
        <a href="dashboard.php" class="btn btn-primary">Return to Dashboard</a>
    </div>
</body>
</html>