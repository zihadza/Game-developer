<?php
require 'config/db.php';
require 'includes/functions.php';

$id = (int)($_GET['id'] ?? 0);
$subject = getSubject($pdo, $id);
if (!$subject) { header('Location: index.php'); exit; }

$items = getAllItems($pdo, $id);
$progressMap = getProgressMap($items);
$tree = buildTree($items, null);

$totalItems = count($items);
$doneItems = count($progressMap);
$pct = $totalItems ? round($doneItems / $totalItems * 100) : 0;

// helpers for tree render
function renderTreeRecursive($nodes, $progressMap, $items, $level = 0) {
    ob_start();
    foreach ($nodes as $node):
        $id = (int)$node['id'];
        $isDone = !empty($progressMap[$id]);
        $hasChildren = !empty($node['children']);
        $childPct = null;
        if ($hasChildren) {
            $stats = treeProgress($items, $id, $progressMap);
            $childPct = $stats['total'] ? round($stats['done'] / $stats['total'] * 100) : 0;
        }
    ?>
      <li class="tree-item tree-level-<?= $level ?> <?= $isDone ? 'done' : '' ?>" data-searchable="1">
        <div class="tree-row">
          <span class="check <?= $isDone ? 'on' : '' ?>" data-id="<?= $id ?>"><?= $isDone ? '✓' : '' ?></span>
          <a href="item.php?id=<?= $id ?>" class="tree-name"><?= e($node['name']) ?></a>
          <?php if ($hasChildren): ?>
            <span class="tree-meta"><?= $childPct ?>%</span>
          <?php endif; ?>
        </div>
        <?php if ($hasChildren): ?>
          <ul class="tree-children" style="list-style:none;padding:0">
            <?= renderTreeRecursive($node['children'], $progressMap, $items, $level + 1) ?>
          </ul>
        <?php endif; ?>
      </li>
    <?php endforeach;
    return ob_get_clean();
}

$pageTitle = $subject['name'];
include 'includes/header.php';
?>

<div class="page-wrap">
  <a href="index.php?exam=<?= e($subject['exam_slug']) ?>" class="back-btn">← সব সাবজেক্টে ফিরে যান</a>

  <h1 class="page-title"><?= e($subject['icon']) ?> <?= e($subject['name']) ?></h1>
  <div class="page-meta">
    <?= e($subject['exam_name']) ?> • <?= (int)$subject['marks'] ?> নম্বর • <?= $totalItems ?> টপিক
  </div>

  <?php if (!empty($subject['description'])): ?>
    <div class="content-body"><?= renderContent($subject['description']) ?></div>
  <?php endif; ?>

  <div class="prog-panel">
    <div class="chart-box"><canvas id="subjChart"></canvas></div>
    <div class="prog-info">
      <h4>অগ্রগতি — <?= $pct ?>%</h4>
      <p><?= $doneItems ?> / <?= $totalItems ?> টপিক সম্পন্ন</p>
      <div class="prog-bar"><i id="prog-fill" style="width:<?= $pct ?>%"></i></div>
    </div>
  </div>

  <?php if (empty($tree)): ?>
    <div class="empty-state">
      <div class="big">📝</div>
      <p>এই সাবজেক্টে এখনো কোনো টপিক যোগ করা হয়নি।</p>
    </div>
  <?php else: ?>
    <ul class="tree">
      <?= renderTreeRecursive($tree, $progressMap, $items, 0) ?>
    </ul>
  <?php endif; ?>
</div>

<script>
const SUBJECT_ID = <?= (int)$subject['id'] ?>;
const TOTAL = <?= $totalItems ?>;

new Chart(document.getElementById('subjChart'), {
  type: 'doughnut',
  data: {
    labels: ['সম্পন্ন', 'বাকি'],
    datasets: [{
      data: [<?= $doneItems ?>, <?= max(0, $totalItems - $doneItems) ?>],
      backgroundColor: ['#d4af37', 'rgba(255,255,255,.08)'],
      borderWidth: 0,
      cutout: '75%'
    }]
  },
  options: {
    plugins: { legend: { display: false } },
    maintainAspectRatio: false
  }
});

document.querySelectorAll('.check').forEach(chk => {
  chk.addEventListener('click', async (e) => {
    e.preventDefault();
    e.stopPropagation();
    const itemId = chk.dataset.id;
    const res = await fetch('api/progress.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: 'item_id=' + encodeURIComponent(itemId)
    });
    const data = await res.json();
    if (!data.ok) return;

    const done = data.done;
    chk.classList.toggle('on', done);
    chk.textContent = done ? '✓' : '';
    chk.closest('.tree-item').classList.toggle('done', done);

    // live chart + bar update
    const c = Chart.getChart('subjChart');
    if (c) {
      c.data.datasets[0].data = [data.subject_done, data.subject_total - data.subject_done];
      c.update();
    }
    document.getElementById('prog-fill').style.width = data.subject_pct + '%';
  });
});
</script>

<?php include 'includes/footer.php'; ?>

