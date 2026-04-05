<?php
// employee.php — included from dashboard.php, $user already set
require_once __DIR__ . '/../includes/layout.php';

$db  = getDB();
$tab = $_GET['tab'] ?? 'tasks';

// Fetch my tasks
$stmt = $db->prepare("SELECT t.*, u.name as assigner_name
                      FROM tasks t JOIN users u ON u.id=t.assigned_by
                      WHERE t.assigned_to=?
                      ORDER BY t.created_at DESC");
$stmt->execute([$user['id']]);
$tasks = $stmt->fetchAll();

// Manager name
$manager = null;
if ($user['manager_id']) {
    $ms = $db->prepare("SELECT name FROM users WHERE id=?");
    $ms->execute([$user['manager_id']]);
    $manager = $ms->fetch();
}

$total   = count($tasks);
$done    = count(array_filter($tasks, fn($t) => $t['status'] === 'done'));
$inprog  = count(array_filter($tasks, fn($t) => $t['status'] === 'in-progress'));
$pending = count(array_filter($tasks, fn($t) => $t['status'] === 'pending'));

// ── Time-based stats ──────────────────────────────────────
$today     = date('Y-m-d');
$thisMonth = (int)date('m');
$thisYear  = (int)date('Y');

$doneToday = array_filter($tasks, fn($t) =>
    $t['status']==='done' && $t['completed_at'] && date('Y-m-d', strtotime($t['completed_at'])) === $today);
$doneMonth = array_filter($tasks, fn($t) =>
    $t['status']==='done' && $t['completed_at'] &&
    (int)date('m', strtotime($t['completed_at'])) === $thisMonth &&
    (int)date('Y', strtotime($t['completed_at'])) === $thisYear);
$doneYear  = array_filter($tasks, fn($t) =>
    $t['status']==='done' && $t['completed_at'] &&
    (int)date('Y', strtotime($t['completed_at'])) === $thisYear);

// ── 6-month chart ─────────────────────────────────────────
$monthChart = [];
for ($i = 5; $i >= 0; $i--) {
    $m = (int)date('m', strtotime("-$i months"));
    $y = (int)date('Y', strtotime("-$i months"));
    $cnt = count(array_filter($tasks, function($t) use ($m,$y) {
        if ($t['status']!=='done' || !$t['completed_at']) return false;
        return (int)date('m',strtotime($t['completed_at']))===$m &&
               (int)date('Y',strtotime($t['completed_at']))===$y;
    }));
    $monthChart[] = ['label'=>date('M', strtotime("-$i months")), 'val'=>$cnt];
}
$chartMax = max(array_column($monthChart,'val'), 1);

function badge($label, $color) {
    return "<span class='badge' style='background:{$color}22;color:{$color};border:1px solid {$color}44'>{$label}</span>";
}
$priorityColor = ['high'=>'var(--red)','medium'=>'var(--yellow)','low'=>'var(--green)'];
$statusColor   = ['pending'=>'var(--purple)','in-progress'=>'var(--yellow)','done'=>'var(--green)'];
$statusLabel   = ['pending'=>'Pending','in-progress'=>'In Progress','done'=>'Done'];

renderHead('My Workspace');
?>
<div class="app">
<?php renderSidebar($user); ?>
<div class="main">

  <!-- Topbar -->
  <div class="topbar">
    <div>
      <div class="page-title">My Workspace 👤</div>
      <div class="page-sub">Manager: <?= $manager ? htmlspecialchars($manager['name']) : '—' ?></div>
    </div>
    <div class="tabs">
      <a href="?tab=tasks"   class="tab <?= $tab==='tasks'?'active':'' ?>">My Tasks</a>
      <a href="?tab=tracker" class="tab <?= $tab==='tracker'?'active':'' ?>">Progress Tracker</a>
    </div>
  </div>

  <div class="content">

    <?php if ($tab === 'tasks'): ?>

      <!-- Stats -->
      <div class="stats-row stats-4 mb-24">
        <div class="stat-card" style="border-top:3px solid var(--accent)">
          <div class="stat-val" style="color:var(--accent)"><?= $total ?></div>
          <div class="stat-label">Total Tasks</div>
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

      <div class="card">
        <div class="card-header">
          <span class="card-title">Tasks Assigned to Me</span>
          <div style="display:flex;gap:6px">
            <button class="btn btn-sm btn-primary filter-btn" data-filter="all" onclick="filterTasks('all')">All</button>
            <?php foreach ($statusLabel as $f=>$fl): ?>
              <button class="btn btn-sm btn-ghost filter-btn" data-filter="<?= $f ?>" onclick="filterTasks('<?= $f ?>')"><?= $fl ?></button>
            <?php endforeach; ?>
          </div>
        </div>
        <?php if (!$tasks): ?>
          <div class="empty"><div class="empty-icon">📭</div><div>No tasks assigned yet</div></div>
        <?php else: ?>
        <table class="task-table">
          <thead><tr>
            <th>Task</th><th>Assigned By</th><th>Priority</th><th>Due Date</th><th>Status</th>
          </tr></thead>
          <tbody>
          <?php foreach ($tasks as $t): ?>
            <tr data-status="<?= $t['status'] ?>">
              <td><div class="task-title-cell"><?= htmlspecialchars($t['title']) ?></div>
                  <div class="task-desc-cell"><?= htmlspecialchars($t['description']) ?></div></td>
              <td style="font-size:13px"><?= htmlspecialchars($t['assigner_name']) ?></td>
              <td><?= badge(ucfirst($t['priority']), $priorityColor[$t['priority']]) ?></td>
              <td style="font-size:12px;color:var(--muted)"><?= date('d M Y', strtotime($t['due_date'])) ?></td>
              <td>
                <select class="status-select" onchange="updateStatus(<?= $t['id'] ?>, this.value, this)">
                  <?php foreach ($statusLabel as $val=>$lbl): ?>
                    <option value="<?= $val ?>" <?= $t['status']===$val?'selected':'' ?>><?= $lbl ?></option>
                  <?php endforeach; ?>
                </select>
              </td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
        <?php endif; ?>
      </div>

    <?php elseif ($tab === 'tracker'): ?>

      <!-- Time stats -->
      <div class="stats-row stats-3 mb-24">
        <div class="stat-card" style="border-top:3px solid var(--accent)">
          <div class="stat-val" style="color:var(--accent)"><?= count($doneToday) ?></div>
          <div class="stat-label">Completed Today</div>
          <div class="stat-tag" style="background:var(--accent-lt);color:var(--accent)"><?= date('d M Y') ?></div>
        </div>
        <div class="stat-card" style="border-top:3px solid var(--accent)">
          <div class="stat-val" style="color:var(--accent)"><?= count($doneMonth) ?></div>
          <div class="stat-label">This Month</div>
          <div class="stat-tag" style="background:var(--accent-lt);color:var(--accent)"><?= date('F') ?></div>
        </div>
        <div class="stat-card" style="border-top:3px solid var(--green)">
          <div class="stat-val" style="color:var(--green)"><?= count($doneYear) ?></div>
          <div class="stat-label">This Year</div>
          <div class="stat-tag" style="background:var(--green-lt);color:var(--green)"><?= date('Y') ?></div>
        </div>
      </div>

      <!-- Monthly chart -->
      <div class="card mb-16">
        <div class="card-header"><span class="card-title">Monthly Completions (Last 6 Months)</span></div>
        <div style="padding:24px">
          <div class="chart-wrap">
            <?php foreach ($monthChart as $bar):
              $h = $chartMax > 0 ? round($bar['val']/$chartMax*100) : 0;
            ?>
            <div class="chart-col">
              <div class="chart-val"><?= $bar['val'] ?: '' ?></div>
              <div class="chart-bar" data-height="<?= $h ?>" style="background:#38bdf8;height:0%"></div>
              <div class="chart-label"><?= $bar['label'] ?></div>
            </div>
            <?php endforeach; ?>
          </div>
        </div>
      </div>

      <!-- Timeline panels -->
      <div class="grid-2">
        <div class="card">
          <div class="card-header"><span class="card-title">Completed This Month</span></div>
          <?php if (!$doneMonth): ?>
            <div class="empty"><div class="empty-icon">📅</div><div>No completions this month</div></div>
          <?php else: ?>
            <?php foreach ($doneMonth as $t): ?>
              <div class="timeline-row">
                <div class="timeline-dot" style="background:var(--green)"></div>
                <div style="flex:1">
                  <div style="font-size:13px;font-weight:500"><?= htmlspecialchars($t['title']) ?></div>
                  <div style="font-size:11px;color:var(--muted);margin-top:2px">
                    Completed <?= $t['completed_at'] ? date('d M Y', strtotime($t['completed_at'])) : '—' ?>
                  </div>
                </div>
              </div>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>

        <div class="card">
          <div class="card-header"><span class="card-title">Pending & In Progress</span></div>
          <?php
          $active = array_filter($tasks, fn($t) => $t['status'] !== 'done');
          if (!$active): ?>
            <div class="empty"><div class="empty-icon">🎉</div><div>All caught up!</div></div>
          <?php else: ?>
            <?php foreach ($active as $t): ?>
              <div class="timeline-row">
                <div class="timeline-dot" style="background:<?= $statusColor[$t['status']] ?>"></div>
                <div style="flex:1">
                  <div style="font-size:13px;font-weight:500"><?= htmlspecialchars($t['title']) ?></div>
                  <div style="font-size:11px;color:var(--muted);margin-top:2px">
                    Due <?= date('d M Y', strtotime($t['due_date'])) ?>
                  </div>
                </div>
                <?= badge($statusLabel[$t['status']], $statusColor[$t['status']]) ?>
              </div>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>
      </div>

    <?php endif; ?>
  </div>
</div>
</div>
<script src="/taskflow/assets/js/app.js"></script>
</body></html>
