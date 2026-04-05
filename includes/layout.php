<?php
function renderHead($title = 'Mobilla')
{
  echo <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>{$title} — Mobilla</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Albert+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/taskflow/assets/css/style.css">
</head>
<body>
HTML;
}

function renderSidebar($user)
{
  $role = $user['role'];
  $avatar = htmlspecialchars($user['avatar']);
  $name = htmlspecialchars($user['name']);
  $roleLabel = ['manager' => 'Manager', 'employee' => 'Employee'][$role];

  $navItems = [
    'manager' => [
      ['icon' => '📊', 'label' => 'Overview', 'href' => 'dashboard.php'],
      ['icon' => '📋', 'label' => 'Tasks', 'href' => 'dashboard.php?tab=tasks'],
      ['icon' => '👥', 'label' => 'My Team', 'href' => 'dashboard.php?tab=team'],
      ['icon' => '🧑‍💼', 'label' => 'Manage Users', 'href' => 'users.php'],
      ['icon' => '📝', 'label' => 'Notepad', 'href' => '#notepad', 'onclick' => 'openNotepad()'],
    ],
    'employee' => [
      ['icon' => '✅', 'label' => 'My Tasks', 'href' => 'dashboard.php'],
      ['icon' => '📈', 'label' => 'Progress', 'href' => 'dashboard.php?tab=tracker'],
    ],
  ];

  $items = $navItems[$role] ?? [];
  $navHtml = '';
  $current = basename($_SERVER['PHP_SELF']);
  foreach ($items as $item) {
    $isAnchor = strpos($item['href'], '#') === 0;
    $active = (!$isAnchor && strpos($item['href'], $current) !== false) ? 'active' : '';
    $href = $isAnchor ? '#' : '/taskflow/' . $item['href'];
    $onclick = isset($item['onclick']) ? ' onclick="' . $item['onclick'] . '; return false;"' : '';
    $navHtml .= '<a href="' . $href . '" class="nav-item ' . $active . '"' . $onclick . '>'
      . '<span class="nav-icon">' . $item['icon'] . '</span>'
      . '<span>' . $item['label'] . '</span></a>';
  }

  echo <<<HTML
<div class="sidebar">
  <div class="sidebar-logo">
    <div class="logo-title"><a href="/taskflow/index.php"><img src="https://cdn.shopify.com/s/files/1/0592/2740/6513/files/Mobilla-logo.png?v=1755781601" alt="" style="width:200px;"></a></div>
    <div class="logo-sub">Task Management System</div>
  </div>
  <div class="user-pill">
    <div class="avatar">{$avatar}</div>
    <div>
      <div class="user-name">{$name}</div>
      <div class="user-role">{$roleLabel}</div>
    </div>
  </div>
  <nav class="nav">
    {$navHtml}
  </nav>
  <a href="/taskflow/logout.php" class="switch-btn">⇄ Switch Profile</a>
</div>
HTML;
}

