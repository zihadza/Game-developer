<?php
require '../config/db.php';
require '../includes/functions.php';
requireAdmin();

$stats = [
    'subjects' => (int)$pdo->query("SELECT COUNT(*) FROM subjects")->fetchColumn(),
    'items'    => (int)$pdo->query("SELECT COUNT(*) FROM items")->fetchColumn(),
    'topics'   => (int)$pdo->query("SELECT COUNT(*) FROM items WHERE parent_id IS NULL")->fetchColumn(),
    'subtopics'=> (int)$pdo->query("SELECT COUNT(*) FROM items WHERE parent_id IS NOT NULL")->fetchColumn(),
];

// per-subject progress for current admin session
$progressData = $pdo->prepare("
  SELECT s.name,
    (SELECT COUNT(*) FROM items WHERE subject_id = s.id) AS total,
    (SELECT COUNT(*) FROM items i JOIN progress p ON p.item_id = i.id
      WHERE i.subject_id = s.id AND p.session_id = ?) AS done
  FROM subjects s
  ORDER BY s.display_order, s.id
");
$progressData->execute([$_SESSION['visitor_id']]);
$progressRows = $progressData->fetchAll();

$labels = []; $doneVals = []; $totalVals = [];
foreach ($progressRows as $r) {
    $labels[] = mb_substr($r['name'], 0, 20);
    $doneVals[] = (int)$r['done'];
    $totalVals[] = (int)$r['total'];
}

$pageTitle = 'ড্যাশবোর্ড';
include 'includes/header.php';
?>

<div class="admin-head">
  <h1>ড্যাশবোর্ড<small>স্বাগতম, <?= e($_SESSION['admin_user']) ?></small></h1>
</div>

<div class="stats-grid">
  <div class="stat-card"><div class="num"><?= $stats['subjects'] ?></div><div class="lbl">সাবজেক্ট</div></div>
  <div class="stat-card"><div class="num"><?= $stats['topics'] ?></div><div class="lbl">টপিক</div></div>
  <div class="stat-card"><div class="num"><?= $stats['subtopics'] ?></div><div class="lbl">সাব-টপিক</div></div>
  <div class="stat-card"><div class="num"><?= $stats['items'] ?></div><div class="lbl">মোট আইটেম</div></div>
</div>

<div class="chart-container">
  <h3>📊 সাবজেক্টভিত্তিক অগ্রগতি</h3>
  <div class="chart-inner"><canvas id="dashboardChart"></canvas></div>
</div>

<div class="chart-container">
  <h3>⚡ দ্রুত শুরু</h3>
  <div style="display:flex;gap:10px;flex-wrap:wrap">
    <a href="subjects.php?action=add" class="btn btn-gold">+ নতুন সাবজেক্ট</a>
    <a href="items.php?action=add" class="btn btn-outline">+ নতুন টপিক</a>
    <a href="../index.php" target="_blank" class="btn btn-outline">🌐 সাইট দেখুন</a>
  </div>
</div>

<script>
new Chart(document.getElementById('dashboardChart'), {
  type: 'bar',
  data: {
    labels: <?= json_encode($labels, JSON_UNESCAPED_UNICODE) ?>,
    datasets: [
      {
        label: 'সম্পন্ন',
        data: <?= json_encode($doneVals) ?>,
        backgroundColor: '#d4af37',
        borderRadius: 6
      },
      {
        label: 'মোট',
        data: <?= json_encode($totalVals) ?>,
        backgroundColor: 'rgba(212,175,55,.15)',
        borderRadius: 6
      }
    ]
  },
  options: {
    responsive: true,
    maintainAspectRatio: false,
    plugins: {
      legend: { labels: { color: '#ececec' } }
    },
    scales: {
      x: { ticks: { color: '#9494a8' }, grid: { color: 'rgba(255,255,255,.04)' } },
      y: { ticks: { color: '#9494a8' }, grid: { color: 'rgba(255,255,255,.04)' }, beginAtZero: true }
    }
  }
});
</script>

<?php include 'includes/footer.php'; ?>

