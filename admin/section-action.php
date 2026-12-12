<?php
// Hide/show, reorder and delete sections added from Page Content (POST only)
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/../include/uploads.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('content.php');
}
verify_csrf();

$id = (int) (isset($_POST['id']) ? $_POST['id'] : 0);
$action = isset($_POST['action']) ? $_POST['action'] : '';
$stmt = db()->prepare('SELECT * FROM page_sections WHERE id = ?');
$stmt->execute([$id]);
$section = $stmt->fetch();
if (!$section) {
    flash('error', 'That section no longer exists.');
    redirect('content.php');
}
$back = 'content-edit.php?page=' . urlencode($section['page_key']) . '#added-sections';
$name = $section['heading'] !== '' ? '“' . $section['heading'] . '”' : 'The section';

if ($action === 'delete') {
    db()->prepare('DELETE FROM page_sections WHERE id = ?')->execute([$id]);
    delete_uploaded_image($section['image']);
    flash('success', $name . ' was deleted.');
} elseif ($action === 'toggle') {
    db()->prepare('UPDATE page_sections SET is_active = 1 - is_active WHERE id = ?')->execute([$id]);
    flash('success', $name . ' is now ' . ($section['is_active'] ? 'hidden from' : 'shown on') . ' the website.');
} elseif ($action === 'up' || $action === 'down') {
    // reorder among sections at the same position on the same page
    $stmt = db()->prepare('SELECT id FROM page_sections WHERE page_key = ? AND position = ? ORDER BY sort_order, id');
    $stmt->execute([$section['page_key'], $section['position']]);
    $ids = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    $pos = array_search($id, $ids, true);
    $swap = $action === 'up' ? $pos - 1 : $pos + 1;
    if ($pos !== false && isset($ids[$swap])) {
        list($ids[$pos], $ids[$swap]) = [$ids[$swap], $ids[$pos]];
        $update = db()->prepare('UPDATE page_sections SET sort_order = ? WHERE id = ?');
        foreach ($ids as $i => $sid) {
            $update->execute([$i + 1, $sid]);
        }
    }
}
redirect($back);
