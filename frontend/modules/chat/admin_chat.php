<?php
requireLogin();
use backend\services\session;
use backend\bus\TokenLoginBUS;
use backend\bus\UserBUS;

$token = session::getInstance()->getSession('tokenLogin');
$tokenModel = TokenLoginBUS::getInstance()->getModelByToken($token);
$me = UserBUS::getInstance()->getModelById($tokenModel->getUserId());

if (!$me || !in_array($me->getRoleId(), [1,2,3])) {
  echo '<script>alert("Forbidden"); window.location.href="?module=indexphp&action=product";</script>'; exit;
}
?>
<div id="header">
  <meta charset="UTF-8">
  <title>Admin Chat</title>
  <link rel="stylesheet" href="<?php echo _WEB_HOST_TEMPLATE ?>/css/style.css">
  <?php layouts("header") ?>
</div>

<style>
.chat-admin-wrap { display: grid; grid-template-columns: 300px 1fr; height: calc(100vh - 120px); }
.chat-sidebar { border-right: 1px solid #334155; overflow-y:auto; background:#0b1220; color:#fff; }
.chat-main    { display:flex; flex-direction:column; background:#101827; color:#fff; }
.conv-item { padding:10px 12px; border-bottom:1px solid #1f2937; cursor:pointer; }
.conv-item:hover { background:#0a1220; }
.conv-item .name { font-weight:700; }
.conv-item .meta { font-size:12px; opacity:.8; }
.unread { background:#1e3a8a; color:#fff; padding:2px 6px; border-radius:999px; font-size:12px; margin-left:8px; }
.chat-log { flex:1; overflow-y:auto; padding:14px; }
.msg { margin:6px 0; display:flex; }
.msg.admin { justify-content:flex-end; }
.msg .bubble { max-width:70%; padding:8px 10px; border-radius:10px; font-size:13px; }
.msg.admin .bubble { background:#2563eb; }
.msg.user  .bubble { background:#334155; }
.chat-input { display:flex; gap:8px; padding:10px; border-top:1px solid #1f2937; }
.chat-input input { flex:1; padding:10px; border-radius:8px; border:1px solid #334155; background:#0b1220; color:#fff; }
.chat-input button { padding:10px 14px; border:none; border-radius:8px; background:#0a7cff; color:#fff; font-weight:700; }
</style>

<div class="chat-admin-wrap">
  <div class="chat-sidebar">
    <div style="padding:12px; font-weight:800; border-bottom:1px solid #1f2937;">Hội thoại</div>
    <div id="conv-list"></div>
  </div>
  <div class="chat-main">
    <div id="chat-log" class="chat-log"></div>
    <div class="chat-input">
      <input id="chat-admin-text" type="text" placeholder="Nhập trả lời...">
      <button id="chat-admin-send">Gửi</button>
    </div>
  </div>
</div>

<script>
(function(){
  const convListEl = document.getElementById('conv-list');
  const logEl = document.getElementById('chat-log');
  const txtEl = document.getElementById('chat-admin-text');
  const btnSend = document.getElementById('chat-admin-send');

  let activeConv = null;
  let pollTimer = null;

  function loadConversations() {
    fetch('<?php echo _WEB_HOST; ?>/modules/chat/chat_admin_list.php', {credentials:'include'})
      .then(r=>r.json())
      .then(data=>{
        convListEl.innerHTML = '';
        (data.conversations||[]).forEach(c=>{
          const item = document.createElement('div');
          item.className = 'conv-item';
          item.innerHTML = `
            <div class="name">${c.user_name || ('User #'+c.user_id)}
              ${c.unread>0?`<span class="unread">${c.unread}</span>`:''}
            </div>
            <div class="meta">#${c.id} • ${c.last_message_at}</div>
          `;
          item.onclick = ()=> {
            activeConv = c.id;
            loadMessages();
            if (pollTimer) clearInterval(pollTimer);
            pollTimer = setInterval(loadMessages, 3000);
          };
          convListEl.appendChild(item);
        });
      });
  }

  function append(m){
    const wrap = document.createElement('div');
    wrap.className = 'msg '+ (m.sender_type === 'admin' ? 'admin' : 'user');
    const b = document.createElement('div');
    b.className = 'bubble';
    b.textContent = m.content;
    wrap.appendChild(b);
    logEl.appendChild(wrap);
  }

  function loadMessages() {
    if (!activeConv) return;
    fetch('<?php echo _WEB_HOST; ?>/modules/chat/chat_admin_fetch.php?conversation_id=' + activeConv, {credentials:'include'})
      .then(r=>r.json())
      .then(data=>{
        logEl.innerHTML = '';
        (data.messages||[]).forEach(append);
        logEl.scrollTop = logEl.scrollHeight;
        // refresh list để cập nhật badge unread
        loadConversations();
      });
  }

  function send(){
    if (!activeConv) return;
    const content = txtEl.value.trim();
    if (!content) return;
    fetch('<?php echo _WEB_HOST; ?>/modules/chat/chat_admin_send.php', {
      method:'POST',
      credentials: 'include',
      headers:{'Content-Type':'application/x-www-form-urlencoded'},
      body: new URLSearchParams({conversation_id: activeConv, content})
    })
    .then(r=>r.json())
    .then(res=>{
      if (res.ok) {
        txtEl.value = '';
        append({sender_type:'admin', content});
        logEl.scrollTop = logEl.scrollHeight;
      }
    });
  }

  btnSend.addEventListener('click', send);
  txtEl.addEventListener('keydown', e=>{ if(e.key==='Enter') send(); });

  loadConversations();
  setInterval(loadConversations, 5000);
})();
</script>
