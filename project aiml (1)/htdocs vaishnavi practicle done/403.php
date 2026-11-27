<?php
require_once 'config/config.php';
require_once 'includes/auth.php';
startSecureSession();
$pageTitle = '403 - Access Denied';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>403 - Access Denied</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
</head>
<body class="bg-light d-flex align-items-center" style="min-height: 100vh;">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-6 text-center">
                <i class="bi bi-shield-lock text-danger" style="font-size: 100px;"></i>
                <h1 class="display-1 fw-bold">403</h1>
                <h2>Access Denied</h2>
                <p class="lead">You don't have permission to access this resource.</p>
                <a href="<?= SITE_URL ?>/index.php" class="btn btn-primary"><i class="bi bi-house"></i> Go to Login</a>
            </div>
        </div>
    </div>
</body>
</html>
