<?php
// manager.php — included from dashboard.php, $user already set
require_once __DIR__ . '/../includes/layout.php';

$db  = getDB();
$tab = $_GET['tab'] ?? 'overview';

// Handle task deletion
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_task'])) {
    $task_id = (int)($_POST['task_id'] ?? 0);
    if ($task_id) {
        // Only allow manager to delete tasks they assigned
        $stmt = $db->prepare("DELETE FROM tasks WHERE id=? AND assigned_by=?");
        $stmt->execute([$task_id, $user['id']]);
        if ($stmt->rowCount()) {
            $success = 'Task deleted successfully.';
        } else {
            $error = 'Could not delete task. You can only delete tasks you assigned.';
        }
    }
}

// Handle task edit form POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_task'])) {
    $task_id     = (int)($_POST['task_id'] ?? 0);
    $title       = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $assigned_to = (int)($_POST['assigned_to'] ?? 0);
    $priority    = $_POST['priority'] ?? 'medium';
    $due_date    = $_POST['due_date'] ?? '';
    $brand       = trim($_POST['brand'] ?? '');
    $redirectTab = $_POST['redirect_tab'] ?? 'tasks';

    $validBrands = ['Acwo', 'Mobilla', 'Cellcom'];
    $validPriorities = ['low', 'medium', 'high'];
    if (!in_array($priority, $validPriorities)) $priority = 'medium';

    // Validate
    if (!$task_id)         { $error = 'Invalid task ID.'; }
    elseif (!$title)       { $error = 'Task title is required.'; }
    elseif (!$assigned_to) { $error = 'Please select an employee.'; }
    elseif (!$due_date)    { $error = 'Due date is required.'; }
    elseif (!$brand || !in_array($brand, $validBrands)) { $error = 'Please select a valid brand.'; }
    else {
        // Fetch existing task (no assigned_by restriction so manager can always edit their tasks)
        $check = $db->prepare("SELECT id, attachment FROM tasks WHERE id=?");
        $check->execute([$task_id]);
        $existingTask = $check->fetch();

        if (!$existingTask) {
            $error = 'Task not found.';
        } else {
            $attachment = $existingTask['attachment'];

            // Handle optional multiple file uploads (edit)
            if (!empty($_FILES['attachments']['name'][0]) && $_FILES['attachments']['error'][0] !== UPLOAD_ERR_NO_FILE) {
                $allowedExt = ['pdf','doc','docx','xls','xlsx','ppt','pptx','jpg','jpeg','png','gif','zip','txt','csv'];
                $maxSize    = 25 * 1024 * 1024;
                $uploadDir  = __DIR__ . '/../uploads/';
                if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
                $savedFiles = [];
                $fileCount  = min(count($_FILES['attachments']['name']), 10);
                for ($i = 0; $i < $fileCount; $i++) {
                    if ($_FILES['attachments']['error'][$i] === UPLOAD_ERR_NO_FILE) continue;
                    if ($_FILES['attachments']['error'][$i] !== UPLOAD_ERR_OK) { $error = 'Upload error on file ' . ($i+1); break; }
                    $origName = basename($_FILES['attachments']['name'][$i]);
                    $ext      = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
                    if (!in_array($ext, $allowedExt)) { $error = 'Invalid type: ' . $origName; break; }
                    if ($_FILES['attachments']['size'][$i] > $maxSize) { $error = 'Too large (max 25MB): ' . $origName; break; }
                    $safeName = time() . '_' . $i . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '_', $origName);
                    if (move_uploaded_file($_FILES['attachments']['tmp_name'][$i], $uploadDir . $safeName)) {
                        $savedFiles[] = $safeName;
                    } else { $error = 'Could not save: ' . $origName; break; }
                }
                if (!isset($error) && $savedFiles) {
                    $attachment = count($savedFiles) === 1 ? $savedFiles[0] : json_encode($savedFiles);
                }
            }

            if (!isset($error)) {
                $stmt = $db->prepare(
                    "UPDATE tasks SET title=?, description=?, assigned_to=?, priority=?, due_date=?, brand=?, attachment=? WHERE id=?"
                );
                $stmt->execute([$title, $description, $assigned_to, $priority, $due_date, $brand, $attachment, $task_id]);
                // Absolute redirect so it works when included from dashboard.php
                header("Location: /taskflow/dashboard.php?tab={$redirectTab}&updated=1");
                exit;
            }
        }
    }
}

