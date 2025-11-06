<?php
// frontend/modules/chat/chat_admin_list.php
require_once '../../config.php';
use backend\services\session;
use backend\bus\TokenLoginBUS;
use backend\bus\UserBUS;

header('Content-Type: application/json; charset=utf-8');

$token = session::getInstance()->getSession('tokenLogin');
if (!$token) { http_response_code(401); echo json_encode(['error'=>'Not logged in']); exit; }
$tokenModel = TokenLoginBUS::getInstance()->getModelByToken($token);
$admin = UserBUS::getInstance()->getModelById($tokenModel->getUserId());
if (!$admin) { http_response_code(401); echo json_encode(['error'=>'No user']); exit; }

// quyền admin 1,2,3
if (!in_array($admin->getRoleId(), [1,2,3])) {
  http_response_code(403); echo json_encode(['error'=>'Forbidden']); exit;
}

// DB
$pdo = new PDO('mysql:host=localhost;dbname=YOUR_DB;charset=utf8','YOUR_USER','YOUR_PASS');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// Danh sách hội thoại mới nhất + số tin chưa đọc (từ user -> admin)
$sql = "
SELECT c.id, c.user_id, c.last_message_at,
       u.name as user_name,
       SUM(CASE WHEN m.sender_type='user' AND m.is_read=0 THEN 1 ELSE 0 END) as unread
FROM chat_conversations c
JOIN users u ON u.id = c.user_id
LEFT JOIN chat_messages m ON m.conversation_id = c.id
GROUP BY c.id, c.user_id, c.last_message_at, u.name
ORDER BY c.last_message_at DESC
";
$rows = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);

echo json_encode(['conversations'=>$rows]);
