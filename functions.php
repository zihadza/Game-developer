<?php
function e($s) { return htmlspecialchars($s ?? '', ENT_QUOTES, 'UTF-8'); }

/* ---- YouTube embed helper ---- */
function youtubeEmbed($id) {
    return '<div class="yt-embed"><iframe src="https://www.youtube.com/embed/' . e($id) . '" '
         . 'title="YouTube video" loading="lazy" '
         . 'allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" '
         . 'allowfullscreen></iframe></div>';
}

/* ---- Rich content renderer: HTML + YouTube auto-embed ---- */
function renderContent($html) {
    if (!$html) return '';

    // 1) [yt]ID[/yt] shortcode
    $html = preg_replace_callback(
        '/\[(?:yt|youtube)\]\s*([A-Za-z0-9_-]{11})\s*\[\/(?:yt|youtube)\]/i',
        fn($m) => youtubeEmbed($m[1]),
        $html
    );

    // 2) Bare YouTube URL on its own line
    $html = preg_replace_callback(
        '/^[ \t]*(https?:\/\/(?:www\.)?(?:youtube\.com\/watch\?v=|youtu\.be\/|youtube\.com\/embed\/|youtube\.com\/shorts\/)([A-Za-z0-9_-]{11})(?:[^\s<"\']*)?)[ \t]*$/m',
        fn($m) => youtubeEmbed($m[2]),
        $html
    );

    // 3) Inline YouTube URL (not inside an HTML attribute)
    $html = preg_replace_callback(
        '/(^|[\s>])(https?:\/\/(?:www\.)?(?:youtube\.com\/watch\?v=|youtu\.be\/|youtube\.com\/embed\/|youtube\.com\/shorts\/)([A-Za-z0-9_-]{11})(?:[^\s<"\']*)?)(?=[\s<]|$)/im',
        fn($m) => $m[1] . youtubeEmbed($m[3]),
        $html
    );

    return $html;
}

/* ---- Exam types ---- */
function getExamTypes($pdo) {
    return $pdo->query("SELECT * FROM exam_types ORDER BY display_order, id")->fetchAll();
}

/* ---- Subjects with progress for current visitor ---- */
function getSubjects($pdo, $examTypeId) {
    $stmt = $pdo->prepare("
        SELECT s.*,
          (SELECT COUNT(*) FROM items WHERE subject_id = s.id) AS total_items,
          (SELECT COUNT(*) FROM items i
              JOIN progress p ON p.item_id = i.id
              WHERE i.subject_id = s.id AND p.session_id = ?) AS done_items
        FROM subjects s
        WHERE s.exam_type_id = ?
        ORDER BY s.display_order, s.id
    ");
    $stmt->execute([$_SESSION['visitor_id'], $examTypeId]);
    return $stmt->fetchAll();
}

function getSubject($pdo, $id) {
    $stmt = $pdo->prepare("
        SELECT s.*, e.name AS exam_name, e.slug AS exam_slug
        FROM subjects s JOIN exam_types e ON s.exam_type_id = e.id
        WHERE s.id = ?
    ");
    $stmt->execute([$id]);
    return $stmt->fetch();
}

function getItem($pdo, $id) {
    $stmt = $pdo->prepare("
        SELECT i.*, s.name AS subject_name
        FROM items i JOIN subjects s ON i.subject_id = s.id
        WHERE i.id = ?
    ");
    $stmt->execute([$id]);
    return $stmt->fetch();
}

/* ---- Get all items of subject (flat) ---- */
function getAllItems($pdo, $subjectId) {
    $stmt = $pdo->prepare("
        SELECT i.*, 
          (SELECT COUNT(*) FROM progress p 
              WHERE p.item_id = i.id AND p.session_id = ?) AS is_done
        FROM items i
        WHERE i.subject_id = ?
        ORDER BY i.display_order, i.id
    ");
    $stmt->execute([$_SESSION['visitor_id'], $subjectId]);
    return $stmt->fetchAll();
}

/* ---- Recursive tree builder ---- */
function buildTree($items, $parentId = null) {
    $branch = [];
    foreach ($items as $it) {
        if ((string)$it['parent_id'] === (string)$parentId) {
            $children = buildTree($items, $it['id']);
            if ($children) $it['children'] = $children;
            $branch[] = $it;
        }
    }
    return $branch;
}

/* ---- Recursive progress count ---- */
function treeProgress($items, $parentId, $progressMap) {
    $total = 0; $done = 0;
    foreach ($items as $it) {
        if ((string)$it['parent_id'] === (string)$parentId) {
            $total++;
            if (!empty($progressMap[$it['id']])) $done++;
            $sub = treeProgress($items, $it['id'], $progressMap);
            $total += $sub['total'];
            $done  += $sub['done'];
        }
    }
    return ['total' => $total, 'done' => $done];
}

/* ---- Progress map ---- */
function getProgressMap($items) {
    $map = [];
    foreach ($items as $it) {
        if (!empty($it['is_done'])) $map[(int)$it['id']] = true;
    }
    return $map;
}

/* ---- Breadcrumb: walk up parents ---- */
function getBreadcrumb($pdo, $itemId) {
    $bread = [];
    $current = (int)$itemId;
    $safety = 0;
    while ($current && $safety++ < 50) {
        $stmt = $pdo->prepare("SELECT id, name, parent_id FROM items WHERE id = ?");
        $stmt->execute([$current]);
        $row = $stmt->fetch();
        if (!$row) break;
        array_unshift($bread, $row);
        $current = (int)$row['parent_id'];
    }
    return $bread;
}

/* ---- Descendants of an item (for admin circular check) ---- */
function getDescendantIds($items, $parentId) {
    $ids = [];
    foreach ($items as $it) {
        if ((string)$it['parent_id'] === (string)$parentId) {
            $ids[] = (int)$it['id'];
            $ids = array_merge($ids, getDescendantIds($items, $it['id']));
        }
    }
    return $ids;
}

/* ---- Admin utils ---- */
function isAdmin() { return !empty($_SESSION['admin_id']); }
function requireAdmin() {
    if (!isAdmin()) { header('Location: login.php'); exit; }
}
function csrfToken() {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function verifyCsrf($t) {
    return !empty($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $t ?? '');
}