function renderNotepad()
{
  echo <<<'NOTEPADHTML'
<!-- Notepad Modal -->
<div id="notepad-overlay" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.55);z-index:9999;align-items:center;justify-content:center;">
  <div style="background:#1a2e3b;border-radius:18px;width:100%;max-width:540px;max-height:80vh;display:flex;flex-direction:column;box-shadow:0 24px 64px rgba(0,0,0,.4);position:relative;overflow:hidden;">
    
    <!-- Header -->
    <div style="padding:20px 24px 14px;border-bottom:1px solid rgba(255,255,255,.1);display:flex;align-items:center;justify-content:space-between;flex-shrink:0;">
      <div style="display:flex;align-items:center;gap:10px;">
        <span style="font-size:22px;">📝</span>
        <div>
          <div style="font-family:'Playfair Display',serif;font-size:1.1rem;color:#fff;font-weight:600;">Manager Notepad</div>
          <div style="font-size:.75rem;color:rgba(255,255,255,.4);margin-top:1px;">Notes auto-saved to your browser</div>
        </div>
      </div>
      <div style="display:flex;gap:8px;align-items:center;">
        <button onclick="clearNotepad()" title="Clear all" style="background:rgba(255,255,255,.07);border:1px solid rgba(255,255,255,.12);color:rgba(255,255,255,.5);padding:5px 10px;border-radius:6px;font-size:11px;cursor:pointer;transition:all .15s;" onmouseover="this.style.background='rgba(220,53,69,.25)';this.style.color='#ff6b6b'" onmouseout="this.style.background='rgba(255,255,255,.07)';this.style.color='rgba(255,255,255,.5)'">🗑 Clear</button>
        <button onclick="closeNotepad()" style="background:none;border:none;font-size:22px;cursor:pointer;color:rgba(255,255,255,.4);line-height:1;padding:0 4px;" onmouseover="this.style.color='#fff'" onmouseout="this.style.color='rgba(255,255,255,.4)'">×</button>
      </div>
    </div>

    <!-- Toolbar -->
    <div style="padding:10px 16px;border-bottom:1px solid rgba(255,255,255,.07);display:flex;gap:6px;flex-shrink:0;flex-wrap:wrap;">
      <button onclick="npFormat('bold')" title="Bold" style="width:30px;height:28px;background:rgba(255,255,255,.07);border:1px solid rgba(255,255,255,.1);color:rgba(255,255,255,.7);border-radius:5px;cursor:pointer;font-weight:700;font-size:13px;">B</button>
      <button onclick="npFormat('italic')" title="Italic" style="width:30px;height:28px;background:rgba(255,255,255,.07);border:1px solid rgba(255,255,255,.1);color:rgba(255,255,255,.7);border-radius:5px;cursor:pointer;font-style:italic;font-size:13px;">I</button>
      <button onclick="npFormat('underline')" title="Underline" style="width:30px;height:28px;background:rgba(255,255,255,.07);border:1px solid rgba(255,255,255,.1);color:rgba(255,255,255,.7);border-radius:5px;cursor:pointer;text-decoration:underline;font-size:13px;">U</button>
      <div style="width:1px;background:rgba(255,255,255,.1);margin:2px 4px;"></div>
      <button onclick="npInsertBullet()" title="Bullet point" style="height:28px;padding:0 10px;background:rgba(255,255,255,.07);border:1px solid rgba(255,255,255,.1);color:rgba(255,255,255,.7);border-radius:5px;cursor:pointer;font-size:12px;">• List</button>
      <button onclick="npInsertLine()" title="Divider" style="height:28px;padding:0 10px;background:rgba(255,255,255,.07);border:1px solid rgba(255,255,255,.1);color:rgba(255,255,255,.7);border-radius:5px;cursor:pointer;font-size:12px;">── Line</button>
      <div style="flex:1;"></div>
      <span id="notepad-saved-status" style="font-size:11px;color:rgba(255,255,255,.3);align-self:center;"></span>
    </div>

    <!-- Editor -->
    <div id="notepad-editor" contenteditable="true" spellcheck="true"
      style="flex:1;min-height:320px;max-height:420px;overflow-y:auto;padding:18px 22px;color:rgba(255,255,255,.85);font-size:.9rem;line-height:1.7;outline:none;font-family:'Albert Sans',sans-serif;"
      oninput="npSave()"
      placeholder="Start typing your notes here...">
    </div>

    <!-- Footer -->
    <div style="padding:10px 22px 14px;border-top:1px solid rgba(255,255,255,.07);display:flex;justify-content:space-between;align-items:center;flex-shrink:0;">
      <span id="notepad-wordcount" style="font-size:.75rem;color:rgba(255,255,255,.3);">0 words</span>
      <button onclick="npCopyToClipboard()" style="background:rgba(255,139,33,.15);border:1px solid rgba(255,139,33,.3);color:#ff8b21;padding:6px 14px;border-radius:7px;font-size:.8rem;font-weight:600;cursor:pointer;transition:all .15s;" onmouseover="this.style.background='rgba(255,139,33,.25)'" onmouseout="this.style.background='rgba(255,139,33,.15)'">📋 Copy All</button>
    </div>
  </div>
</div>

<style>
#notepad-editor:empty:before { content: attr(placeholder); color: rgba(255,255,255,.2); pointer-events: none; }
#notepad-editor:focus { outline: none; }
#notepad-editor ul { margin: 4px 0; padding-left: 18px; }
</style>

<script>
const NP_KEY = 'mobilla_notepad_v1';
let npSaveTimer = null;

function openNotepad() {
  const el = document.getElementById('notepad-editor');
  const saved = localStorage.getItem(NP_KEY);
  if (saved) el.innerHTML = saved;
  npUpdateWordCount();
  document.getElementById('notepad-overlay').style.display = 'flex';
  setTimeout(() => el.focus(), 80);
}

function closeNotepad() {
  document.getElementById('notepad-overlay').style.display = 'none';
}

function npSave() {
  const el = document.getElementById('notepad-editor');
  localStorage.setItem(NP_KEY, el.innerHTML);
  npUpdateWordCount();
  const status = document.getElementById('notepad-saved-status');
  status.textContent = 'Saved ✓';
  clearTimeout(npSaveTimer);
  npSaveTimer = setTimeout(() => status.textContent = '', 2000);
}

function clearNotepad() {
  if (!confirm('Clear all notes? This cannot be undone.')) return;
  document.getElementById('notepad-editor').innerHTML = '';
  localStorage.removeItem(NP_KEY);
  npUpdateWordCount();
}

function npFormat(cmd) {
  document.getElementById('notepad-editor').focus();
  document.execCommand(cmd, false, null);
  npSave();
}

function npInsertBullet() {
  document.getElementById('notepad-editor').focus();
  document.execCommand('insertUnorderedList', false, null);
  npSave();
}

function npInsertLine() {
  document.getElementById('notepad-editor').focus();
  document.execCommand('insertHTML', false, '<hr style="border:none;border-top:1px solid rgba(255,255,255,.15);margin:10px 0;">');
  npSave();
}

function npUpdateWordCount() {
  const text = document.getElementById('notepad-editor').innerText || '';
  const words = text.trim() ? text.trim().split(/\s+/).length : 0;
  document.getElementById('notepad-wordcount').textContent = words + ' word' + (words !== 1 ? 's' : '');
}

function npCopyToClipboard() {
  const text = document.getElementById('notepad-editor').innerText;
  navigator.clipboard.writeText(text).then(() => {
    const btn = event.target;
    btn.textContent = '✓ Copied!';
    setTimeout(() => btn.textContent = '📋 Copy All', 2000);
  });
}

document.getElementById('notepad-overlay').addEventListener('click', function(e) {
  if (e.target === this) closeNotepad();
});
</script>
NOTEPADHTML;
}
