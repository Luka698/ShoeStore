<?php
use backend\bus\ProductBUS;
use backend\bus\CartsBUS;
use backend\bus\UserBUS;
use backend\bus\TokenLoginBUS;
use backend\services\session;

requireLogin();

// Lấy order tạm từ session
$orderPending = session::getInstance()->getSession('order_pending');
if (!$orderPending || empty($orderPending['total'])) {
    echo '<script>alert("Payment session expired. Please confirm your order again.");window.location.href="?module=cartsection&action=order";</script>';
    exit;
}

// Tổng phải là số nguyên dương
$finalTotal = (int)$orderPending['total'];
if ($finalTotal <= 0) {
    echo '<script>alert("Invalid payment amount.");window.location.href="?module=cartsection&action=order";</script>';
    exit;
}

// ====== Cấu hình VNPAY (SANDBOX) ======
// TODO: điền mã thật của bạn
$vnp_TmnCode    = 'TMNCODE';
$vnp_HashSecret = 'HASHSECRET';
$vnp_Url        = 'https://sandbox.vnpayment.vn/paymentv2/vpcpay.html';

// Return URL về đúng action vnpay_return
$vnp_Returnurl  = _WEB_HOST_ROOT.'?module=cartsection&action=vnpay_return';

// Tham số đơn hàng
date_default_timezone_set('Asia/Ho_Chi_Minh');
$vnp_TxnRef    = 'ORD'.time();
$vnp_OrderInfo = 'Thanh toan don hang '.$vnp_TxnRef;
$vnp_OrderType = 'other';
$vnp_Amount    = $finalTotal * 100; // *100 theo spec VNPAY
$vnp_Locale    = 'vn';
$vnp_BankCode  = ''; // để trống cho user chọn trên VNPAY
$vnp_IpAddr    = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';

// Build input
$inputData = [
    "vnp_Version"    => "2.1.0",
    "vnp_TmnCode"    => $vnp_TmnCode,
    "vnp_Amount"     => $vnp_Amount,
    "vnp_Command"    => "pay",
    "vnp_CreateDate" => date('YmdHis'),
    "vnp_CurrCode"   => "VND",
    "vnp_IpAddr"     => $vnp_IpAddr,
    "vnp_Locale"     => $vnp_Locale,
    "vnp_OrderInfo"  => $vnp_OrderInfo,
    "vnp_OrderType"  => $vnp_OrderType,
    "vnp_ReturnUrl"  => $vnp_Returnurl,
    "vnp_TxnRef"     => $vnp_TxnRef
];
if ($vnp_BankCode !== '') $inputData['vnp_BankCode'] = $vnp_BankCode;

// Sort & make query
ksort($inputData);
$query = '';
$hashdata = '';
$i = 0;
foreach ($inputData as $key => $value) {
    if ($i == 1) {
        $hashdata .= '&'.urlencode($key)."=".urlencode($value);
    } else {
        $hashdata .= urlencode($key)."=".urlencode($value);
        $i = 1;
    }
    $query .= urlencode($key)."=".urlencode($value).'&';
}
$vnp_Url = $vnp_Url.'?'.$query;

// Secure hash
$vnp_SecureHash = hash_hmac('sha512', $hashdata, $vnp_HashSecret);
$vnp_Url .= 'vnp_SecureHash='.$vnp_SecureHash;
?>
<div id="header">
    <meta charset="UTF-8">
    <title>Thanh toán VNPAY</title>
    <link rel="stylesheet" href="<?php echo _WEB_HOST_TEMPLATE ?>/css/style.css">
    <?php layouts("header") ?>
</div>
<body style="color:#fff">
  <div class="order-confirm" style="padding:20px">
    <h2>Thanh toán điện tử (VNPAY)</h2>
    <p>Tổng thanh toán: <strong><?php echo number_format($finalTotal, 0, ',', '.'); ?> đ</strong></p>
    <button onclick="window.location.href='<?php echo $vnp_Url; ?>'" style="padding:10px 16px;border:none;border-radius:8px;cursor:pointer;background:#ffc400">
      Thanh toán qua VNPAY
    </button>
    <div style="margin-top:16px">
      <a href="?module=cartsection&action=order" style="color:#fff;text-decoration:underline">← Quay lại Order Confirm</a>
    </div>
  </div>
</body>
<div id="footer">
  <?php layouts("footer") ?>
</div>