// Handle task assignment form POST
// ── Auto-migrate: add attachment column if it doesn't exist ──────────────────
try {
    $db->query("SELECT attachment FROM tasks LIMIT 1");
} catch (Exception $e) {
    $db->exec("ALTER TABLE tasks ADD COLUMN attachment VARCHAR(255) NULL AFTER completed_at");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['assign_task'])) {
    $title       = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $assigned_to = (int)($_POST['assigned_to'] ?? 0);
    $priority    = $_POST['priority'] ?? 'medium';
    $due_date    = $_POST['due_date'] ?? '';
    $brand       = $_POST['brand'] ?? '';

    $validBrands = ['Acwo', 'Mobilla', 'Cellcom'];
    if (!in_array($brand, $validBrands)) $brand = '';

    // Handle multiple file uploads (up to 10)
    $attachment = null;
    if (!empty($_FILES['attachments']['name'][0])) {
        $allowedExt = ['pdf','doc','docx','xls','xlsx','ppt','pptx','jpg','jpeg','png','gif','zip','txt','csv'];
        $maxSize    = 25 * 1024 * 1024; // 25 MB each
        $uploadDir  = __DIR__ . '/../uploads/';
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

        $savedFiles = [];
        $fileCount  = min(count($_FILES['attachments']['name']), 10); // max 10

        for ($i = 0; $i < $fileCount; $i++) {
            if ($_FILES['attachments']['error'][$i] === UPLOAD_ERR_NO_FILE) continue;
            if ($_FILES['attachments']['error'][$i] !== UPLOAD_ERR_OK) {
                $error = 'File upload failed for: ' . basename($_FILES['attachments']['name'][$i]);
                break;
            }
            $origName = basename($_FILES['attachments']['name'][$i]);
            $ext      = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
            if (!in_array($ext, $allowedExt)) {
                $error = 'Invalid file type: ' . $origName;
                break;
            }
            if ($_FILES['attachments']['size'][$i] > $maxSize) {
                $error = 'File too large (max 25 MB): ' . $origName;
                break;
            }
            $safeName = time() . '_' . $i . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '_', $origName);
            if (move_uploaded_file($_FILES['attachments']['tmp_name'][$i], $uploadDir . $safeName)) {
                $savedFiles[] = $safeName;
            } else {
                $error = 'Could not save file: ' . $origName;
                break;
            }
        }
        if (!isset($error) && $savedFiles) {
            $attachment = count($savedFiles) === 1 ? $savedFiles[0] : json_encode($savedFiles);
        }
    }

    if (!isset($error) && $title && $assigned_to && $due_date && $brand) {
        $stmt = $db->prepare("INSERT INTO tasks (title,description,assigned_to,assigned_by,status,priority,due_date,brand,attachment)
                              VALUES (?,?,?,?,'pending',?,?,?,?)");
        $stmt->execute([$title, $description, $assigned_to, $user['id'], $priority, $due_date, $brand, $attachment]);
        $success = 'Task assigned successfully!';
    } elseif (!isset($error)) {
        $error = 'Please fill all required fields including Brand.';
    }
}

