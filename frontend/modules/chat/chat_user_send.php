<?php
// frontend/modules/chat/chat_user_send.php
require_once '../../config.php';
// TODO: include file khởi tạo DB, session, và requireLogin()
// ví dụ: require_once '../../backend/init.php';

use backend\services\session;
use backend\bus\TokenLoginBUS;
use backend\bus\UserBUS;

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  http_response_code(405); echo json_encode(['error'=>'Method not allowed']); exit;
}

$token = session::getInstance()->getSession('tokenLogin');
if (!$token) { http_response_code(401); echo json_encode(['error'=>'Not logged in']); exit; }
$tokenModel = TokenLoginBUS::getInstance()->getModelByToken($token);
$user = UserBUS::getInstance()->getModelById($tokenModel->getUserId());
if (!$user) { http_response_code(401); echo json_encode(['error'=>'No user']); exit; }

$content = trim($_POST['content'] ?? '');
if ($content === '') { echo json_encode(['ok'=>false]); exit; }

// KẾT NỐI DB (dùng PDO hoặc kết nối sẵn có của bạn)
$pdo = new PDO('mysql:host=localhost;dbname=YOUR_DB;charset=utf8','YOUR_USER','YOUR_PASS');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// Tạo hội thoại nếu chưa có
$stmt = $pdo->prepare("SELECT id FROM chat_conversations WHERE user_id=?");
$stmt->execute([$user->getId()]);
$convId = $stmt->fetchColumn();

if (!$convId) {
  $pdo->prepare("INSERT INTO chat_conversations(user_id) VALUES(?)")->execute([$user->getId()]);
  $convId = $pdo->lastInsertId();
}

// Lưu tin nhắn
$pdo->prepare("INSERT INTO chat_messages(conversation_id,sender_type,sender_id,content) VALUES(?,?,?,?)")
    ->execute([$convId, 'user', $user->getId(), $content]);

$pdo->prepare("UPDATE chat_conversations SET last_message_at=NOW() WHERE id=?")->execute([$convId]);

echo json_encode(['ok'=>true]);
