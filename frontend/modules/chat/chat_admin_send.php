<?php
// frontend/modules/chat/chat_admin_send.php
require_once '../../config.php';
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
$admin = UserBUS::getInstance()->getModelById($tokenModel->getUserId());
if (!$admin || !in_array($admin->getRoleId(), [1,2,3])) { http_response_code(403); echo json_encode(['error'=>'Forbidden']); exit; }

$convId  = (int)($_POST['conversation_id'] ?? 0);
$content = trim($_POST['content'] ?? '');
if ($convId <= 0 || $content === '') { http_response_code(400); echo json_encode(['error'=>'Bad request']); exit; }

// DB
$pdo = new PDO('mysql:host=localhost;dbname=YOUR_DB;charset=utf8','YOUR_USER','YOUR_PASS');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// Insert message
$pdo->prepare("INSERT INTO chat_messages(conversation_id,sender_type,sender_id,content) VALUES(?,?,?,?)")
    ->execute([$convId, 'admin', $admin->getId(), $content]);

$pdo->prepare("UPDATE chat_conversations SET last_message_at=NOW() WHERE id=?")->execute([$convId]);

echo json_encode(['ok'=>true]);
