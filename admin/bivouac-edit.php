<?php
require_once __DIR__ . '/../includes/db.php';
require_admin();
$db = get_db();

$id = isset($_GET['id']) ? (int)$_GET['id'] : null;
$bivouac = null;
if ($id) {
    $s = $db->prepare("SELECT * FROM bivouacs WHERE id = ?");
    $s->execute([$id]);
    $bivouac = $s->fetch();
    if (!$bivouac) { header('Location: /admin/'); exit; }
}

$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name        = trim($_POST['name'] ?? '');
    $date        = trim($_POST['date'] ?? '');
    $km          = trim($_POST['km'] ?? '');
    $elevation   = trim($_POST['elevation'] ?? '');
    $max         = (int)($_POST['max_participants'] ?? 10);
    $description = trim($_POST['description'] ?? '');
    $status      = $_POST['status'] ?? 'open';
    $meeting     = trim($_POST['meeting_point'] ?? '');
    $time        = trim($_POST['meeting_time'] ?? '');

    if (!$name) $errors[] = 'Le nom est obligatoire.';
    if (!$date) $errors[] = 'La date est obligatoire.';

    $slug = slugify($name) . '-' . date('Y', strtotime($date));

    // Handle cover image upload
    $cover = $bivouac['cover_image'] ?? null;
    if (!empty($_FILES['cover_image']['name'])) {
        $ext = strtolower(pathinfo($_FILES['cover_image']['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ['jpg','jpeg','png','webp'])) {
            $errors[] = 'Format image non supporté (jpg, png, webp).';
        } else {
            $fname = 'cover_' . uniqid() . '.' . $ext;
            move_uploaded_file($_FILES['cover_image']['tmp_name'], __DIR__ . '/../assets/uploads/' . $fname);
            $cover = $fname;
        }
    }

    // Handle GPX upload
    $gpx = $bivouac['gpx_file'] ?? null;
    if (!empty($_FILES['gpx_file']['name'])) {
        $ext = strtolower(pathinfo($_FILES['gpx_file']['name'], PATHINFO_EXTENSION));
        if ($ext !== 'gpx') {
            $errors[] = 'Fichier GPX invalide.';
        } else {
            $fname = 'track_' . uniqid() . '.gpx';
            move_uploaded_file($_FILES['gpx_file']['tmp_name'], __DIR__ . '/../assets/gpx/' . $fname);
            $gpx = $fname;
        }
    }

    if (empty($errors)) {
        if ($id) {
            $stmt = $db->prepare("
                UPDATE bivouacs SET
                    name=?, slug=?, date=?, km=?, elevation=?, max_participants=?,
                    description=?, status=?, meeting_point=?, meeting_time=?,
                    cover_image=?, gpx_file=?
                WHERE id=?
            ");
            $stmt->execute([$name, $slug, $date, $km ?: null, $elevation ?: null, $max, $description, $status, $meeting, $time, $cover, $gpx, $id]);
        } else {
            $stmt = $db->prepare("
                INSERT INTO bivouacs (name, slug, date, km, elevation, max_participants, description, status, meeting_point, meeting_time, cover_image, gpx_file)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([$name, $slug, $date, $km ?: null, $elevation ?: null, $max, $description, $status, $meeting, $time, $cover, $gpx]);
            $id = (int)$db->lastInsertId();
        }
        $success = true;
        $s = $db->prepare("SELECT * FROM bivouacs WHERE id = ?");
        $s->execute([$id]);
        $bivouac = $s->fetch();
    }
}

$v = fn($k) => htmlspecialchars($bivouac[$k] ?? ($_POST[$k] ?? ''));
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $id ? 'Modifier' : 'Nouveau' ?> bivouac — Admin</title>
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
<div class="admin-layout">
    <?php include __DIR__ . '/partials/sidebar.php'; ?>
    <main class="admin-main">
        <div class="admin-header">
            <h1><?= $id ? 'Modifier le bivouac' : 'Nouveau bivouac' ?></h1>
            <?php if ($id): ?>
            <div style="display:flex;gap:.75rem;">
                <a href="/bivouac.php?slug=<?= urlencode($bivouac['slug']) ?>" class="btn btn-outline btn-sm" target="_blank">↗ Voir la page</a>
                <a href="/admin/photos.php?id=<?= $id ?>" class="btn btn-outline btn-sm">Photos</a>
                <a href="/admin/bivouac-delete.php?id=<?= $id ?>" class="btn btn-danger btn-sm" onclick="return confirm('Supprimer ce bivouac ?')">Supprimer</a>
            </div>
            <?php endif; ?>
        </div>

        <?php if ($success): ?>
        <div class="alert alert-success">Bivouac sauvegardé avec succès.</div>
        <?php endif; ?>
        <?php foreach ($errors as $e): ?>
        <div class="alert alert-error"><?= htmlspecialchars($e) ?></div>
        <?php endforeach; ?>

        <form method="POST" enctype="multipart/form-data" style="max-width:700px;">
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem;">
                <div class="form-group" style="grid-column:1/-1;">
                    <label>Nom du trek *</label>
                    <input type="text" name="name" required value="<?= $v('name') ?>" placeholder="Col de la Vanoise">
                </div>
                <div class="form-group">
                    <label>Date *</label>
                    <input type="date" name="date" required value="<?= $v('date') ?>">
                </div>
                <div class="form-group">
                    <label>Statut</label>
                    <select name="status">
                        <option value="open" <?= ($bivouac['status'] ?? 'open') === 'open' ? 'selected' : '' ?>>Ouvert</option>
                        <option value="done" <?= ($bivouac['status'] ?? '') === 'done' ? 'selected' : '' ?>>Terminé</option>
                        <option value="cancelled" <?= ($bivouac['status'] ?? '') === 'cancelled' ? 'selected' : '' ?>>Annulé</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Distance (km)</label>
                    <input type="number" name="km" step="0.1" value="<?= $v('km') ?>" placeholder="18">
                </div>
                <div class="form-group">
                    <label>Dénivelé (m)</label>
                    <input type="number" name="elevation" value="<?= $v('elevation') ?>" placeholder="1200">
                </div>
                <div class="form-group" style="grid-column:1/-1;">
                    <label>Nombre max de participants</label>
                    <input type="number" name="max_participants" min="1" max="50" value="<?= $v('max_participants') ?: 10 ?>">
                </div>
                <div class="form-group" style="grid-column:1/-1;">
                    <label>Description</label>
                    <textarea name="description" rows="5" placeholder="Décris le trek, le paysage, l'ambiance attendue…"><?= $v('description') ?></textarea>
                </div>
                <div class="form-group">
                    <label>Point de rendez-vous (indicatif)</label>
                    <input type="text" name="meeting_point" value="<?= $v('meeting_point') ?>" placeholder="Parking du Col, Modane">
                </div>
                <div class="form-group">
                    <label>Heure de départ</label>
                    <input type="text" name="meeting_time" value="<?= $v('meeting_time') ?>" placeholder="06h00">
                </div>
                <div class="form-group" style="grid-column:1/-1;">
                    <label>Photo de couverture</label>
                    <?php if (!empty($bivouac['cover_image'])): ?>
                    <img src="/assets/uploads/<?= htmlspecialchars($bivouac['cover_image']) ?>" style="width:100%;max-height:200px;object-fit:cover;margin-bottom:.75rem;border-radius:var(--radius);">
                    <?php endif; ?>
                    <input type="file" name="cover_image" accept="image/jpeg,image/png,image/webp" style="color:var(--text);">
                </div>
                <div class="form-group" style="grid-column:1/-1;">
                    <label>Fichier GPX</label>
                    <?php if (!empty($bivouac['gpx_file'])): ?>
                    <p style="color:var(--accent);font-size:.875rem;margin-bottom:.5rem;">✓ <?= htmlspecialchars($bivouac['gpx_file']) ?></p>
                    <?php endif; ?>
                    <input type="file" name="gpx_file" accept=".gpx" style="color:var(--text);">
                </div>
            </div>

            <div style="display:flex;gap:1rem;margin-top:1.5rem;">
                <button type="submit" class="btn btn-primary">Sauvegarder</button>
                <a href="/admin/" class="btn btn-ghost">Annuler</a>
            </div>
        </form>
    </main>
</div>
</body>
</html>
