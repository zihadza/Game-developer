<?php
require '../config/db.php';
require '../includes/functions.php';
requireAdmin();

$action = $_GET['action'] ?? 'list';
$id = (int)($_GET['id'] ?? 0);
$subjectId = (int)($_GET['subject_id'] ?? ($_POST['subject_id'] ?? 0));
$msg = $_GET['msg'] ?? '';
$err = '';

$subjects = $pdo->query("
  SELECT s.*, e.name AS exam_name FROM subjects s
  JOIN exam_types e ON s.exam_type_id = e.id
  ORDER BY e.display_order, s.display_order
")->fetchAll();

if (!$subjectId && $subjects) $subjectId = (int)$subjects[0]['id'];

$allItems = $subjectId ? $pdo->prepare("SELECT * FROM items WHERE subject_id=? ORDER BY display_order, id") : null;
if ($allItems) $allItems->execute([$subjectId]);
$itemsList = $allItems ? $allItems->fetchAll() : [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf'] ?? '')) {
        $err = 'CSRF error';
    } else {
        $name = trim($_POST['name'] ?? '');
        $content = $_POST['content'] ?? '';
        $parentId = ($_POST['parent_id'] ?? '') === '' ? null : (int)$_POST['parent_id'];
        $subjId = (int)($_POST['subject_id'] ?? 0);
        $order = (int)($_POST['display_order'] ?? 0);

        if (!$name || !$subjId) {
            $err = 'নাম ও সাবজেক্ট আবশ্যক।';
        } else {
            // Circular check on edit
            if ($action === 'edit' && $id) {
                $descIds = array_merge([$id], getDescendantIds($itemsList, $id));
                if ($parentId && in_array($parentId, $descIds)) {
                    $err = 'নিজের ভেতরে নিজেকে বা নিজের সাব-টপিকে সরানো যাবে না।';
                }
            }
            if (!$err) {
                if ($action === 'edit' && $id) {
                    $pdo->prepare("UPDATE items SET name=?, content=?, parent_id=?, subject_id=?, display_order=? WHERE id=?")
                        ->execute([$name, $content, $parentId, $subjId, $order, $id]);
                } else {
                    $pdo->prepare("INSERT INTO items (name, content, parent_id, subject_id, display_order) VALUES (?,?,?,?,?)")
                        ->execute([$name, $content, $parentId, $subjId, $order]);
                }
                header("Location: items.php?subject_id=$subjId&msg=saved");
                exit;
            }
        }
    }
}

if ($action === 'delete' && $id) {
    $pdo->prepare("DELETE FROM items WHERE id=?")->execute([$id]);
    header("Location: items.php?subject_id=$subjectId&msg=deleted");
    exit;
}

$item = null;
if ($action === 'edit' && $id) {
    $stmt = $pdo->prepare("SELECT * FROM items WHERE id=?");
    $stmt->execute([$id]);
    $item = $stmt->fetch();
    if (!$item) { header('Location: items.php'); exit; }
    $subjectId = (int)$item['subject_id'];
    $allItems2 = $pdo->prepare("SELECT * FROM items WHERE subject_id=? ORDER BY display_order, id");
    $allItems2->execute([$subjectId]);
    $itemsList = $allItems2->fetchAll();
}

// Recursive options for parent dropdown
function renderParentOptions($items, $parentId = null, $depth = 0, $selected = null, $excludeIds = []) {
    $html = '';
    foreach ($items as $it) {
        if ((string)$it['parent_id'] !== (string)$parentId) continue;
        if (in_array((int)$it['id'], $excludeIds)) continue;
        $indent = str_repeat('— ', $depth);
        $sel = ((int)$it['id'] === (int)$selected) ? 'selected' : '';
        $html .= '<option value="' . (int)$it['id'] . '" ' . $sel . '>' . $indent . e($it['name']) . '</option>';
        $html .= renderParentOptions($items, $it['id'], $depth + 1, $selected, $excludeIds);
    }
    return $html;
}

