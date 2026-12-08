<?php
require_once __DIR__ . '/../../config/app.php';
admin_login_required();

// Halaman pemesanan on-the-spot/walk-in dipusatkan di halaman Pemesanan (modal OTS).
header('Location: ./?ots=1');
exit;
