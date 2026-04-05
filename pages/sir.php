<?php
// sir.php — included from dashboard.php, $user already set
require_once __DIR__ . '/../includes/layout.php';

$db  = getDB();
$tab = $_GET['tab'] ?? 'overview';

// ── Fetch all data ────────────────────────────────────────
$tasks    = $db->query("SELECT t.*, u.name as assignee_name, u.avatar as assignee_avatar,
                               m.name as assigner_name
                        FROM tasks t
                        JOIN users u ON u.id = t.assigned_to
                        JOIN users m ON m.id = t.assigned_by
                        ORDER BY t.created_at DESC")->fetchAll();

$managers = $db->query("SELECT * FROM users WHERE role='manager' ORDER BY name")->fetchAll();
$employees= $db->query("SELECT * FROM users WHERE role='employee' ORDER BY name")->fetchAll();

$total   = count($tasks);
$done    = count(array_filter($tasks, fn($t) => $t['status'] === 'done'));
$inprog  = count(array_filter($tasks, fn($t) => $t['status'] === 'in-progress'));
$pending = count(array_filter($tasks, fn($t) => $t['status'] === 'pending'));
$pct     = $total ? round($done / $total * 100) : 0;

// ── Badge helper ──────────────────────────────────────────
function badge($label, $color) {
    return "<span class='badge' style='background:{$color}22;color:{$color};border:1px solid {$color}44'>{$label}</span>";
}
$priorityColor = ['high'=>'var(--red)','medium'=>'var(--yellow)','low'=>'var(--green)'];
$statusColor   = ['pending'=>'var(--purple)','in-progress'=>'var(--yellow)','done'=>'var(--green)'];
$statusLabel   = ['pending'=>'Pending','in-progress'=>'In Progress','done'=>'Done'];

renderHead('Director Overview');
?>
<div class="app">
<?php renderSidebar($user); ?>
<div class="main">

  <!-- Topbar -->
  <div class="topbar">
    <div>
      <div class="page-title">Director Overview 👑</div>
      <div class="page-sub">Full visibility across all teams and tasks</div>
    </div>
    <div class="tabs">
      <?php foreach (['overview'=>'Overview','tasks'=>'All Tasks','team'=>'Team View'] as $key=>$label): ?>
        <a href="?tab=<?= $key ?>" class="tab <?= $tab===$key?'active':'' ?>"><?= $label ?></a>
      <?php endforeach; ?>
    </div>
  </div>

  <div class="content">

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
            <?php foreach ($managers as $m):
              $emps = array_filter($employees, fn($e) => $e['manager_id'] == $m['id']);
              $empIds = array_column(iterator_to_array((function() use($emps){ foreach($emps as $e) yield $e; })()),'id');
              // simpler:
              $empIds2 = [];
              foreach ($employees as $e) { if ($e['manager_id'] == $m['id']) $empIds2[] = $e['id']; }
              $mt = array_filter($tasks, fn($t) => in_array($t['assigned_to'], $empIds2));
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
            <?php foreach ($employees as $e):
              $et = array_filter($tasks, fn($t) => $t['assigned_to'] == $e['id']);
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
          $maxVal = max(array_column($chartData,'val'),1);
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
        </div>
        <table class="task-table">
          <thead><tr>
            <th>Task</th><th>Assignee</th><th>Manager</th><th>Priority</th><th>Due Date</th><th>Status</th>
          </tr></thead>
          <tbody>
          <?php foreach ($tasks as $t): ?>
            <tr>
              <td><div class="task-title-cell"><?= htmlspecialchars($t['title']) ?></div>
                  <div class="task-desc-cell"><?= htmlspecialchars($t['description']) ?></div></td>
              <td><?= htmlspecialchars($t['assignee_name']) ?></td>
              <td><?= htmlspecialchars($t['assigner_name']) ?></td>
              <td><?= badge(ucfirst($t['priority']), $priorityColor[$t['priority']]) ?></td>
              <td style="font-size:12px;color:var(--muted)"><?= date('d M Y', strtotime($t['due_date'])) ?></td>
              <td><?= badge($statusLabel[$t['status']], $statusColor[$t['status']]) ?></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>

    <?php elseif ($tab === 'team'): ?>

      <div class="grid-2">
        <?php foreach ($managers as $m):
          $empIds3 = [];
          foreach ($employees as $e) { if ($e['manager_id'] == $m['id']) $empIds3[] = $e['id']; }
          $mt2 = array_filter($tasks, fn($t) => in_array($t['assigned_to'], $empIds3));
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
            <?php foreach ($employees as $e):
              if ($e['manager_id'] != $m['id']) continue;
              $et2 = array_filter($tasks, fn($t) => $t['assigned_to'] == $e['id']);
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

    <?php endif; ?>
  </div><!-- /content -->
</div><!-- /main -->
</div><!-- /app -->
<script src="/taskflow/assets/js/app.js"></script>
</body></html>