// Recursive tree render for admin table
function renderAdminTree($items, $parentId = null, $level = 0, $subjectId = 0) {
    ob_start();
    foreach ($items as $it):
        if ((string)$it['parent_id'] !== (string)$parentId) continue;
        $levelClass = 'indent-' . min($level, 4);
    ?>
      <tr>
        <td class="<?= $levelClass ?>">
          <?= str_repeat('└ ', 0) . ($level > 0 ? '↳ ' : '') . e($it['name']) ?>
          <?php if (empty($it['content'])): ?>
            <small style="color:#777;font-size:11px">(খালি)</small>
          <?php endif; ?>
        </td>
        <td style="font-size:11.5px;color:var(--muted);max-width:200px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">
          <?= $it['content'] ? mb_substr(strip_tags($it['content']), 0, 50) . '...' : '—' ?>
        </td>
        <td class="actions">
          <a href="?action=add&subject_id=<?= $subjectId ?>&parent_id=<?= (int)$it['id'] ?>" 
             class="btn btn-outline btn-sm" title="সাব-টপিক যোগ">+ সাব</a>
          <a href="?action=edit&id=<?= (int)$it['id'] ?>&subject_id=<?= $subjectId ?>" 
             class="btn btn-outline btn-sm">✏️</a>
          <a href="?action=delete&id=<?= (int)$it['id'] ?>&subject_id=<?= $subjectId ?>" 
             onclick="return confirm('এই আইটেম ও এর সব সাব-টপিক ডিলিট হবে। নিশ্চিত?')" 
             class="btn btn-danger btn-sm">🗑️</a>
        </td>
      </tr>
    <?php
        echo renderAdminTree($items, $it['id'], $level + 1, $subjectId);
    endforeach;
    return ob_get_clean();
}

$pageTitle = 'টপিক / সাব-টপিক';
include 'includes/header.php';
?>

<div class="admin-head">
  <h1>টপিক / সাব-টপিক<small>মোট <?= count($itemsList) ?> টি</small></h1>
  <?php if ($action === 'list'): ?>
    <a href="?action=add&subject_id=<?= $subjectId ?>" class="btn btn-gold">+ নতুন টপিক</a>
  <?php else: ?>
    <a href="?subject_id=<?= $subjectId ?>" class="btn btn-outline">← তালিকায়</a>
  <?php endif; ?>
</div>

<?php if ($msg): ?><div class="alert alert-success">✅ সফল।</div><?php endif; ?>
<?php if ($err): ?><div class="alert alert-error">❌ <?= e($err) ?></div><?php endif; ?>

<div style="margin-bottom:20px;max-width:420px">
  <form method="get">
    <select name="subject_id" onchange="this.form.submit()" 
            style="width:100%;padding:11px 14px;border-radius:10px;background:rgba(255,255,255,.04);border:1px solid var(--line);color:var(--text);font-family:inherit">
      <?php foreach ($subjects as $s): ?>
        <option value="<?= (int)$s['id'] ?>" <?= $s['id']==$subjectId?'selected':'' ?>>
          <?= e($s['exam_name']) ?> — <?= e($s['name']) ?>
        </option>
      <?php endforeach; ?>
    </select>
  </form>
</div>

<?php if ($action === 'list'): ?>
  <table class="admin-table">
    <thead><tr><th style="width:45%">নাম</th><th>কনটেন্ট প্রিভিউ</th><th>অ্যাকশন</th></tr></thead>
    <tbody>
      <?php if (!$itemsList): ?>
        <tr><td colspan="3" class="empty-row">কোনো টপিক নেই। "নতুন টপিক" ক্লিক করো।</td></tr>
      <?php else: ?>
        <?= renderAdminTree($itemsList, null, 0, $subjectId) ?>
      <?php endif; ?>
    </tbody>
  </table>
<?php else: 
  $excludeIds = [];
  if ($action === 'edit' && $id) {
    $excludeIds = array_merge([$id], getDescendantIds($itemsList, $id));
  }
