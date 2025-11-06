<?php
// frontend/modules/chat/chat_user_fetch.php
require_once '../../config.php';
use backend\services\session;
use backend\bus\TokenLoginBUS;
use backend\bus\UserBUS;

header('Content-Type: application/json; charset=utf-8');

$token = session::getInstance()->getSession('tokenLogin');
if (!$token) { http_response_code(401); echo json_encode(['error'=>'Not logged in']); exit; }
$tokenModel = TokenLoginBUS::getInstance()->getModelByToken($token);
$user = UserBUS::getInstance()->getModelById($tokenModel->getUserId());
if (!$user) { http_response_code(401); echo json_encode(['error'=>'No user']); exit; }

// KẾT NỐI DB
$pdo = new PDO('mysql:host=localhost;dbname=YOUR_DB;charset=utf8','YOUR_USER','YOUR_PASS');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// Lấy hội thoại
$stmt = $pdo->prepare("SELECT id FROM chat_conversations WHERE user_id=?");
$stmt->execute([$user->getId()]);
$convId = $stmt->fetchColumn();

if (!$convId) { echo json_encode(['messages'=>[]]); exit; }

$since = $_GET['since'] ?? null; // ISO string hoặc 'Y-m-d H:i:s'
if ($since) {
  $stmt = $pdo->prepare("SELECT * FROM chat_messages WHERE conversation_id=? AND created_at> ? ORDER BY id ASC");
  $stmt->execute([$convId, $since]);
} else {
  $stmt = $pdo->prepare("SELECT * FROM chat_messages WHERE conversation_id=? ORDER BY id ASC LIMIT 200");
  $stmt->execute([$convId]);
}
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Đánh dấu đã đọc các tin admin gửi cho user
$pdo->prepare("UPDATE chat_messages SET is_read=1 WHERE conversation_id=? AND sender_type='admin'")->execute([$convId]);

echo json_encode(['messages'=>$rows, 'server_time'=>date('Y-m-d H:i:s')]);
