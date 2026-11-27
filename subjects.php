<?php
require '../config/db.php';
require '../includes/functions.php';
requireAdmin();

$action = $_GET['action'] ?? 'list';
$id = (int)($_GET['id'] ?? 0);
$msg = $_GET['msg'] ?? '';
$err = '';
$examTypes = getExamTypes($pdo);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf'] ?? '')) {
        $err = 'CSRF error';
    } else {
        $name = trim($_POST['name'] ?? '');
        $icon = trim($_POST['icon'] ?? '📚');
        $marks = (int)($_POST['marks'] ?? 0);
        $examId = (int)($_POST['exam_type_id'] ?? 0);
        $order = (int)($_POST['display_order'] ?? 0);
        $desc = $_POST['description'] ?? '';

        if (!$name || !$examId) {
            $err = 'নাম ও পরীক্ষার ধরন আবশ্যক।';
        } else {
            if ($action === 'edit' && $id) {
                $pdo->prepare("UPDATE subjects SET name=?, icon=?, marks=?, exam_type_id=?, description=?, display_order=? WHERE id=?")
                    ->execute([$name, $icon, $marks, $examId, $desc, $order, $id]);
            } else {
                $pdo->prepare("INSERT INTO subjects (name, icon, marks, exam_type_id, description, display_order) VALUES (?,?,?,?,?,?)")
                    ->execute([$name, $icon, $marks, $examId, $desc, $order]);
            }
            header('Location: subjects.php?msg=saved');
            exit;
        }
    }
}

if ($action === 'delete' && $id) {
    $pdo->prepare("DELETE FROM subjects WHERE id=?")->execute([$id]);
    header('Location: subjects.php?msg=deleted');
    exit;
}

$subject = null;
if ($action === 'edit' && $id) {
    $stmt = $pdo->prepare("SELECT * FROM subjects WHERE id=?");
    $stmt->execute([$id]);
    $subject = $stmt->fetch();
    if (!$subject) { header('Location: subjects.php'); exit; }
}

$allSubjects = $pdo->query("
    SELECT s.*, e.name AS exam_name,
      (SELECT COUNT(*) FROM items WHERE subject_id = s.id) AS item_count
    FROM subjects s JOIN exam_types e ON s.exam_type_id = e.id
    ORDER BY e.display_order, s.display_order, s.id
")->fetchAll();

$pageTitle = 'সাবজেক্ট';
include 'includes/header.php';
?>

<div class="admin-head">
  <h1>সাবজেক্ট<small>মোট <?= count($allSubjects) ?> টি</small></h1>
  <?php if ($action === 'list'): ?>
    <a href="?action=add" class="btn btn-gold">+ নতুন সাবজেক্ট</a>
  <?php else: ?>
    <a href="subjects.php" class="btn btn-outline">← তালিকায়</a>
  <?php endif; ?>
</div>

<?php if ($msg): ?><div class="alert alert-success">✅ সফল।</div><?php endif; ?>
<?php if ($err): ?><div class="alert alert-error">❌ <?= e($err) ?></div><?php endif; ?>

<?php if ($action === 'list'): ?>
  <table class="admin-table">
    <thead><tr><th>#</th><th>আইকন</th><th>নাম</th><th>পরীক্ষা</th><th>নম্বর</th><th>আইটেম</th><th>অ্যাকশন</th></tr></thead>
    <tbody>
      <?php if (!$allSubjects): ?>
        <tr><td colspan="7" class="empty-row">কোনো সাবজেক্ট নেই।</td></tr>
      <?php endif; ?>
      <?php foreach ($allSubjects as $i => $s): ?>
        <tr>
          <td><?= $i+1 ?></td>
          <td style="font-size:18px"><?= e($s['icon']) ?></td>
          <td><?= e($s['name']) ?></td>
          <td><?= e($s['exam_name']) ?></td>
          <td><?= (int)$s['marks'] ?></td>
          <td><?= (int)$s['item_count'] ?></td>
          <td class="actions">
            <a href="items.php?subject_id=<?= (int)$s['id'] ?>" class="btn btn-outline btn-sm">📝 টপিক</a>
            <a href="?action=edit&id=<?= (int)$s['id'] ?>" class="btn btn-outline btn-sm">✏️</a>
            <a href="?action=delete&id=<?= (int)$s['id'] ?>" 
               onclick="return confirm('সব টপিক/সাব-টপিকসহ ডিলিট হবে। নিশ্চিত?')" 
               class="btn btn-danger btn-sm">🗑️</a>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
<?php else: ?>
  <form method="post" class="admin-form">
    <input type="hidden" name="csrf" value="<?= csrfToken() ?>">
    <div class="form-group">
      <label>সাবজেক্টের নাম *</label>
      <input type="text" name="name" required value="<?= e($subject['name'] ?? '') ?>">
    </div>
    <div class="form-group" style="display:grid;grid-template-columns:1fr 1fr;gap:16px">
      <div>
        <label>আইকন (ইমোজি)</label>
        <input type="text" name="icon" maxlength="4" value="<?= e($subject['icon'] ?? '📚') ?>">
      </div>
      <div>
        <label>নম্বর</label>
        <input type="number" name="marks" value="<?= (int)($subject['marks'] ?? 0) ?>">
      </div>
    </div>
    <div class="form-group">
      <label>পরীক্ষার ধরন *</label>
      <select name="exam_type_id" required>
        <?php foreach ($examTypes as $et): ?>
          <option value="<?= (int)$et['id'] ?>" <?= (($subject['exam_type_id'] ?? 0) == $et['id']) ? 'selected' : '' ?>>
            <?= e($et['name']) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="form-group">
      <label>বিবরণ / Details <small>— HTML, CSS, JS, YouTube সব সাপোর্টেড</small></label>
      <textarea name="description" id="subjectDesc" style="min-height:220px"><?= e($subject['description'] ?? '') ?></textarea>
    </div>
    <div class="form-group">
      <label>প্রদর্শন ক্রম</label>
      <input type="number" name="display_order" value="<?= (int)($subject['display_order'] ?? 0) ?>">
    </div>
    <div class="form-actions">
      <button type="submit" class="btn btn-gold">💾 সেভ করুন</button>
      <a href="subjects.php" class="btn btn-outline">বাতিল</a>
    </div>
  </form>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>

