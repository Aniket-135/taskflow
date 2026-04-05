<?php
require_once __DIR__ . '/includes/db.php';
session_start();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['user_id'])) {
  $db = getDB();
  $stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
  $stmt->execute([(int) $_POST['user_id']]);
  $user = $stmt->fetch();
  if ($user) {
    $_SESSION['user_id'] = $user['id'];
    header('Location: /taskflow/dashboard.php');
    exit;
  }
}

$db = getDB();
$users = $db->query("SELECT * FROM users ORDER BY role, name")->fetchAll();
$grouped = ['manager' => [], 'employee' => []];
foreach ($users as $u) {
  if (isset($grouped[$u['role']]))
    $grouped[$u['role']][] = $u;
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Mobilla — Select Profile</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link
    href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Albert+Sans:wght@300;400;500;600;700&display=swap"
    rel="stylesheet">
  <link rel="stylesheet" href="/taskflow/assets/css/style.css">
</head>

<body>
  <div class="select-page">

    <div class="select-header">
      <div class="select-logo"><img
          src="https://cdn.shopify.com/s/files/1/0592/2740/6513/files/Mobilla-logo.png?v=1755781601" alt=""></div>

    </div>

    <div class="select-sections">

      <!-- Managers -->
      <?php if ($grouped['manager']): ?>
        <div>
          <div class="section-label">🗂️ Managers</div>
          <div class="cards cards-2">
            <?php foreach ($grouped['manager'] as $u): ?>
              <button type="button" class="user-card" onclick="openManagerAuth(<?= $u['id'] ?>)">
                <span class="card-arrow">›</span>
                <div class="card-avatar-wrap av-manager"><?= htmlspecialchars($u['avatar']) ?></div>
                <div class="card-name"><?= htmlspecialchars($u['name']) ?></div>
                <div class="card-sub">Full overview — Assign &amp; monitor all tasks</div>
                <div class="card-cta">Enter Dashboard →</div>
              </button>
            <?php endforeach; ?>
          </div>
        </div>
      <?php endif; ?>

      <!-- Employees -->
      <?php if ($grouped['employee']): ?>
        <div>
          <div class="section-label">👤 Employees</div>
          <div class="cards cards-4">
            <?php foreach ($grouped['employee'] as $u):
              $mgr = null;
              if ($u['manager_id']) {
                $ms = $db->prepare("SELECT name FROM users WHERE id=?");
                $ms->execute([$u['manager_id']]);
                $mgr = $ms->fetch();
              }
              $empName = htmlspecialchars($u['name'], ENT_QUOTES);
              ?>
              <button type="button" class="user-card" onclick="openEmployeeAuth(<?= $u['id'] ?>, '<?= $empName ?>')">
                <span class="card-arrow">›</span>
                <div class="card-avatar-wrap av-employee"><?= htmlspecialchars($u['avatar']) ?></div>
                <div class="card-name"><?= htmlspecialchars($u['name']) ?></div>
                <div class="card-sub">
                  <?= $mgr ? 'Under ' . htmlspecialchars(explode(' ', $mgr['name'])[0]) : 'Employee' ?>
                </div>
                <div class="card-cta">My Tasks →</div>
              </button>
            <?php endforeach; ?>
          </div>
        </div>
      <?php endif; ?>

    </div>
  </div>
  <!-- Hidden form used by employee auth modal -->
  <form id="employee-login-form" method="POST" style="display:none">
    <input type="hidden" name="user_id" id="employee-user-id-input">
  </form>

  <!-- Employee Auth Modal -->
  <div id="employee-auth-overlay"
    style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.55);z-index:9999;align-items:center;justify-content:center;">
    <div
      style="background:#fff;border-radius:18px;padding:36px 32px 28px;width:100%;max-width:380px;box-shadow:0 20px 60px rgba(0,0,0,.25);position:relative;">
      <button onclick="closeEmployeeAuth()"
        style="position:absolute;top:14px;right:18px;background:none;border:none;font-size:22px;cursor:pointer;color:#aaa;line-height:1;">×</button>
      <div style="font-size:28px;margin-bottom:6px;">👤</div>
      <h2 id="emp-modal-title" style="margin:0 0 4px;font-size:1.25rem;font-family:'Playfair Display',serif;">Employee
        Access</h2>
      <p style="margin:0 0 22px;color:#888;font-size:.875rem;">Enter your name and password to continue</p>

      <div id="employee-auth-error"
        style="display:none;background:#fff0f0;color:#c0392b;border:1px solid #f5c6cb;border-radius:8px;padding:10px 14px;margin-bottom:16px;font-size:.85rem;">
      </div>

      <label
        style="display:block;font-size:.8rem;font-weight:600;color:#555;margin-bottom:5px;text-transform:uppercase;letter-spacing:.04em;">Your
        Name (ID)</label>
      <input id="emp-id-input" type="text" placeholder="e.g. Sneha Patel" autocomplete="off"
        style="width:100%;box-sizing:border-box;padding:10px 14px;border:1.5px solid #ddd;border-radius:10px;font-size:.95rem;margin-bottom:14px;outline:none;transition:border .2s;"
        onfocus="this.style.borderColor='#48cfad'" onblur="this.style.borderColor='#ddd'">

      <label
        style="display:block;font-size:.8rem;font-weight:600;color:#555;margin-bottom:5px;text-transform:uppercase;letter-spacing:.04em;">Password</label>
      <div style="position:relative;margin-bottom:22px;">
        <input id="emp-pass-input" type="password" placeholder="Enter password" autocomplete="off"
          style="width:100%;box-sizing:border-box;padding:10px 44px 10px 14px;border:1.5px solid #ddd;border-radius:10px;font-size:.95rem;outline:none;transition:border .2s;"
          onfocus="this.style.borderColor='#48cfad'" onblur="this.style.borderColor='#ddd'"
          onkeydown="if(event.key==='Enter')submitEmployeeAuth()">
        <button type="button" onclick="toggleEmpPassVis()"
          style="position:absolute;right:12px;top:50%;transform:translateY(-50%);background:none;border:none;cursor:pointer;font-size:16px;color:#aaa;"
          id="emp-eye-btn">👁</button>
      </div>

      <button onclick="submitEmployeeAuth()"
        style="width:100%;padding:12px;background:linear-gradient(135deg,#48cfad,#3bb6d5);color:#fff;border:none;border-radius:12px;font-size:1rem;font-weight:600;cursor:pointer;transition:opacity .2s;"
        onmouseover="this.style.opacity='.88'" onmouseout="this.style.opacity='1'">
        My Tasks →
      </button>
    </div>
  </div>

  <!-- Hidden form used by manager auth modal -->
  <form id="manager-login-form" method="POST" style="display:none">
    <input type="hidden" name="user_id" id="manager-user-id-input">
  </form>

  <!-- Manager Auth Modal -->
  <div id="manager-auth-overlay"
    style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.55);z-index:9999;display:none;align-items:center;justify-content:center;">
    <div
      style="background:#fff;border-radius:18px;padding:36px 32px 28px;width:100%;max-width:380px;box-shadow:0 20px 60px rgba(0,0,0,.25);position:relative;">
      <button onclick="closeManagerAuth()"
        style="position:absolute;top:14px;right:18px;background:none;border:none;font-size:22px;cursor:pointer;color:#aaa;line-height:1;">×</button>
      <div style="font-size:28px;margin-bottom:6px;">🔐</div>
      <h2 style="margin:0 0 4px;font-size:1.25rem;font-family:'Playfair Display',serif;">Manager Access</h2>
      <p style="margin:0 0 22px;color:#888;font-size:.875rem;">Enter your credentials to continue</p>

      <div id="manager-auth-error"
        style="display:none;background:#fff0f0;color:#c0392b;border:1px solid #f5c6cb;border-radius:8px;padding:10px 14px;margin-bottom:16px;font-size:.85rem;">
      </div>

      <label
        style="display:block;font-size:.8rem;font-weight:600;color:#555;margin-bottom:5px;text-transform:uppercase;letter-spacing:.04em;">Manager
        ID</label>
      <input id="mgr-id-input" type="text" placeholder="e.g. manager" autocomplete="off"
        style="width:100%;box-sizing:border-box;padding:10px 14px;border:1.5px solid #ddd;border-radius:10px;font-size:.95rem;margin-bottom:14px;outline:none;transition:border .2s;"
        onfocus="this.style.borderColor='#6c63ff'" onblur="this.style.borderColor='#ddd'">

      <label
        style="display:block;font-size:.8rem;font-weight:600;color:#555;margin-bottom:5px;text-transform:uppercase;letter-spacing:.04em;">Password</label>
      <div style="position:relative;margin-bottom:22px;">
        <input id="mgr-pass-input" type="password" placeholder="Enter password" autocomplete="off"
          style="width:100%;box-sizing:border-box;padding:10px 44px 10px 14px;border:1.5px solid #ddd;border-radius:10px;font-size:.95rem;outline:none;transition:border .2s;"
          onfocus="this.style.borderColor='#6c63ff'" onblur="this.style.borderColor='#ddd'"
          onkeydown="if(event.key==='Enter')submitManagerAuth()">
        <button type="button" onclick="togglePassVis()"
          style="position:absolute;right:12px;top:50%;transform:translateY(-50%);background:none;border:none;cursor:pointer;font-size:16px;color:#aaa;"
          id="pass-eye-btn">👁</button>
      </div>

      <button onclick="submitManagerAuth()"
        style="width:100%;padding:12px;background:linear-gradient(135deg,#6c63ff,#48cfad);color:#fff;border:none;border-radius:12px;font-size:1rem;font-weight:600;cursor:pointer;transition:opacity .2s;"
        onmouseover="this.style.opacity='.88'" onmouseout="this.style.opacity='1'">
        Enter Dashboard →
      </button>
    </div>
  </div>

  <script src="/taskflow/assets/js/app.js"></script>
  <script>
    const EMPLOYEE_PASS = '0000';

    function openEmployeeAuth(userId, empName) {
      document.getElementById('employee-user-id-input').value = userId;
      document.getElementById('emp-modal-title').textContent = empName + ' — Access';
      document.getElementById('emp-id-input').value = '';
      document.getElementById('emp-pass-input').value = '';
      document.getElementById('employee-auth-error').style.display = 'none';
      const overlay = document.getElementById('employee-auth-overlay');
      overlay.style.display = 'flex';
      // Store the expected name for validation
      overlay.dataset.expectedName = empName;
      setTimeout(() => document.getElementById('emp-id-input').focus(), 80);
    }

    function closeEmployeeAuth() {
      document.getElementById('employee-auth-overlay').style.display = 'none';
    }

    function toggleEmpPassVis() {
      const inp = document.getElementById('emp-pass-input');
      const btn = document.getElementById('emp-eye-btn');
      if (inp.type === 'password') { inp.type = 'text'; btn.textContent = '🙈'; }
      else { inp.type = 'password'; btn.textContent = '👁'; }
    }

    function submitEmployeeAuth() {
      const enteredName = document.getElementById('emp-id-input').value.trim();
      const enteredPass = document.getElementById('emp-pass-input').value;
      const expectedName = document.getElementById('employee-auth-overlay').dataset.expectedName;

      const errEl = document.getElementById('employee-auth-error');
      function showEmpError(msg) { errEl.textContent = msg; errEl.style.display = 'block'; }

      if (!enteredName || !enteredPass) {
        showEmpError('Please enter both your Name and Password.');
        return;
      }
      if (enteredName.toLowerCase() !== expectedName.toLowerCase()) {
        showEmpError('Name does not match this profile. Please enter your own name.');
        document.getElementById('emp-id-input').focus();
        return;
      }
      if (enteredPass !== EMPLOYEE_PASS) {
        showEmpError('Incorrect password. Please try again.');
        document.getElementById('emp-pass-input').value = '';
        document.getElementById('emp-pass-input').focus();
        return;
      }
      document.getElementById('employee-login-form').submit();
    }

    document.getElementById('employee-auth-overlay').addEventListener('click', function (e) {
      if (e.target === this) closeEmployeeAuth();
    });

    const MANAGER_ID = 'manager';
    const MANAGER_PASS = 'Password-1234';

    function openManagerAuth(userId) {
      document.getElementById('manager-user-id-input').value = userId;
      document.getElementById('mgr-id-input').value = '';
      document.getElementById('mgr-pass-input').value = '';
      hideAuthError();
      const overlay = document.getElementById('manager-auth-overlay');
      overlay.style.display = 'flex';
      setTimeout(() => document.getElementById('mgr-id-input').focus(), 80);
    }

    function closeManagerAuth() {
      document.getElementById('manager-auth-overlay').style.display = 'none';
    }

    function showAuthError(msg) {
      const el = document.getElementById('manager-auth-error');
      el.textContent = msg;
      el.style.display = 'block';
    }

    function hideAuthError() {
      document.getElementById('manager-auth-error').style.display = 'none';
    }

    function togglePassVis() {
      const inp = document.getElementById('mgr-pass-input');
      const btn = document.getElementById('pass-eye-btn');
      if (inp.type === 'password') { inp.type = 'text'; btn.textContent = '🙈'; }
      else { inp.type = 'password'; btn.textContent = '👁'; }
    }

    function submitManagerAuth() {
      const enteredId = document.getElementById('mgr-id-input').value.trim();
      const enteredPass = document.getElementById('mgr-pass-input').value;

      if (!enteredId || !enteredPass) {
        showAuthError('Please enter both Manager ID and Password.');
        return;
      }
      if (enteredId !== MANAGER_ID || enteredPass !== MANAGER_PASS) {
        showAuthError('Incorrect Manager ID or Password. Please try again.');
        document.getElementById('mgr-pass-input').value = '';
        document.getElementById('mgr-pass-input').focus();
        return;
      }
      // Credentials correct — submit the hidden form
      document.getElementById('manager-login-form').submit();
    }

    // Close modal when clicking the dark overlay background
    document.getElementById('manager-auth-overlay').addEventListener('click', function (e) {
      if (e.target === this) closeManagerAuth();
    });
  </script>
</body>

</html>