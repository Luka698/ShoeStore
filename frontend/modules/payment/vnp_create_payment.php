<?php
if (!defined('_CODE')) die('Access denied');
require_once __DIR__ . '/vnpay_config.php';

// Lấy dữ liệu POST
$orderId   = intval($_POST['order_id'] ?? 0);
$amountVnd = intval($_POST['amount']   ?? 0);
$bankCode  = trim($_POST['bank_code']  ?? '');
$locale    = trim($_POST['locale']     ?? 'vn');

// TODO: Validate đơn hàng và số tiền

// Tham số bắt buộc VNPAY
$vnp_TxnRef   = $orderId . '-' . time();         // Mã tham chiếu (duy nhất)
$vnp_OrderInfo= "Thanh toan don hang #$orderId";
$vnp_OrderType= "other";                          // hoặc code danh mục của bạn
$vnp_Amount   = $amountVnd * 100;                 // VNP yêu cầu x100
$vnp_Locale   = $locale ?: 'vn';
$vnp_IpAddr   = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
$vnp_CreateDate = date('YmdHis');
$vnp_ExpireDate = date('YmdHis', strtotime('+15 minutes')); // hết hạn phiên

$inputData = [
  "vnp_Version"   => "2.1.0",
  "vnp_TmnCode"   => VNP_TMN_CODE,
  "vnp_Amount"    => $vnp_Amount,
  "vnp_Command"   => "pay",
  "vnp_CreateDate"=> $vnp_CreateDate,
  "vnp_CurrCode"  => "VND",
  "vnp_IpAddr"    => $vnp_IpAddr,
  "vnp_Locale"    => $vnp_Locale,
  "vnp_OrderInfo" => $vnp_OrderInfo,
  "vnp_OrderType" => $vnp_OrderType,
  "vnp_ReturnUrl" => VNP_RETURNURL,
  "vnp_TxnRef"    => $vnp_TxnRef,
  "vnp_ExpireDate"=> $vnp_ExpireDate,
];

// Bank code (optional)
if ($bankCode !== '') $inputData['vnp_BankCode'] = $bankCode;

// Sắp xếp key tăng dần rồi ký
ksort($inputData);
$query = [];
$hashdata = '';
foreach ($inputData as $key => $value) {
  $query[] = urlencode($key) . "=" . urlencode($value);
  $hashdata .= ($hashdata ? '&' : '') . $key . "=" . $value;
}
$vnp_Url = VNP_URL . "?" . implode('&', $query);
$vnpSecureHash = hash_hmac('sha512', $hashdata, VNP_HASH_SECRET);
$vnp_Url .= '&vnp_SecureHash=' . $vnpSecureHash;

// (Khuyến nghị) Lưu tạm mã vnp_TxnRef vào DB đơn để đối chiếu ở return/ipn

header('Location: ' . $vnp_Url);
exit;
