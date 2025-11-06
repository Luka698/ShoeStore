<?php
// === VNPAY CONFIG ===
// Lấy trên portal VNPAY (sandbox/production)
define('VNP_TMN_CODE', 'YOUR_TMN_CODE');         // e.g: 2QXUI4J4
define('VNP_HASH_SECRET', 'YOUR_HASH_SECRET');   // e.g: UCHM... (HMAC SHA512)
define('VNP_URL', 'https://sandbox.vnpayment.vn/paymentv2/vpcpay.html'); // đổi sang production khi live

// URL trả về cho khách sau khi thanh toán xong:
define('VNP_RETURNURL', _WEB_HOST_ROOT . '/frontend/modules/payment/vnp_return.php');

// IPN (server-to-server) để xác nhận giao dịch:
define('VNP_IPN_URL', _WEB_HOST_ROOT . '/frontend/modules/payment/vnp_ipn.php');
