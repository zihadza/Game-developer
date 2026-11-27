<?php
require '../config/db.php';
require '../includes/functions.php';

if (isAdmin()) { header('Location: index.php'); exit; }
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf'] ?? '')) {
        $error = 'Security token mismatch.';
    } else {
        $u = trim($_POST['username'] ?? '');
        $p = $_POST['password'] ?? '';
        $stmt = $pdo->prepare("SELECT * FROM admins WHERE username = ?");
        $stmt->execute([$u]);
        $admin = $stmt->fetch();
        if ($admin && password_verify($p, $admin['password'])) {
            session_regenerate_id(true);
            $_SESSION['admin_id'] = $admin['id'];
            $_SESSION['admin_user'] = $admin['username'];
            header('Location: index.php');
            exit;
        }
        $error = 'ভুল ইউজারনেম বা পাসওয়ার্ড।';
    }
}

$pageTitle = 'Admin Login';
include 'includes/header.php';
?>

<div class="login-page">
  <div class="login-box">
    <h1>✦ BCS GOLD ADMIN</h1>
    <p class="subtitle">প্যানেলে প্রবেশ করুন</p>
    <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
    <form method="post">
      <input type="hidden" name="csrf" value="<?= csrfToken() ?>">
      <div class="form-group">
        <label>ইউজারনেম</label>
        <input type="text" name="username" required autofocus>
      </div>
      <div class="form-group">
        <label>পাসওয়ার্ড</label>
        <input type="password" name="password" required>
      </div>
      <button type="submit" class="btn btn-gold" style="width:100%;justify-content:center">প্রবেশ করুন</button>
    </form>
  </div>
</div>

<?php include '../includes/footer.php'; ?>

