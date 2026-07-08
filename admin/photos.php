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

$errors = [];
$success = '';

// Handle photo upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['photos'])) {
    $files = $_FILES['photos'];
    $count = count($files['name']);
    $uploaded = 0;
    for ($i = 0; $i < $count; $i++) {
        if ($files['error'][$i] !== UPLOAD_ERR_OK) continue;
        $ext = strtolower(pathinfo($files['name'][$i], PATHINFO_EXTENSION));
        if (!in_array($ext, ['jpg','jpeg','png','webp'])) continue;
        $fname = 'photo_' . $id . '_' . uniqid() . '.' . $ext;
        $dest = __DIR__ . '/../assets/uploads/' . $fname;
        if (move_uploaded_file($files['tmp_name'][$i], $dest)) {
            $caption = trim($_POST['captions'][$i] ?? '');
            $ins = $db->prepare("INSERT INTO photos (bivouac_id, filename, caption) VALUES (?, ?, ?)");
            $ins->execute([$id, $fname, $caption]);
            $uploaded++;
        }
    }
    if ($uploaded > 0) $success = "$uploaded photo(s) ajoutée(s).";
}

// Handle photo delete
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_photo'])) {
    $pid = (int)$_POST['delete_photo'];
    $ph = $db->prepare("SELECT * FROM photos WHERE id = ? AND bivouac_id = ?");
    $ph->execute([$pid, $id]);
    $photo = $ph->fetch();
    if ($photo) {
        @unlink(__DIR__ . '/../assets/uploads/' . $photo['filename']);
        $db->prepare("DELETE FROM photos WHERE id = ?")->execute([$pid]);
        $success = 'Photo supprimée.';
    }
}

$photos = $db->prepare("SELECT * FROM photos WHERE bivouac_id = ? ORDER BY uploaded_at ASC");
$photos->execute([$id]);
$photos = $photos->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Photos — <?= htmlspecialchars($bivouac['name']) ?></title>
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
<div class="admin-layout">
    <?php include __DIR__ . '/partials/sidebar.php'; ?>
    <main class="admin-main">
        <div class="admin-header">
            <div>
                <a href="/admin/" style="font-size:.8rem;color:var(--muted);">← Bivouacs</a>
                <h1 style="margin-top:.25rem;">Photos — <?= htmlspecialchars($bivouac['name']) ?></h1>
            </div>
        </div>

        <?php if ($success): ?>
        <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>

        <!-- Upload form -->
        <div style="background:var(--bg2);border:1px solid var(--border);padding:1.5rem;border-radius:var(--radius);margin-bottom:2rem;">
            <h3 style="margin-bottom:1rem;">Ajouter des photos</h3>
            <form method="POST" enctype="multipart/form-data" id="upload-form">
                <div class="form-group">
                    <label>Fichiers (jpg, png, webp — plusieurs autorisés)</label>
                    <input type="file" name="photos[]" accept="image/jpeg,image/png,image/webp" multiple required style="color:var(--text);" id="file-input">
                </div>
                <div id="captions-area"></div>
                <button type="submit" class="btn btn-primary">Uploader</button>
            </form>
        </div>

        <!-- Existing photos -->
        <?php if (!empty($photos)): ?>
        <h3 style="margin-bottom:1rem;"><?= count($photos) ?> photo<?= count($photos) > 1 ? 's' : '' ?></h3>
        <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(200px,1fr));gap:1rem;">
            <?php foreach ($photos as $p): ?>
            <div style="background:var(--bg2);border:1px solid var(--border);border-radius:var(--radius);overflow:hidden;">
                <img src="/assets/uploads/<?= htmlspecialchars($p['filename']) ?>" style="width:100%;aspect-ratio:4/3;object-fit:cover;display:block;">
                <div style="padding:.75rem;font-size:.8rem;">
                    <?php if ($p['caption']): ?>
                    <p style="color:var(--muted);margin-bottom:.5rem;"><?= htmlspecialchars($p['caption']) ?></p>
                    <?php endif; ?>
                    <form method="POST" onsubmit="return confirm('Supprimer cette photo ?')">
                        <input type="hidden" name="delete_photo" value="<?= $p['id'] ?>">
                        <button type="submit" class="btn btn-danger btn-sm">Supprimer</button>
                    </form>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php else: ?>
        <p style="color:var(--muted);font-style:italic;">Aucune photo encore.</p>
        <?php endif; ?>
    </main>
</div>

<script>
document.getElementById('file-input').addEventListener('change', function() {
    const area = document.getElementById('captions-area');
    area.innerHTML = '';
    Array.from(this.files).forEach((f, i) => {
        area.innerHTML += `
            <div class="form-group">
                <label>Légende — ${f.name}</label>
                <input type="text" name="captions[]" placeholder="Optionnel…">
            </div>`;
    });
});
</script>
</body>
</html>
