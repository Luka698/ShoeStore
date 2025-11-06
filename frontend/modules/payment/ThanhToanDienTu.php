<?php
if (!defined('_CODE')) die('Access denied');
require_once __DIR__ . '/vnpay_config.php';

// Lấy order_id, amount từ query (đã truyền khi user chọn phương thức VNPAY)
$orderId = intval($_GET['order_id'] ?? 0);
$amount  = intval($_GET['amount']  ?? 0); // VND

// TODO: Nên validate: orderId hợp lệ, amount khớp giỏ hàng & trạng thái pending

?>
<div id="header">
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Thanh toán VNPAY</title>
  <?php layouts('header') ?>
</div>

<body style="background:#0b122b;color:#fff">
  <div class="container" style="max-width:700px;margin:40px auto">
    <h2>Thanh toán qua VNPAY</h2>
    <p>Đơn hàng #<?php echo htmlspecialchars($orderId) ?> · Số tiền: <b><?php echo number_format($amount) ?> VND</b></p>
    <form method="post" action="?module=payment&action=vnp_create_payment">
      <input type="hidden" name="order_id" value="<?php echo $orderId ?>">
      <input type="hidden" name="amount"   value="<?php echo $amount ?>">

      <div style="margin:12px 0">
        <label>Ngân hàng (tuỳ chọn):</label>
        <select name="bank_code">
          <option value="">-- Không chọn --</option>
          <option value="VNBANK">Thẻ nội địa/ATM</option>
          <option value="INTCARD">Thẻ quốc tế (Visa/Master/JCB)</option>
          <!-- Có thể thêm code bank cụ thể nếu cần -->
        </select>
      </div>

      <div style="margin:12px 0">
        <label>Ngôn ngữ giao diện:</label>
        <select name="locale">
          <option value="vn">Tiếng Việt</option>
          <option value="en">English</option>
        </select>
      </div>

      <button class="btn btn-primary" type="submit">Thanh toán ngay</button>
    </form>
  </div>
</body>

<div id="footer">
  <?php layouts('footer') ?>
</div>
