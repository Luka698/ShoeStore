<?php
if (!defined('_CODE')) die('Access denied');
require_once __DIR__ . '/vnpay_config.php';

// Nhận các tham số VNP trả về qua GET
$vnp_SecureHash = $_GET['vnp_SecureHash'] ?? '';
$inputData = [];
foreach ($_GET as $key => $value) {
  if (substr($key, 0, 4) == "vnp_") {
    $inputData[$key] = $value;
  }
}
unset($inputData['vnp_SecureHash']);
ksort($inputData);

$hashData = '';
foreach ($inputData as $key => $value) {
  $hashData .= ($hashData ? '&' : '') . $key . "=" . $value;
}
$calcHash = hash_hmac('sha512', $hashData, VNP_HASH_SECRET);

// Kiểm tra chữ ký
$validSignature = (strtolower($calcHash) === strtolower($vnp_SecureHash));

// Các mã:
$vnp_ResponseCode = $_GET['vnp_ResponseCode'] ?? ''; // 00 là thành công
$vnp_TxnRef       = $_GET['vnp_TxnRef'] ?? '';
$vnp_Amount       = ($_GET['vnp_Amount'] ?? 0) / 100;
$vnp_TransactionNo= $_GET['vnp_TransactionNo'] ?? '';

/**
 * TH1: validSignature = true && vnp_ResponseCode == '00'
 *   => Hiển thị “Thanh toán thành công”, cập nhật trạng thái đơn (nếu chưa cập nhật qua IPN).
 * TH2: validSignature = false
 *   => Cảnh báo giả mạo, KHÔNG cập nhật đơn.
 * TH3: vnp_ResponseCode != '00'
 *   => Thanh toán thất bại/huỷ, báo người dùng và cho phép thanh toán lại.
 */

?>
<div id="header"><?php layouts('header') ?></div>
<body style="background:#0b122b;color:#fff">
  <div class="container" style="max-width:700px;margin:40px auto">
    <h2>Kết quả thanh toán</h2>
    <?php if ($validSignature && $vnp_ResponseCode === '00'): ?>
      <p><b>Thành công!</b> Mã giao dịch: <?php echo htmlspecialchars($vnp_TransactionNo) ?></p>
      <p>Đơn tham chiếu: <?php echo htmlspecialchars($vnp_TxnRef) ?> · Số tiền: <?php echo number_format($vnp_Amount) ?> VND</p>
      <!-- TODO: cập nhật DB đơn -> paid nếu chưa -->
    <?php elseif (!$validSignature): ?>
      <p style="color:#ff6b6b"><b>Chữ ký không hợp lệ!</b> Giao dịch có dấu hiệu bị thay đổi.</p>
    <?php else: ?>
      <p style="color:#ffcc00"><b>Không thành công.</b> Mã phản hồi: <?php echo htmlspecialchars($vnp_ResponseCode) ?></p>
    <?php endif; ?>
    <a class="btn btn-primary" href="?module=indexphp&action=userhomepage">Về trang chủ</a>
  </div>
</body>
<div id="footer"><?php layouts('footer') ?></div>
