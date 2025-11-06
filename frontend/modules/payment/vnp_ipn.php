<?php
require_once __DIR__ . '/vnpay_config.php';

$inputData = [];
foreach ($_GET as $key => $value) {
  if (substr($key, 0, 4) == "vnp_") $inputData[$key] = $value;
}
$vnp_SecureHash = $inputData['vnp_SecureHash'] ?? '';
unset($inputData['vnp_SecureHash']);
ksort($inputData);

$hashData = '';
foreach ($inputData as $key => $value) {
  $hashData .= ($hashData ? '&' : '') . $key . "=" . $value;
}
$secureHash = hash_hmac('sha512', $hashData, VNP_HASH_SECRET);

// Trả về cấu trúc JSON theo chuẩn VNPAY
if (strtolower($secureHash) !== strtolower($vnp_SecureHash)) {
  echo json_encode(["RspCode" => "97", "Message" => "Invalid signature"]);
  exit;
}

// Kiểm tra trạng thái giao dịch
$vnp_ResponseCode = $inputData['vnp_ResponseCode'] ?? '';
$vnp_TxnRef       = $inputData['vnp_TxnRef'] ?? '';
$vnp_Amount       = intval(($inputData['vnp_Amount'] ?? 0) / 100);

// TODO: Tìm đơn theo $vnp_TxnRef, so khớp $vnp_Amount, trạng thái chưa “paid”
// Nếu mọi thứ hợp lệ và $vnp_ResponseCode == '00' => set paid

echo json_encode(["RspCode" => "00", "Message" => "Confirm Success"]);
