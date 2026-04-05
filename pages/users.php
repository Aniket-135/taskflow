<?php
// pages/users.php — User Management (Manager only)
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';
requireRole('manager');

$user = getCurrentUser();
$db   = getDB();

$success = '';
$error   = '';

// ── Handle Add User ───────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add_user') {
        $name       = trim($_POST['name'] ?? '');
        $role       = $_POST['role'] ?? '';
        $avatar     = strtoupper(trim($_POST['avatar'] ?? ''));
        $manager_id = ($role === 'employee') ? ((int)($_POST['manager_id'] ?? 0) ?: null) : null;

        if (!$name || !$role || !$avatar) {
            $error = 'Please fill all required fields.';
        } elseif (!in_array($role, ['manager', 'employee'])) {
            $error = 'Invalid role selected.';
        } else {
            // Check for duplicate name
            $check = $db->prepare("SELECT id FROM users WHERE name = ?");
            $check->execute([$name]);
            if ($check->fetch()) {
                $error = 'A user with this name already exists.';
            } else {
                $stmt = $db->prepare("INSERT INTO users (name, email, password, role, manager_id, avatar)
                                      VALUES (?, ?, ?, ?, ?, ?)");
                // Use a dummy email and empty password (no login needed)
                $email = strtolower(str_replace(' ', '.', $name)) . '@taskflow.local';
                $stmt->execute([$name, $email, '', $role, $manager_id, substr($avatar, 0, 5)]);
                $success = "✅ {$name} added successfully as " . ucfirst($role) . "!";
            }
        }
    }

    if ($action === 'delete_user') {
        $del_id = (int)($_POST['del_id'] ?? 0);
        // Don't allow deleting sir
        $chk = $db->prepare("SELECT role FROM users WHERE id=?");
        $chk->execute([$del_id]);
        $chkUser = $chk->fetch();
        if ($chkUser && $chkUser['role'] === 'manager' && $chkUser['id'] === $user['id']) {
            $error = 'Cannot delete your own account.';
        } elseif ($del_id) {
            // Re-assign employees to null if their manager is deleted
            $db->prepare("UPDATE users SET manager_id=NULL WHERE manager_id=?")->execute([$del_id]);
            $db->prepare("DELETE FROM users WHERE id=?")->execute([$del_id]);
            $success = '🗑️ User removed successfully.';
        }
    }

    if ($action === 'edit_user') {
        $edit_id    = (int)($_POST['edit_id'] ?? 0);
        $name       = trim($_POST['name'] ?? '');
        $avatar     = strtoupper(trim($_POST['avatar'] ?? ''));
        $manager_id = (int)($_POST['manager_id'] ?? 0) ?: null;

        if (!$name || !$avatar) {
            $error = 'Name and avatar are required.';
        } else {
            $db->prepare("UPDATE users SET name=?, avatar=?, manager_id=? WHERE id=?")
               ->execute([$name, substr($avatar,0,5), $manager_id, $edit_id]);
            $success = '✏️ User updated successfully.';
        }
    }
}

