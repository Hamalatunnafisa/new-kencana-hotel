<?php
// Konfigurasi SMTP untuk pengiriman email.
// Isi sesuai SMTP yang Anda pakai (Gmail App Password, Mailtrap, hosting, dll).
define('MAIL_HOST', 'sandbox.smtp.mailtrap.io');
define('MAIL_PORT', 587);
define('MAIL_USERNAME', 'd188799c4816b0'); // email pengirim / username SMTP
define('MAIL_PASSWORD', '5194b2235451fe'); // password / app password SMTP
define('MAIL_ENCRYPTION', 'tls'); // tls | ssl | ''
define('MAIL_FROM', 'no-reply@newkencana.test');
define('MAIL_FROM_NAME', defined('APP_NAME') ? APP_NAME : 'New Kencana Hotel');