?>
  <form method="post" class="admin-form">
    <input type="hidden" name="csrf" value="<?= csrfToken() ?>">
    <div class="form-group">
      <label>নাম *</label>
      <input type="text" name="name" required value="<?= e($item['name'] ?? '') ?>">
    </div>
    <div class="form-group" style="display:grid;grid-template-columns:1fr 1fr;gap:16px">
      <div>
        <label>প্যারেন্ট (খালি রাখলে টপিক)</label>
        <select name="parent_id">
          <option value="">— টপিক (রুট লেভেল) —</option>
          <?= renderParentOptions($itemsList, null, 0, $item['parent_id'] ?? null, $excludeIds) ?>
        </select>
      </div>
      <div>
        <label>প্রদর্শন ক্রম</label>
        <input type="number" name="display_order" value="<?= (int)($item['display_order'] ?? 0) ?>">
      </div>
    </div>
    <div class="form-group">
      <label>সাবজেক্ট *</label>
      <select name="subject_id" required>
        <?php foreach ($subjects as $s): ?>
          <option value="<?= (int)$s['id'] ?>" <?= $s['id']==$subjectId?'selected':'' ?>>
            <?= e($s['exam_name']) ?> — <?= e($s['name']) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>

    <div class="form-group">
      <label>কনটেন্ট <small>— HTML, CSS, JS সব রেন্ডার হবে। YouTube লিংক দিলেই অটো ভিডিও। শর্টকোড: [yt]VIDEO_ID[/yt]</small></label>
      <div class="editor-wrap">
        <div class="editor-pane">
          <div class="preview-label">✏️ HTML / Content</div>
          <textarea name="content" id="contentEditor" 
                    style="width:100%;min-height:340px"><?= e($item['content'] ?? '') ?></textarea>
        </div>
        <div class="preview-pane">
          <div class="preview-label">👁️ লাইভ প্রিভিউ</div>
          <div id="livePreview" class="content-body" style="margin:0;padding:0;border:none;background:none"></div>
        </div>
      </div>
    </div>

    <div class="form-actions">
      <button type="submit" class="btn btn-gold">💾 সেভ করুন</button>
      <a href="?subject_id=<?= $subjectId ?>" class="btn btn-outline">বাতিল</a>
    </div>
  </form>

  <script>
  // mirror of PHP renderContent for live preview
  function renderPreview(html) {
    if (!html) return '';
    const embed = (id) => 
      `<div class="yt-embed"><iframe src="https://www.youtube.com/embed/${id}" title="YouTube video" loading="lazy" allowfullscreen></iframe></div>`;
    // shortcode
    html = html.replace(/\[(?:yt|youtube)\]\s*([A-Za-z0-9_-]{11})\s*\[\/(?:yt|youtube)\]/gi, (_, id) => embed(id));
    // own-line URL
    html = html.replace(/^[ \t]*(https?:\/\/(?:www\.)?(?:youtube\.com\/watch\?v=|youtu\.be\/|youtube\.com\/embed\/|youtube\.com\/shorts\/)([A-Za-z0-9_-]{11})(?:[^\s<"']*)?)[ \t]*$/gm,
      (_, u, id) => embed(id));
    // inline URL
    html = html.replace(/(^|[\s>])(https?:\/\/(?:www\.)?(?:youtube\.com\/watch\?v=|youtu\.be\/|youtube\.com\/embed\/|youtube\.com\/shorts\/)([A-Za-z0-9_-]{11})(?:[^\s<"']*)?)(?=[\s<]|$)/gim,
      (_, pre, u, id) => pre + embed(id));
    return html;
  }

  const editor = document.getElementById('contentEditor');
  const preview = document.getElementById('livePreview');
  function updatePreview() {
    preview.innerHTML = renderPreview(editor.value);
  }
  editor.addEventListener('input', updatePreview);
  updatePreview();
  </script>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>

