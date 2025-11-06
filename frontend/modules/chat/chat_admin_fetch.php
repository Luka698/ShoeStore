<?php
// frontend/modules/chat/chat_admin_fetch.php
require_once '../../config.php';
use backend\services\session;
use backend\bus\TokenLoginBUS;
use backend\bus\UserBUS;

header('Content-Type: application/json; charset=utf-8');

$token = session::getInstance()->getSession('tokenLogin');
if (!$token) { http_response_code(401); echo json_encode(['error'=>'Not logged in']); exit; }
$tokenModel = TokenLoginBUS::getInstance()->getModelByToken($token);
$admin = UserBUS::getInstance()->getModelById($tokenModel->getUserId());
if (!$admin || !in_array($admin->getRoleId(), [1,2,3])) { http_response_code(403); echo json_encode(['error'=>'Forbidden']); exit; }

$convId = (int)($_GET['conversation_id'] ?? 0);
if ($convId <= 0) { http_response_code(400); echo json_encode(['error'=>'Missing conversation_id']); exit; }

// DB
$pdo = new PDO('mysql:host=localhost;dbname=YOUR_DB;charset=utf8','YOUR_USER','YOUR_PASS');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$stmt = $pdo->prepare("SELECT * FROM chat_messages WHERE conversation_id=? ORDER BY id ASC LIMIT 500");
$stmt->execute([$convId]);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Đánh dấu đã đọc tin của user
$pdo->prepare("UPDATE chat_messages SET is_read=1 WHERE conversation_id=? AND sender_type='user'")->execute([$convId]);

echo json_encode(['messages'=>$rows]);
