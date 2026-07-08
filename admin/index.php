<?php
require_once __DIR__ . '/../includes/db.php';
require_admin();
$db = get_db();

$bivouacs = $db->query("
    SELECT b.*, 
        (SELECT COUNT(*) FROM registrations r WHERE r.bivouac_id = b.id) as reg_count
    FROM bivouacs b 
    ORDER BY b.date DESC
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin — Bivouacs</title>
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
<div class="admin-layout">
    <?php include __DIR__ . '/partials/sidebar.php'; ?>
    <main class="admin-main">
        <div class="admin-header">
            <h1>Bivouacs</h1>
            <a href="/admin/bivouac-edit.php" class="btn btn-primary btn-sm">+ Nouveau bivouac</a>
        </div>

        <?php if (isset($_GET['deleted'])): ?>
        <div class="alert alert-success">Bivouac supprimé.</div>
        <?php endif; ?>

        <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Nom</th>
                    <th>Date</th>
                    <th>Statut</th>
                    <th>Inscrits</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($bivouacs as $b): ?>
            <tr>
                <td><strong><?= htmlspecialchars($b['name']) ?></strong></td>
                <td><?= format_date_fr($b['date']) ?></td>
                <td>
                    <span class="badge badge-<?= $b['status'] ?>">
                        <?php $labels = ['open'=>'Ouvert','done'=>'Terminé','cancelled'=>'Annulé']; echo $labels[$b['status']] ?? $b['status']; ?>
                    </span>
                </td>
                <td><?= $b['reg_count'] ?>/<?= $b['max_participants'] ?></td>
                <td style="display:flex;gap:.5rem;flex-wrap:wrap;">
                    <a href="/admin/bivouac-edit.php?id=<?= $b['id'] ?>" class="btn btn-outline btn-sm">Modifier</a>
                    <a href="/admin/registrations.php?id=<?= $b['id'] ?>" class="btn btn-ghost btn-sm">Inscrits</a>
                    <a href="/admin/photos.php?id=<?= $b['id'] ?>" class="btn btn-ghost btn-sm">Photos</a>
                    <a href="/bivouac.php?slug=<?= urlencode($b['slug']) ?>" class="btn btn-ghost btn-sm" target="_blank">↗ Voir</a>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php if (empty($bivouacs)): ?>
            <tr><td colspan="5" style="color:var(--muted);font-style:italic;">Aucun bivouac. Créez le premier !</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
        </div>
    </main>
</div>
</body>
</html>
