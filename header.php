<?php
$pageTitle = $pageTitle ?? 'Admin';
$current = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="bn">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($pageTitle) ?> — Admin</title>
<link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@300;400;500;600;700&family=Cinzel:wght@600;900&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../assets/css/style.css">
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
</head>
<body class="admin-body">
<div class="admin-wrap">
  <aside class="admin-sidebar">
    <h2>✦ BCS GOLD</h2>
    <nav class="admin-nav">
      <a href="index.php" class="<?= $current==='index.php'?'active':'' ?>">📊 ড্যাশবোর্ড</a>
      <a href="subjects.php" class="<?= $current==='subjects.php'?'active':'' ?>">📚 সাবজেক্ট</a>
      <a href="items.php" class="<?= $current==='items.php'?'active':'' ?>">📝 টপিক / সাব-টপিক</a>
      <div class="sep"></div>
      <a href="../index.php" target="_blank">🌐 সাইট দেখুন</a>
      <a href="logout.php">🚪 লগআউট</a>
    </nav>
  </aside>
  <main class="admin-main">

