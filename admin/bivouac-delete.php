<?php
require_once __DIR__ . '/../includes/db.php';
require_admin();
$db = get_db();

$id = isset($_GET['id']) ? (int)$_GET['id'] : null;
if (!$id) { header('Location: /admin/'); exit; }

$s = $db->prepare("SELECT * FROM bivouacs WHERE id = ?");
$s->execute([$id]);
$bivouac = $s->fetch();
if (!$bivouac) { header('Location: /admin/'); exit; }

// Delete associated photos files
$photos = $db->prepare("SELECT * FROM photos WHERE bivouac_id = ?");
$photos->execute([$id]);
foreach ($photos->fetchAll() as $p) {
    @unlink(__DIR__ . '/../assets/uploads/' . $p['filename']);
}

// Delete cover
if ($bivouac['cover_image']) @unlink(__DIR__ . '/../assets/uploads/' . $bivouac['cover_image']);
if ($bivouac['gpx_file']) @unlink(__DIR__ . '/../assets/gpx/' . $bivouac['gpx_file']);

$db->prepare("DELETE FROM photos WHERE bivouac_id = ?")->execute([$id]);
$db->prepare("DELETE FROM registrations WHERE bivouac_id = ?")->execute([$id]);
$db->prepare("DELETE FROM bivouacs WHERE id = ?")->execute([$id]);

header('Location: /admin/?deleted=1');
exit;
