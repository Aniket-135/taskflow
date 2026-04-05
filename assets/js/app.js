// ── Modal helpers ───────────────────────────────────────────
function openModal(id) {
  document.getElementById(id).style.display = 'flex';
}
function closeModal(id) {
  document.getElementById(id).style.display = 'none';
}

// Close modal on backdrop click
document.addEventListener('click', function (e) {
  if (e.target.classList.contains('modal-overlay')) {
    e.target.style.display = 'none';
  }
});

// ── Tabs ────────────────────────────────────────────────────
function switchTab(tabId, groupClass) {
  document.querySelectorAll('.' + groupClass).forEach(el => {
    el.style.display = 'none';
  });
  document.getElementById(tabId).style.display = 'block';

  document.querySelectorAll('[data-tab-group="' + groupClass + '"]').forEach(btn => {
    btn.classList.remove('active');
  });
  document.querySelector('[data-tab="' + tabId + '"]').classList.add('active');
}

// ── Status update via AJAX ──────────────────────────────────
function updateStatus(taskId, newStatus, selectEl) {
  fetch('/taskflow/api/update_status.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ task_id: taskId, status: newStatus })
  })
  .then(r => r.json())
  .then(data => {
    if (data.success) {
      // Flash green border
      selectEl.style.borderColor = '#10b981';
      setTimeout(() => selectEl.style.borderColor = '', 1500);
      // Reload stats bar without full page reload
      if (typeof refreshStats === 'function') refreshStats();
    } else {
      alert('Error: ' + (data.error || 'Unknown error'));
    }
  })
  .catch(() => alert('Network error'));
}

// ── Auto-dismiss alerts ─────────────────────────────────────
document.addEventListener('DOMContentLoaded', () => {
  document.querySelectorAll('.alert').forEach(el => {
    setTimeout(() => {
      el.style.opacity = '0';
      el.style.transition = 'opacity .5s';
      setTimeout(() => el.remove(), 500);
    }, 3500);
  });

  // Animate stat numbers
  document.querySelectorAll('.stat-val[data-target]').forEach(el => {
    const target = parseInt(el.dataset.target);
    let current = 0;
    const step = Math.ceil(target / 20);
    const timer = setInterval(() => {
      current = Math.min(current + step, target);
      el.textContent = current;
      if (current >= target) clearInterval(timer);
    }, 40);
  });

  // Animate progress bars
  document.querySelectorAll('.progress-fill[data-width]').forEach(el => {
    setTimeout(() => { el.style.width = el.dataset.width + '%'; }, 100);
  });

  // Animate chart bars
  document.querySelectorAll('.chart-bar[data-height]').forEach(el => {
    el.style.height = '0%';
    setTimeout(() => { el.style.height = el.dataset.height + '%'; }, 150);
  });
});

// ── Filter tasks by status ──────────────────────────────────
function filterTasks(status) {
  document.querySelectorAll('[data-status]').forEach(row => {
    if (status === 'all' || row.dataset.status === status) {
      row.style.display = '';
    } else {
      row.style.display = 'none';
    }
  });
  document.querySelectorAll('.filter-btn').forEach(btn => {
    btn.classList.toggle('btn-primary', btn.dataset.filter === status);
    btn.classList.toggle('btn-ghost',   btn.dataset.filter !== status);
  });
}