// ── Fetch ALL data (full visibility like Director) ────────────────────────────
$allTasks = $db->query("SELECT t.*, u.name as assignee_name, u.avatar as assignee_avatar,
                                m.name as assigner_name
                         FROM tasks t
                         JOIN users u ON u.id = t.assigned_to
                         JOIN users m ON m.id = t.assigned_by
                         ORDER BY t.created_at DESC")->fetchAll();

$allManagers  = $db->query("SELECT * FROM users WHERE role='manager' ORDER BY name")->fetchAll();
$allEmployees = $db->query("SELECT * FROM users WHERE role='employee' ORDER BY name")->fetchAll();

// My own team (for task assignment dropdown)
$myEmployeesStmt = $db->prepare("SELECT * FROM users WHERE role='employee' AND manager_id=? ORDER BY name");
$myEmployeesStmt->execute([$user['id']]);
$myEmployees = $myEmployeesStmt->fetchAll();
$myEmpIds    = array_column($myEmployees, 'id');

// My team's tasks specifically (for assign tab)
$myTasks = [];
if ($myEmpIds) {
    $in   = implode(',', array_fill(0, count($myEmpIds), '?'));
    $stmt = $db->prepare("SELECT t.*, u.name as assignee_name, u.avatar as assignee_avatar
                          FROM tasks t JOIN users u ON u.id=t.assigned_to
                          WHERE t.assigned_to IN ($in)
                          ORDER BY t.created_at DESC");
    $stmt->execute($myEmpIds);
    $myTasks = $stmt->fetchAll();
}

// Overall stats
$total   = count($allTasks);
$done    = count(array_filter($allTasks, fn($t) => $t['status'] === 'done'));
$inprog  = count(array_filter($allTasks, fn($t) => $t['status'] === 'in-progress'));
$pending = count(array_filter($allTasks, fn($t) => $t['status'] === 'pending'));
$pct     = $total ? round($done / $total * 100) : 0;

function badge($label, $color) {
    return "<span class='badge' style='background:{$color}22;color:{$color};border:1px solid {$color}44'>{$label}</span>";
}
function renderAttachments($attachment) {
    if (empty($attachment)) return '<span style="color:var(--muted)">—</span>';
    // Check if JSON array (multiple files)
    $decoded = json_decode($attachment, true);
    $files = is_array($decoded) ? $decoded : [$attachment];
    $html = '';
    foreach ($files as $file) {
        $clean = preg_replace('/^\d+_\d*_?/', '', $file);
        $html .= '<a href="/taskflow/uploads/' . urlencode($file) . '" target="_blank"
            style="display:block;color:var(--accent);text-decoration:none;font-size:12px;margin-bottom:2px">📎 ' . htmlspecialchars($clean) . '</a>';
    }
    return $html;
}
$priorityColor = ['high'=>'var(--red)','medium'=>'var(--yellow)','low'=>'var(--green)'];
$statusColor   = ['pending'=>'var(--purple)','in-progress'=>'var(--yellow)','done'=>'var(--green)'];
$statusLabel   = ['pending'=>'Pending','in-progress'=>'In Progress','done'=>'Done'];

renderHead('Manager Panel');
?>
<div class="app">
<?php renderSidebar($user); ?>
<div class="main">

  <!-- Topbar -->
  <div class="topbar">
    <div>
      <div class="page-title">Manager Panel 🗂️</div>
      <div class="page-sub">Full visibility across all teams and tasks</div>
    </div>
    <div style="display:flex;gap:10px;align-items:center">
      <div class="tabs">
        <?php foreach (['overview'=>'Overview','tasks'=>'All Tasks','team'=>'Team View','assign'=>'Assign Task'] as $key=>$label): ?>
          <a href="?tab=<?= $key ?>" class="tab <?= $tab===$key?'active':'' ?>"><?= $label ?></a>
        <?php endforeach; ?>
      </div>
    </div>
  </div>

  <div class="content">

    <?php if (isset($_GET['updated'])): $success = 'Task updated successfully!'; endif; ?>
    <?php if (isset($success)): ?>
      <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
    <?php elseif (isset($error)): ?>
      <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <?php if ($tab === 'overview'): ?>

      <!-- Stats -->
      <div class="stats-row stats-4 mb-24">
        <div class="stat-card" style="border-top:3px solid var(--accent)">
          <div class="stat-val" style="color:var(--accent)"><?= $total ?></div>
          <div class="stat-label">Total Tasks</div>
          <div class="stat-tag" style="background:var(--green-lt);color:var(--green)"><?= $pct ?>% complete</div>
        </div>
        <div class="stat-card" style="border-top:3px solid var(--green)">
          <div class="stat-val" style="color:var(--green)"><?= $done ?></div>
          <div class="stat-label">Completed</div>
        </div>
        <div class="stat-card" style="border-top:3px solid var(--yellow)">
          <div class="stat-val" style="color:var(--yellow)"><?= $inprog ?></div>
          <div class="stat-label">In Progress</div>
        </div>
        <div class="stat-card" style="border-top:3px solid var(--purple)">
          <div class="stat-val" style="color:var(--purple)"><?= $pending ?></div>
          <div class="stat-label">Pending</div>
        </div>
      </div>

      <!-- Manager + Employee performance -->
      <div class="grid-2 mb-16">
        <div class="card">
          <div class="card-header"><span class="card-title">Manager Performance</span></div>
          <div style="padding:16px 20px">
            <?php foreach ($allManagers as $m):
              $empIds2 = [];
              foreach ($allEmployees as $e) { if ($e['manager_id'] == $m['id']) $empIds2[] = $e['id']; }
              $mt = array_filter($allTasks, fn($t) => in_array($t['assigned_to'], $empIds2));
              $md = count(array_filter($mt, fn($t) => $t['status']==='done'));
              $mc = count($mt);
              $mp = $mc ? round($md/$mc*100) : 0;
            ?>
            <div style="display:flex;align-items:center;gap:12px;margin-bottom:16px">
              <div class="avatar avatar-sm"><?= htmlspecialchars($m['avatar']) ?></div>
              <div style="flex:1">
                <div style="font-size:13px;font-weight:500;margin-bottom:4px"><?= htmlspecialchars($m['name']) ?></div>
                <div class="progress-bar">
                  <div class="progress-fill" style="background:var(--green);width:<?= $mp ?>%"></div>
                </div>
              </div>
              <div style="font-size:12px;color:var(--muted)"><?= $md ?>/<?= $mc ?></div>
            </div>
            <?php endforeach; ?>
          </div>
        </div>

        <div class="card">
          <div class="card-header"><span class="card-title">Employee Completion</span></div>
          <div style="padding:16px 20px">
            <?php foreach ($allEmployees as $e):
              $et = array_filter($allTasks, fn($t) => $t['assigned_to'] == $e['id']);
              $ed = count(array_filter($et, fn($t) => $t['status']==='done'));
              $ec = count($et);
              $ep = $ec ? round($ed/$ec*100) : 0;
            ?>
            <div style="display:flex;align-items:center;gap:12px;margin-bottom:16px">
              <div class="avatar avatar-sm"><?= htmlspecialchars($e['avatar']) ?></div>
              <div style="flex:1">
                <div style="font-size:13px;font-weight:500;margin-bottom:4px"><?= htmlspecialchars($e['name']) ?></div>
                <div class="progress-bar">
                  <div class="progress-fill" style="background:var(--accent);width:<?= $ep ?>%"></div>
                </div>
              </div>
              <div style="font-size:12px;color:var(--muted)"><?= $ed ?>/<?= $ec ?></div>
            </div>
            <?php endforeach; ?>
          </div>
        </div>
      </div>

      <!-- Chart -->
      <div class="card">
        <div class="card-header"><span class="card-title">Task Status Overview</span></div>
        <div style="padding:24px">
          <?php
          $chartData = [
            ['label'=>'Done',        'val'=>$done,    'color'=>'var(--green)'],
            ['label'=>'In Progress', 'val'=>$inprog,  'color'=>'var(--yellow)'],
            ['label'=>'Pending',     'val'=>$pending, 'color'=>'var(--purple)'],
          ];
          $maxVal = max(array_column($chartData,'val') ?: [1]);
          ?>
          <div class="chart-wrap">
            <?php foreach ($chartData as $bar):
              $h = $maxVal > 0 ? round($bar['val']/$maxVal*100) : 0;
            ?>
            <div class="chart-col">
              <div class="chart-val"><?= $bar['val'] ?: '' ?></div>
              <div class="chart-bar" data-height="<?= $h ?>" style="background:<?= $bar['color'] ?>;height:0%"></div>
              <div class="chart-label"><?= $bar['label'] ?></div>
            </div>
            <?php endforeach; ?>
          </div>
        </div>
      </div>

    <?php elseif ($tab === 'tasks'): ?>

      <div class="card">
        <div class="card-header">
          <span class="card-title">All Tasks (<?= $total ?>)</span>
          <div style="display:flex;gap:6px">
            <?php foreach (['all'=>'All'] + $statusLabel as $f=>$fl): ?>
              <button class="btn btn-sm filter-btn <?= $f==='all'?'btn-primary':'btn-ghost' ?>"
                data-filter="<?= $f ?>" onclick="filterTasks('<?= $f ?>')"><?= $fl ?></button>
            <?php endforeach; ?>
          </div>
        </div>
        <table class="task-table">
          <thead><tr>
            <th>Task</th><th>Assignee</th><th>Manager</th><th>Priority</th><th>Due Date</th><th>Status</th><th>Attachment</th><th>Action</th>
          </tr></thead>
          <tbody>
          <?php foreach ($allTasks as $t): ?>
            <tr data-status="<?= $t['status'] ?>">
              <td><div class="task-title-cell"><?= htmlspecialchars($t['title']) ?></div>
                  <div class="task-desc-cell"><?= htmlspecialchars($t['description']) ?></div></td>
              <td><?= htmlspecialchars($t['assignee_name']) ?></td>
              <td><?= htmlspecialchars($t['assigner_name']) ?></td>
              <td><?= badge(ucfirst($t['priority']), $priorityColor[$t['priority']]) ?></td>
              <td style="font-size:12px;color:var(--muted)"><?= date('d M Y', strtotime($t['due_date'])) ?></td>
              <td><?= badge($statusLabel[$t['status']], $statusColor[$t['status']]) ?></td>
              <td style="font-size:12px">
                <?= renderAttachments($t['attachment']) ?>
              </td>
              <td>
                <?php if ($t['assigned_by'] == $user['id']): ?>
                  <div style="display:flex;gap:6px;flex-wrap:wrap">
                    <button type="button" class="btn btn-sm edit-btn"
                      style="background:var(--accent-lt,#eff6ff);color:var(--accent,#3b82f6);border:1px solid var(--accent,#3b82f6)33;padding:4px 10px;cursor:pointer"
                      title="Edit task"
                      data-id="<?= $t['id'] ?>"
                      data-title="<?= htmlspecialchars($t['title'], ENT_QUOTES) ?>"
                      data-description="<?= htmlspecialchars($t['description'] ?? '', ENT_QUOTES) ?>"
                      data-assigned="<?= $t['assigned_to'] ?>"
                      data-priority="<?= $t['priority'] ?>"
                      data-due="<?= $t['due_date'] ?>"
                      data-brand="<?= htmlspecialchars($t['brand'] ?? '', ENT_QUOTES) ?>"
                      data-attachment="<?= htmlspecialchars($t['attachment'] ?? '', ENT_QUOTES) ?>"
                      data-tab="tasks"
                      >✏️ Edit</button>
                    <form method="POST" style="display:inline" onsubmit="return confirm('Delete task \'<?= htmlspecialchars(addslashes($t['title'])) ?>\'? This cannot be undone.')">
                      <input type="hidden" name="delete_task" value="1">
                      <input type="hidden" name="task_id" value="<?= $t['id'] ?>">
                      <button type="submit" class="btn btn-sm" style="background:var(--red-lt,#fee2e2);color:var(--red,#ef4444);border:1px solid var(--red,#ef4444)33;padding:4px 10px;cursor:pointer" title="Delete task">🗑 Delete</button>
                    </form>
                  </div>
                <?php else: ?>
                  <span style="font-size:11px;color:var(--muted)">—</span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>

    <?php elseif ($tab === 'team'): ?>

      <div class="grid-2">
        <?php foreach ($allManagers as $m):
          $empIds3 = [];
          foreach ($allEmployees as $e) { if ($e['manager_id'] == $m['id']) $empIds3[] = $e['id']; }
          $mt2 = array_filter($allTasks, fn($t) => in_array($t['assigned_to'], $empIds3));
        ?>
        <div class="card">
          <div class="card-header">
            <div style="display:flex;align-items:center;gap:10px">
              <div class="avatar"><?= htmlspecialchars($m['avatar']) ?></div>
              <span class="card-title"><?= htmlspecialchars($m['name']) ?></span>
            </div>
            <span style="font-size:12px;color:var(--muted)"><?= count($mt2) ?> tasks</span>
          </div>
          <div style="padding:12px 20px">
            <?php foreach ($allEmployees as $e):
              if ($e['manager_id'] != $m['id']) continue;
              $et2 = array_filter($allTasks, fn($t) => $t['assigned_to'] == $e['id']);
              $ed2 = count(array_filter($et2, fn($t) => $t['status']==='done'));
            ?>
            <div style="display:flex;align-items:center;gap:10px;padding:10px 0;border-bottom:1px solid var(--border)">
              <div class="avatar avatar-sm"><?= htmlspecialchars($e['avatar']) ?></div>
              <div style="flex:1;font-size:13px"><?= htmlspecialchars($e['name']) ?></div>
              <?= badge($ed2.'/'.count($et2).' done', 'var(--accent)') ?>
            </div>
            <?php endforeach; ?>
          </div>
        </div>
        <?php endforeach; ?>
      </div>

    <?php elseif ($tab === 'assign'): ?>

      <div class="card" style="max-width:640px">
        <div class="card-header"><span class="card-title">📋 Assign New Task</span></div>
        <div style="padding:24px">
          <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="assign_task" value="1">
            <div class="form-group">
              <label class="form-label">Task Title *</label>
              <input type="text" name="title" class="form-input" placeholder="e.g. Prepare monthly report" required>
            </div>
            <div class="form-group">
              <label class="form-label">Description</label>
              <textarea name="description" class="form-textarea" placeholder="Task details..."></textarea>
            </div>
            <div class="form-group">
              <label class="form-label">Assign To *</label>
              <select name="assigned_to" class="form-select" required>
                <option value="">Select employee</option>
                <?php foreach ($myEmployees as $e): ?>
                  <option value="<?= $e['id'] ?>"><?= htmlspecialchars($e['name']) ?></option>
                <?php endforeach; ?>
              </select>
              <?php if (!$myEmployees): ?>
                <div style="font-size:12px;color:var(--muted);margin-top:6px">⚠️ You have no employees assigned to you yet. Add them via <a href="/taskflow/users.php" style="color:var(--accent)">User Management</a>.</div>
              <?php endif; ?>
            </div>
            <div class="form-group">
              <label class="form-label">Brand *</label>
              <select name="brand" class="form-select" required>
                <option value="">Select brand</option>
                <option value="Acwo">Acwo</option>
                <option value="Mobilla">Mobilla</option>
                <option value="Cellcom">Cellcom</option>
              </select>
            </div>
            <div class="form-grid-2">
              <div class="form-group">
                <label class="form-label">Priority</label>
                <select name="priority" class="form-select">
                  <option value="low">Low</option>
                  <option value="medium" selected>Medium</option>
                  <option value="high">High</option>
                </select>
              </div>
              <div class="form-group">
                <label class="form-label">Due Date *</label>
                <input type="date" name="due_date" class="form-input"
                       min="<?= date('Y-m-d') ?>" required>
              </div>
            </div>
            <div class="form-group">
              <label class="form-label">Attach Files <span style="font-weight:400;color:var(--muted)">(optional, up to 10 files, 25 MB each)</span></label>
              <label id="fileLabel" for="attachInput"
                style="display:flex;align-items:center;gap:10px;padding:10px 14px;border:2px dashed var(--border);border-radius:8px;cursor:pointer;transition:border-color .2s;background:var(--bg-soft,#f8fafc)">
                <span style="font-size:20px">📎</span>
                <div>
                  <div style="font-size:13px;font-weight:500;color:var(--text)">Click to attach files (up to 10)</div>
                  <div style="font-size:11px;color:var(--muted)">PDF, Word, Excel, PPT, Image, ZIP, CSV, TXT</div>
                </div>
              </label>
              <input type="file" id="attachInput" name="attachments[]" style="display:none" multiple
                accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.jpg,.jpeg,.png,.gif,.zip,.txt,.csv"
                onchange="
                  var files = this.files;
                  var list = document.getElementById('fileListDisplay');
                  list.innerHTML = '';
                  if (files.length > 10) {
                    alert('Maximum 10 files allowed. Only first 10 will be uploaded.');
                  }
                  var count = Math.min(files.length, 10);
                  for (var i = 0; i < count; i++) {
                    var li = document.createElement('div');
                    li.style = 'font-size:12px;padding:3px 0;color:var(--accent)';
                    li.textContent = '📄 ' + files[i].name + ' (' + (files[i].size/1024).toFixed(0) + ' KB)';
                    list.appendChild(li);
                  }
                  document.getElementById('fileLabel').style.borderColor = files.length ? 'var(--accent)' : 'var(--border)';
                ">
              <div id="fileListDisplay" style="margin-top:6px"></div>
            </div>
            <div class="form-footer" style="justify-content:flex-end">
              <button type="submit" class="btn btn-primary">Assign Task →</button>
            </div>
          </form>
        </div>
      </div>

      <?php if ($myTasks): ?>
      <div class="card" style="margin-top:24px">
        <div class="card-header">
          <span class="card-title">📌 My Assigned Tasks (<?= count($myTasks) ?>)</span>
        </div>
        <table class="task-table">
          <thead><tr>
            <th>Task</th><th>Assignee</th><th>Priority</th><th>Due Date</th><th>Status</th><th>Attachment</th><th>Action</th>
          </tr></thead>
          <tbody>
          <?php foreach ($myTasks as $t): ?>
            <tr>
              <td>
                <div class="task-title-cell"><?= htmlspecialchars($t['title']) ?></div>
                <div class="task-desc-cell"><?= htmlspecialchars($t['description']) ?></div>
              </td>
              <td><?= htmlspecialchars($t['assignee_name']) ?></td>
              <td><?= badge(ucfirst($t['priority']), $priorityColor[$t['priority']]) ?></td>
              <td style="font-size:12px;color:var(--muted)"><?= date('d M Y', strtotime($t['due_date'])) ?></td>
              <td><?= badge($statusLabel[$t['status']], $statusColor[$t['status']]) ?></td>
              <td style="font-size:12px">
                <?= renderAttachments($t['attachment']) ?>
              </td>
              <td>
                <div style="display:flex;gap:6px;flex-wrap:wrap">
                  <button type="button" class="btn btn-sm edit-btn"
                    style="background:var(--accent-lt,#eff6ff);color:var(--accent,#3b82f6);border:1px solid var(--accent,#3b82f6)33;padding:4px 10px;cursor:pointer"
                    title="Edit task"
                    data-id="<?= $t['id'] ?>"
                    data-title="<?= htmlspecialchars($t['title'], ENT_QUOTES) ?>"
                    data-description="<?= htmlspecialchars($t['description'] ?? '', ENT_QUOTES) ?>"
                    data-assigned="<?= $t['assigned_to'] ?>"
                    data-priority="<?= $t['priority'] ?>"
                    data-due="<?= $t['due_date'] ?>"
                    data-brand="<?= htmlspecialchars($t['brand'] ?? '', ENT_QUOTES) ?>"
                    data-attachment="<?= htmlspecialchars($t['attachment'] ?? '', ENT_QUOTES) ?>"
                    data-tab="assign"
                    >✏️ Edit</button>
                  <form method="POST" style="display:inline" onsubmit="return confirm('Delete task \'<?= htmlspecialchars(addslashes($t['title'])) ?>\'? This cannot be undone.')">
                    <input type="hidden" name="delete_task" value="1">
                    <input type="hidden" name="task_id" value="<?= $t['id'] ?>">
                    <button type="submit" class="btn btn-sm" style="background:var(--red-lt,#fee2e2);color:var(--red,#ef4444);border:1px solid var(--red,#ef4444)33;padding:4px 10px;cursor:pointer" title="Delete task">🗑 Delete</button>
                  </form>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <?php endif; ?>

    <?php endif; ?>
  </div><!-- /content -->
</div><!-- /main -->
</div><!-- /app -->


<!-- ── Edit Task Modal ─────────────────────────── -->
<div id="etm" style="display:none;position:fixed;inset:0;z-index:10000;background:rgba(0,0,0,.55);padding:20px;box-sizing:border-box;overflow-y:auto;">
  <div style="background:#fff;border-radius:14px;padding:28px;width:100%;max-width:560px;margin:40px auto;box-shadow:0 20px 60px rgba(0,0,0,.3);">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px">
      <div style="font-size:16px;font-weight:600">✏️ Edit Task</div>
      <button type="button" onclick="document.getElementById('etm').style.display='none';document.body.style.overflow='';" style="background:none;border:none;font-size:22px;cursor:pointer;line-height:1;color:#888">✕</button>
    </div>
    <form method="POST" action="/taskflow/dashboard.php" enctype="multipart/form-data">
      <input type="hidden" name="edit_task" value="1">
      <input type="hidden" name="task_id" id="etm_task_id">
      <input type="hidden" name="redirect_tab" id="etm_redirect_tab">

      <div style="margin-bottom:14px">
        <label style="display:block;font-size:13px;font-weight:500;margin-bottom:5px">Task Title *</label>
        <input type="text" name="title" id="etm_title" required
          style="width:100%;padding:9px 12px;border:1px solid #ddd;border-radius:8px;font-size:14px;box-sizing:border-box">
      </div>

      <div style="margin-bottom:14px">
        <label style="display:block;font-size:13px;font-weight:500;margin-bottom:5px">Description</label>
        <textarea name="description" id="etm_description" rows="3"
          style="width:100%;padding:9px 12px;border:1px solid #ddd;border-radius:8px;font-size:14px;box-sizing:border-box;resize:vertical"></textarea>
      </div>

      <div style="margin-bottom:14px">
        <label style="display:block;font-size:13px;font-weight:500;margin-bottom:5px">Assign To *</label>
        <select name="assigned_to" id="etm_assigned_to" required
          style="width:100%;padding:9px 12px;border:1px solid #ddd;border-radius:8px;font-size:14px;box-sizing:border-box">
          <option value="">Select employee</option>
          <?php foreach ($allEmployees as $e): ?>
            <option value="<?= $e['id'] ?>"><?= htmlspecialchars($e['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div style="margin-bottom:14px">
        <label style="display:block;font-size:13px;font-weight:500;margin-bottom:5px">Brand *</label>
        <select name="brand" id="etm_brand" required
          style="width:100%;padding:9px 12px;border:1px solid #ddd;border-radius:8px;font-size:14px;box-sizing:border-box">
          <option value="">Select brand</option>
          <option value="Acwo">Acwo</option>
          <option value="Mobilla">Mobilla</option>
          <option value="Cellcom">Cellcom</option>
        </select>
      </div>

      <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;margin-bottom:14px">
        <div>
          <label style="display:block;font-size:13px;font-weight:500;margin-bottom:5px">Priority</label>
          <select name="priority" id="etm_priority"
            style="width:100%;padding:9px 12px;border:1px solid #ddd;border-radius:8px;font-size:14px;box-sizing:border-box">
            <option value="low">Low</option>
            <option value="medium">Medium</option>
            <option value="high">High</option>
          </select>
        </div>
        <div>
          <label style="display:block;font-size:13px;font-weight:500;margin-bottom:5px">Due Date *</label>
          <input type="date" name="due_date" id="etm_due_date" required
            style="width:100%;padding:9px 12px;border:1px solid #ddd;border-radius:8px;font-size:14px;box-sizing:border-box">
        </div>
      </div>

      <div id="etm_att_info" style="display:none;font-size:12px;color:#555;margin-bottom:8px;padding:7px 10px;background:#f8f9fa;border-radius:6px;border:1px solid #e2e8f0"></div>

      <div style="margin-bottom:20px">
        <label style="display:block;font-size:13px;font-weight:500;margin-bottom:5px">Replace Attachments <span style="font-weight:400;color:#888">(optional, up to 10 files)</span></label>
        <input type="file" name="attachments[]" multiple
          accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.jpg,.jpeg,.png,.gif,.zip,.txt,.csv"
          style="width:100%;padding:7px;border:1px solid #ddd;border-radius:8px;font-size:13px;box-sizing:border-box"
          onchange="var d=document.getElementById('etm_edit_files');d.innerHTML='';for(var i=0;i<Math.min(this.files.length,10);i++){var s=document.createElement('div');s.style='font-size:11px;color:#3b82f6;padding:2px 0';s.textContent='📄 '+this.files[i].name;d.appendChild(s);}">
        <div id="etm_edit_files" style="margin-top:5px"></div>
      </div>

      <div style="display:flex;justify-content:flex-end;gap:10px;padding-top:14px;border-top:1px solid #f0f0f0">
        <button type="button" onclick="document.getElementById('etm').style.display='none';document.body.style.overflow='';"
          style="padding:9px 20px;border:1px solid #ddd;background:#fff;border-radius:8px;cursor:pointer;font-size:14px">Cancel</button>
        <button type="submit"
          style="padding:9px 22px;background:#ff8b21;color:#fff;border:none;border-radius:8px;cursor:pointer;font-size:14px;font-weight:600">Save Changes →</button>
      </div>
    </form>
  </div>
</div>

<script>
document.addEventListener('click', function(e) {
  var btn = e.target.closest('.edit-btn');
  if (btn) {
    var d = btn.dataset;
    document.getElementById('etm_task_id').value     = d.id;
    document.getElementById('etm_title').value       = d.title;
    document.getElementById('etm_description').value = d.description || '';
    document.getElementById('etm_priority').value    = d.priority || 'medium';
    document.getElementById('etm_due_date').value    = d.due;
    document.getElementById('etm_brand').value       = d.brand || '';
    document.getElementById('etm_assigned_to').value = d.assigned;
    document.getElementById('etm_redirect_tab').value= d.tab || 'tasks';

    var ai = document.getElementById('etm_att_info');
    if (d.attachment) {
      var files = [];
      try { files = JSON.parse(d.attachment); if (!Array.isArray(files)) files = [d.attachment]; }
      catch(e) { files = [d.attachment]; }
      ai.style.display = 'block';
      ai.innerHTML = '\uD83D\uDCCE Current files: ' + files.map(function(f){ return f.replace(/^\d+_\d*_?/, ''); }).join(', ');
    } else {
      ai.style.display = 'none';
    }

    document.getElementById('etm').style.display = 'block';
    document.body.style.overflow = 'hidden';
  }
});

document.getElementById('etm').addEventListener('click', function(e) {
  if (e.target === this) {
    this.style.display = 'none';
    document.body.style.overflow = '';
  }
});
</script>

<script src="/taskflow/assets/js/app.js"></script>
<?php renderNotepad(); ?>
</body></html>
