<?php
require 'config/db.php';
require 'includes/functions.php';

$id = (int)($_GET['id'] ?? 0);
$item = getItem($pdo, $id);
if (!$item) { header('Location: index.php'); exit; }

$subject = getSubject($pdo, (int)$item['subject_id']);
$bread = getBreadcrumb($pdo, $id);

// direct children
$allItems = getAllItems($pdo, (int)$item['subject_id']);
$children = array_filter($allItems, fn($x) => (int)$x['parent_id'] === $id);
$progressMap = getProgressMap($allItems);
$isDone = !empty($progressMap[$id]);

$pageTitle = $item['name'];
include 'includes/header.php';
?>

<div class="page-wrap">
  <a href="subject.php?id=<?= (int)$subject['id'] ?>" class="back-btn">← <?= e($subject['name']) ?></a>

  <!-- Breadcrumb -->
  <div class="breadcrumb">
    <a href="subject.php?id=<?= (int)$subject['id'] ?>"><?= e($subject['name']) ?></a>
    <?php foreach ($bread as $b): ?>
      <span class="sep">›</span>
      <?php if ($b['id'] == $id): ?>
        <span><?= e($b['name']) ?></span>
      <?php else: ?>
        <a href="item.php?id=<?= (int)$b['id'] ?>"><?= e($b['name']) ?></a>
      <?php endif; ?>
    <?php endforeach; ?>
  </div>

  <h1 class="page-title"><?= e($item['name']) ?></h1>

  <div class="prog-panel" style="margin-top:20px;grid-template-columns:1fr;gap:0">
    <div style="display:flex;align-items:center;gap:14px">
      <span class="check <?= $isDone ? 'on' : '' ?>" id="itemCheck" data-id="<?= $id ?>" 
            style="width:26px;height:26px;border-radius:8px;font-size:15px">
        <?= $isDone ? '✓' : '' ?>
      </span>
      <span style="font-size:14.5px;color:var(--gold-l);font-weight:600">
        <?= $isDone ? 'পড়া শেষ ✓' : 'পড়া হয়নি — টিক দিয়ে মার্ক করো' ?>
      </span>
    </div>
  </div>

  <?php if (!empty($item['content'])): ?>
    <div class="content-body"><?= renderContent($item['content']) ?></div>
  <?php else: ?>
    <div class="content-body" style="color:var(--muted);font-style:italic">
      এই টপিকে এখনো কোনো কনটেন্ট যোগ করা হয়নি।
    </div>
  <?php endif; ?>

  <?php if (!empty($children)): ?>
    <div class="children-title">📂 সাব-টপিক (<?= count($children) ?>)</div>
    <ul class="children-list">
      <?php foreach ($children as $c): 
        $cDone = !empty($progressMap[$c['id']]);
      ?>
        <li data-searchable="1">
          <a href="item.php?id=<?= (int)$c['id'] ?>">
            <span><?= $cDone ? '✅' : '⚪' ?> <?= e($c['name']) ?></span>
            <span class="arrow">→</span>
          </a>
        </li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>
</div>

<script>
document.getElementById('itemCheck').addEventListener('click', async function() {
  const itemId = this.dataset.id;
  const res = await fetch('api/progress.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
    body: 'item_id=' + encodeURIComponent(itemId)
  });
  const data = await res.json();
  if (!data.ok) return;

  const done = data.done;
  this.classList.toggle('on', done);
  this.textContent = done ? '✓' : '';
  this.nextElementSibling.textContent = done ? 'পড়া শেষ ✓' : 'পড়া হয়নি — টিক দিয়ে মার্ক করো';
});
</script>

<?php include 'includes/footer.php'; ?>

