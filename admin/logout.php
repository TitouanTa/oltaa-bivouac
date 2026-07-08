<?php
require_once __DIR__ . '/../includes/db.php';
if (session_status() === PHP_SESSION_NONE) session_start();
unset($_SESSION[ADMIN_SESSION_KEY]);
header('Location: /admin/login.php');
exit;
