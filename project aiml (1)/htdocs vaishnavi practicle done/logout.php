<?php
/**
 * Logout Page
 */

require_once 'config/config.php';
require_once 'includes/auth.php';

startSecureSession();
logout();

header("Location: " . SITE_URL . "/index.php");
exit();
?>
