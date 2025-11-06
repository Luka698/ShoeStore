<?php
use backend\bus\ProductBUS;
use backend\bus\CartsBUS;
use backend\bus\UserBUS;
use backend\bus\TokenLoginBUS;
use backend\bus\SizeItemsBUS;
use backend\bus\OrdersBUS;
use backend\bus\OrderItemsBUS;
use backend\bus\CouponsBUS;
use backend\bus\PaymentsBUS;
use backend\bus\PaymentMethodsBUS;
use backend\models\OrdersModel;
use backend\models\OrderItemsModel;
use backend\models\PaymentsModel;
use backend\services\session;
use backend\enums\OrderStatusEnums;

requireLogin();

// ====== Cấu hình VNPAY (SANDBOX) (trùng với file ThanhToanDienTu) ======
$vnp_TmnCode    = 'TMNCODE';     // TODO
$vnp_HashSecret = 'HASHSECRET';  // TODO

// Lấy dữ liệu pending
$orderPending = session::getInstance()->getSession('order_pending');

// Lấy toàn bộ tham số vnp_* từ GET
$vnpData = [];
foreach ($_GET as $key => $val) {
    if (substr($key, 0, 4) == 'vnp_') {
        $vnpData[$key] = $val;
    }
}

// 1) Verify secure hash
$vnp_SecureHash = $vnpData['vnp_SecureHash'] ?? '';
unset($vnpData['vnp_SecureHash']);

ksort($vnpData);
$hashData = '';
$i = 0;
foreach ($vnpData as $key => $value) {
    if ($i == 1) {
        $hashData .= '&'.$key.'='.$value;
    } else {
        $hashData .= $key.'='.$value;
        $i = 1;
    }
}
$calculatedHash = hash_hmac('sha512', $hashData, $vnp_HashSecret);
if ($calculatedHash !== $vnp_SecureHash) {
    // Sai chữ ký
    echo '<script>alert("Invalid payment signature.");window.location.href="?module=cartsection&action=order";</script>';
    exit;
}

// 2) Kiểm tra trạng thái giao dịch
$vnp_ResponseCode      = $vnpData['vnp_ResponseCode']      ?? '';
$vnp_TransactionStatus = $vnpData['vnp_TransactionStatus'] ?? '';
$vnp_Amount            = isset($vnpData['vnp_Amount']) ? (int)$vnpData['vnp_Amount'] : 0; // đơn vị VND*100
$paidTotal             = (int)round($vnp_Amount / 100);

// Nếu không có session pending -> không thể tạo đơn
if (!$orderPending || empty($orderPending['total'])) {
    echo '<script>alert("Payment session not found. Please confirm your order again.");window.location.href="?module=cartsection&action=order";</script>';
    exit;
}

// So khớp số tiền
if ($paidTotal !== (int)$orderPending['total']) {
    echo '<script>alert("Payment amount mismatch.");window.location.href="?module=cartsection&action=order";</script>';
    exit;
}

// Chỉ xử lý thành công khi code 00
$success = ($vnp_ResponseCode === '00') || ($vnp_TransactionStatus === '00');

if (!$success) {
    // Thất bại: giữ nguyên giỏ, không trừ coupon, cho quay lại
    $msg = 'Payment failed (code: '.htmlspecialchars($vnp_ResponseCode).'). Please try again.';
    echo '<script>alert("'.$msg.'");window.location.href="?module=cartsection&action=order";</script>';
    exit;
}

// ====== Thanh toán thành công -> TẠO ĐƠN HÀNG ======
date_default_timezone_set('Asia/Ho_Chi_Minh');
$currentTime = date('Y-m-d H:i:s');

// Lấy user + giỏ hiện tại (đảm bảo data đúng thời điểm)
$token = session::getInstance()->getSession('tokenLogin');
$tokenModel = TokenLoginBUS::getInstance()->getModelByToken($token);
$userModel  = UserBUS::getInstance()->getModelById($tokenModel->getUserId());
$cartList   = CartsBUS::getInstance()->getModelByUserId($userModel->getId());