// ── Fetch users ───────────────────────────────────────────
$allUsers  = $db->query("SELECT u.*, m.name as manager_name
                          FROM users u
                          LEFT JOIN users m ON m.id = u.manager_id
                          ORDER BY u.role, u.name")->fetchAll();
$managers  = array_filter($allUsers, fn($u) => $u['role'] === 'manager');
$employees = array_filter($allUsers, fn($u) => $u['role'] === 'employee');

renderHead('User Management');
?>
<div class="app">
<?php renderSidebar($user); ?>
<div class="main">

  <!-- Topbar -->
  <div class="topbar">
    <div>
      <div class="page-title">User Management 👥</div>
      <div class="page-sub">Add, edit or remove managers and employees</div>
    </div>
    <button class="btn btn-primary" onclick="openModal('addModal')">+ Add New User</button>
  </div>

  <div class="content">

    <?php if ($success): ?>
      <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
    <?php elseif ($error): ?>
      <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <!-- Stats row -->
    <div class="stats-row stats-3 mb-24">
      <div class="stat-card" style="border-top:3px solid var(--accent2)">
        <div class="stat-val" style="color:var(--accent2)"><?= count($managers) ?></div>
        <div class="stat-label">Total Managers</div>
      </div>
      <div class="stat-card" style="border-top:3px solid var(--accent)">
        <div class="stat-val" style="color:var(--accent)"><?= count($employees) ?></div>
        <div class="stat-label">Total Employees</div>
      </div>
      <div class="stat-card" style="border-top:3px solid var(--green)">
        <div class="stat-val" style="color:var(--green)"><?= count($managers) + count($employees) ?></div>
        <div class="stat-label">Total Team Members</div>
      </div>
    </div>

    <!-- Managers Table -->
    <div class="card mb-16">
      <div class="card-header">
        <span class="card-title">🗂️ Managers (<?= count($managers) ?>)</span>
        <button class="btn btn-ghost btn-sm" onclick="openModal('addModal');setRole('manager')">+ Add Manager</button>
      </div>
      <?php if (!$managers): ?>
        <div class="empty"><div class="empty-icon">👤</div><div>No managers yet</div></div>
      <?php else: ?>
      <table class="task-table">
        <thead><tr>
          <th>Name</th>
          <th>Avatar</th>
          <th>Employees Under</th>
          <th>Tasks Assigned</th>
          <th style="text-align:right">Actions</th>
        </tr></thead>
        <tbody>
        <?php foreach ($managers as $m):
          $empCount  = count(array_filter($employees, fn($e) => $e['manager_id'] == $m['id']));
          $taskCount = $db->prepare("SELECT COUNT(*) FROM tasks t JOIN users u ON u.id=t.assigned_to WHERE u.manager_id=?");
          $taskCount->execute([$m['id']]);
          $tc = $taskCount->fetchColumn();
        ?>
          <tr>
            <td>
              <div style="display:flex;align-items:center;gap:10px">
                <div class="avatar" style="background:var(--accent);width:34px;height:34px;font-size:11px">
                  <?= htmlspecialchars($m['avatar']) ?>
                </div>
                <div>
                  <div style="font-weight:500;font-size:13px"><?= htmlspecialchars($m['name']) ?></div>
                  <div style="font-size:11px;color:var(--muted)">Manager</div>
                </div>
              </div>
            </td>
            <td><span style="font-family:monospace;font-size:13px;color:var(--muted)"><?= htmlspecialchars($m['avatar']) ?></span></td>
            <td>
              <span class="badge" style="background:#818cf822;color:var(--accent2);border:1px solid #818cf833">
                <?= $empCount ?> employee<?= $empCount != 1 ? 's' : '' ?>
              </span>
            </td>
            <td style="font-size:13px;color:var(--muted)"><?= $tc ?> tasks</td>
            <td style="text-align:right">
              <div style="display:flex;gap:8px;justify-content:flex-end">
                <button class="btn btn-ghost btn-sm"
                  onclick="openEditModal(<?= $m['id'] ?>, '<?= htmlspecialchars(addslashes($m['name'])) ?>', '<?= htmlspecialchars($m['avatar']) ?>', 'manager', 0)">
                  ✏️ Edit
                </button>
                <form method="POST" style="display:inline" onsubmit="return confirm('Delete <?= htmlspecialchars(addslashes($m['name'])) ?>? Their employees will become unassigned.')">
                  <input type="hidden" name="action" value="delete_user">
                  <input type="hidden" name="del_id" value="<?= $m['id'] ?>">
                  <button type="submit" class="btn btn-sm" style="background:var(--red)22;color:var(--red);border:1px solid var(--red)33">
                    🗑️ Delete
                  </button>
                </form>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
      <?php endif; ?>
    </div>

    <!-- Employees Table -->
    <div class="card">
      <div class="card-header">
        <span class="card-title">👤 Employees (<?= count($employees) ?>)</span>
        <button class="btn btn-ghost btn-sm" onclick="openModal('addModal');setRole('employee')">+ Add Employee</button>
      </div>
      <?php if (!$employees): ?>
        <div class="empty"><div class="empty-icon">👤</div><div>No employees yet</div></div>
      <?php else: ?>
      <table class="task-table">
        <thead><tr>
          <th>Name</th>
          <th>Avatar</th>
          <th>Reporting To</th>
          <th>Tasks Assigned</th>
          <th style="text-align:right">Actions</th>
        </tr></thead>
        <tbody>
        <?php foreach ($employees as $e):
          $taskCount2 = $db->prepare("SELECT COUNT(*) FROM tasks WHERE assigned_to=?");
          $taskCount2->execute([$e['id']]);
          $tc2 = $taskCount2->fetchColumn();
        ?>
          <tr>
            <td>
              <div style="display:flex;align-items:center;gap:10px">
                <div class="avatar" style="background:var(--green);width:34px;height:34px;font-size:11px">
                  <?= htmlspecialchars($e['avatar']) ?>
                </div>
                <div>
                  <div style="font-weight:500;font-size:13px"><?= htmlspecialchars($e['name']) ?></div>
                  <div style="font-size:11px;color:var(--muted)">Employee</div>
                </div>
              </div>
            </td>
            <td><span style="font-family:monospace;font-size:13px;color:var(--muted)"><?= htmlspecialchars($e['avatar']) ?></span></td>
            <td>
              <?php if ($e['manager_name']): ?>
                <span class="badge" style="background:#38bdf822;color:var(--accent);border:1px solid #38bdf833">
                  <?= htmlspecialchars($e['manager_name']) ?>
                </span>
              <?php else: ?>
                <span style="font-size:12px;color:var(--muted)">— Unassigned</span>
              <?php endif; ?>
            </td>
            <td style="font-size:13px;color:var(--muted)"><?= $tc2 ?> tasks</td>
            <td style="text-align:right">
              <div style="display:flex;gap:8px;justify-content:flex-end">
                <button class="btn btn-ghost btn-sm"
                  onclick="openEditModal(<?= $e['id'] ?>, '<?= htmlspecialchars(addslashes($e['name'])) ?>', '<?= htmlspecialchars($e['avatar']) ?>', 'employee', <?= $e['manager_id'] ?? 0 ?>)">
                  ✏️ Edit
                </button>
                <form method="POST" style="display:inline" onsubmit="return confirm('Delete <?= htmlspecialchars(addslashes($e['name'])) ?>? All their tasks will also be removed.')">
                  <input type="hidden" name="action" value="delete_user">
                  <input type="hidden" name="del_id" value="<?= $e['id'] ?>">
                  <button type="submit" class="btn btn-sm" style="background:var(--red)22;color:var(--red);border:1px solid var(--red)33">
                    🗑️ Delete
                  </button>
                </form>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
      <?php endif; ?>
    </div>

  </div><!-- /content -->
</div><!-- /main -->
</div><!-- /app -->

<!-- ── Add User Modal ──────────────────────────────────── -->
<div class="modal-overlay" id="addModal" style="display:none">
  <div class="modal" style="width:500px">
    <div class="modal-title">➕ Add New User</div>
    <form method="POST">
      <input type="hidden" name="action" value="add_user">

      <div class="form-group">
        <label class="form-label">Role *</label>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px" id="roleSelector">
          <label style="cursor:pointer">
            <input type="radio" name="role" value="manager" id="roleManager" onchange="toggleManagerField()" style="display:none">
            <div class="role-option" id="opt-manager" onclick="selectRole('manager')"
              style="padding:14px;border-radius:12px;border:2px solid var(--border);text-align:center;transition:all .15s;cursor:pointer">
              <div style="font-size:24px;margin-bottom:6px">🗂️</div>
              <div style="font-size:13px;font-weight:600">Manager</div>
              <div style="font-size:11px;color:var(--muted);margin-top:2px">Can assign tasks</div>
            </div>
          </label>
          <label style="cursor:pointer">
            <input type="radio" name="role" value="employee" id="roleEmployee" onchange="toggleManagerField()" style="display:none">
            <div class="role-option" id="opt-employee" onclick="selectRole('employee')"
              style="padding:14px;border-radius:12px;border:2px solid var(--border);text-align:center;transition:all .15s;cursor:pointer">
              <div style="font-size:24px;margin-bottom:6px">👤</div>
              <div style="font-size:13px;font-weight:600">Employee</div>
              <div style="font-size:11px;color:var(--muted);margin-top:2px">Receives tasks</div>
            </div>
          </label>
        </div>
      </div>

      <div class="form-grid-2">
        <div class="form-group">
          <label class="form-label">Full Name *</label>
          <input type="text" name="name" class="form-input" placeholder="e.g. Amit Singh" required>
        </div>
        <div class="form-group">
          <label class="form-label">Avatar Initials *</label>
          <input type="text" name="avatar" class="form-input" placeholder="e.g. AS" maxlength="3"
            oninput="this.value=this.value.toUpperCase()" required>
          <div style="font-size:11px;color:var(--muted);margin-top:4px">2–3 letters shown on avatar</div>
        </div>
      </div>

      <div class="form-group" id="managerField" style="display:none">
        <label class="form-label">Assign to Manager</label>
        <select name="manager_id" class="form-select">
          <option value="">— No manager assigned —</option>
          <?php foreach ($managers as $m): ?>
            <option value="<?= $m['id'] ?>"><?= htmlspecialchars($m['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="form-footer">
        <button type="button" class="btn btn-ghost" onclick="closeModal('addModal')">Cancel</button>
        <button type="submit" class="btn btn-primary">Add User</button>
      </div>
    </form>
  </div>
</div>

<!-- ── Edit User Modal ─────────────────────────────────── -->
<div class="modal-overlay" id="editModal" style="display:none">
  <div class="modal" style="width:480px">
    <div class="modal-title">✏️ Edit User</div>
    <form method="POST">
      <input type="hidden" name="action" value="edit_user">
      <input type="hidden" name="edit_id" id="edit_id">

      <div class="form-grid-2">
        <div class="form-group">
          <label class="form-label">Full Name *</label>
          <input type="text" name="name" id="edit_name" class="form-input" required>
        </div>
        <div class="form-group">
          <label class="form-label">Avatar Initials *</label>
          <input type="text" name="avatar" id="edit_avatar" class="form-input" maxlength="3"
            oninput="this.value=this.value.toUpperCase()" required>
        </div>
      </div>

      <div class="form-group" id="editManagerField">
        <label class="form-label">Assign to Manager</label>
        <select name="manager_id" id="edit_manager_id" class="form-select">
          <option value="">— No manager assigned —</option>
          <?php foreach ($managers as $m): ?>
            <option value="<?= $m['id'] ?>"><?= htmlspecialchars($m['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="form-footer">
        <button type="button" class="btn btn-ghost" onclick="closeModal('editModal')">Cancel</button>
        <button type="submit" class="btn btn-primary">Save Changes</button>
      </div>
    </form>
  </div>
</div>

<script src="/taskflow/assets/js/app.js"></script>
<script>
function selectRole(role) {
  document.getElementById('roleManager').checked  = (role === 'manager');
  document.getElementById('roleEmployee').checked = (role === 'employee');

  document.getElementById('opt-manager').style.borderColor  = role==='manager'  ? 'var(--accent2)' : 'var(--border)';
  document.getElementById('opt-manager').style.background   = role==='manager'  ? '#818cf811' : '';
  document.getElementById('opt-employee').style.borderColor = role==='employee' ? 'var(--accent)' : 'var(--border)';
  document.getElementById('opt-employee').style.background  = role==='employee' ? '#38bdf811' : '';

  document.getElementById('managerField').style.display = role==='employee' ? 'block' : 'none';
}

function toggleManagerField() {
  const role = document.querySelector('input[name="role"]:checked')?.value;
  document.getElementById('managerField').style.display = role==='employee' ? 'block' : 'none';
}

function setRole(role) {
  setTimeout(() => selectRole(role), 50);
}

function openEditModal(id, name, avatar, role, managerId) {
  document.getElementById('edit_id').value = id;
  document.getElementById('edit_name').value = name;
  document.getElementById('edit_avatar').value = avatar;

  const mgrField = document.getElementById('editManagerField');
  const mgrSelect = document.getElementById('edit_manager_id');

  if (role === 'employee') {
    mgrField.style.display = 'block';
    mgrSelect.value = managerId || '';
  } else {
    mgrField.style.display = 'none';
  }
  openModal('editModal');
}
</script>
<?php renderNotepad(); ?>
</body></html>
