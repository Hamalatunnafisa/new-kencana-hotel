<?php
require_once __DIR__ . '/../config/app.php';
unset($_SESSION['tamu']);
header('Location: ' . BASE_URL . '/index.php');
exit;