if (count($cartList) === 0) {
    echo '<script>alert("Your cart is empty.");window.location.href="?module=cartsection&action=cart";</script>';
    exit;
}

// Tạo order
$orderModel = new OrdersModel(null, null, null, null, null, null, null, null);
$orderModel->setUserId($userModel->getId());
$orderModel->setOrderDate($currentTime);
$orderModel->setTotalAmount((int)$orderPending['total']);
$orderModel->setCustomerName($orderPending['name'] ?? $userModel->getName());
$orderModel->setCustomerPhone($orderPending['phone'] ?? $userModel->getPhone());
$orderModel->setCustomerAddress($orderPending['address'] ?? $userModel->getAddress());
$orderModel->setStatus(OrderStatusEnums::PENDING);
OrdersBUS::getInstance()->addModel($orderModel);
OrdersBUS::getInstance()->refreshData();

$lastOrderId = OrdersBUS::getInstance()->getLastInsertId();

// Thêm order items
$totalCheck = 0;
foreach ($cartList as $cartModel) {
    $product = ProductBUS::getInstance()->getModelById($cartModel->getProductId());
    if (!$product) continue;

    $lineTotal = $product->getPrice() * $cartModel->getQuantity();
    $totalCheck += $lineTotal;

    $item = new OrderItemsModel(null, null, null, null, null, null);
    $item->setOrderId($lastOrderId);
    $item->setProductId($cartModel->getProductId());
    $item->setSizeId($cartModel->getSizeId());
    $item->setQuantity($cartModel->getQuantity());
    $item->setPrice($lineTotal);
    OrderItemsBUS::getInstance()->addModel($item);
    OrderItemsBUS::getInstance()->refreshData();
}

// Ghi Payment (methodId = 2: Credit Card/VNPAY)
$payment = new PaymentsModel(null, null, null, null, null);
$payment->setOrderId($lastOrderId);
$payment->setMethodId(PaymentMethodsBUS::getInstance()->getModelById(2)->getId());
$payment->setPaymentDate($currentTime);
$payment->setTotalPrice((int)$orderPending['total']);
PaymentsBUS::getInstance()->addModel($payment);
PaymentsBUS::getInstance()->refreshData();

// Nếu có discount -> TRỪ SỐ LƯỢNG MÃ Ở ĐÂY (sau khi thanh toán thành công)
if (!empty($orderPending['discount'])) {
    $coupon = CouponsBUS::getInstance()->getModelByCode($orderPending['discount']);
    if ($coupon && (int)$coupon->getQuantity() > 0) {
        $coupon->setQuantity($coupon->getQuantity() - 1);
        CouponsBUS::getInstance()->updateModel($coupon);
        CouponsBUS::getInstance()->refreshData();
    }
}

// Cập nhật tồn kho
foreach ($cartList as $cartModel) {
    $sizeItem = SizeItemsBUS::getInstance()->getModelBySizeIdAndProductId($cartModel->getSizeId(), $cartModel->getProductId());
    if ($sizeItem) {
        $newQty = $sizeItem->getQuantity() - $cartModel->getQuantity();
        if ($newQty < 0) $newQty = 0; // phòng thủ
        $sizeItem->setQuantity($newQty);
        SizeItemsBUS::getInstance()->updateModel($sizeItem);
    }
}
SizeItemsBUS::getInstance()->refreshData();

// Xóa giỏ hàng
foreach ($cartList as $cartModel) {
    CartsBUS::getInstance()->deleteModel($cartModel->getId());
    CartsBUS::getInstance()->refreshData();
}

// Xóa session pending
session::getInstance()->removeSession('order_pending');

// Hoàn tất
echo '<script>alert("Payment successful! Order has been created. Thank you!");window.location.href="?module=indexphp&action=product";</script>';
exit;
