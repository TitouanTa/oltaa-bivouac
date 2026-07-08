<?php
require_once __DIR__ . '/../includes/db.php';
require_admin();
$db = get_db();

$id = isset($_GET['id']) ? (int)$_GET['id'] : null;

if ($id) {
    $s = $db->prepare("SELECT * FROM bivouacs WHERE id = ?");
    $s->execute([$id]);
    $bivouac = $s->fetch();
    $regs = $db->prepare("SELECT * FROM registrations WHERE bivouac_id = ? ORDER BY registered_at ASC");
    $regs->execute([$id]);
    $regs = $regs->fetchAll();
} else {
    $bivouac = null;
    $regs = $db->query("
        SELECT r.*, b.name as bivouac_name, b.date as bivouac_date
        FROM registrations r
        JOIN bivouacs b ON b.id = r.bivouac_id
        ORDER BY r.registered_at DESC
    ")->fetchAll();
}

$exp_labels = ['debutant' => 'Débutant', 'intermediaire' => 'Intermédiaire', 'experimente' => 'Expérimenté'];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Inscriptions — Admin</title>
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
<div class="admin-layout">
    <?php include __DIR__ . '/partials/sidebar.php'; ?>
    <main class="admin-main">
        <div class="admin-header">
            <h1>
                <?php if ($bivouac): ?>
                Inscriptions — <?= htmlspecialchars($bivouac['name']) ?>
                <?php else: ?>
                Toutes les inscriptions
                <?php endif; ?>
            </h1>
            <span style="color:var(--muted);font-size:.875rem;"><?= count($regs) ?> inscription<?= count($regs) > 1 ? 's' : '' ?></span>
        </div>

        <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <?php if (!$bivouac): ?><th>Bivouac</th><?php endif; ?>
                    <th>Prénom</th>
                    <th>Email (masqué)</th>
                    <th>Expérience</th>
                    <th>Message</th>
                    <th>Date d'inscription</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($regs as $r): ?>
            <tr>
                <?php if (!$bivouac): ?>
                <td><?= htmlspecialchars($r['bivouac_name']) ?><br><small style="color:var(--muted)"><?= format_date_fr($r['bivouac_date']) ?></small></td>
                <?php endif; ?>
                <td><strong><?= htmlspecialchars($r['firstname']) ?></strong></td>
                <td style="font-family:monospace;font-size:.8rem;color:var(--muted)"><?= htmlspecialchars($r['email_masked']) ?></td>
                <td><?= $exp_labels[$r['experience']] ?? $r['experience'] ?></td>
                <td style="color:var(--muted);font-size:.85rem;max-width:220px;"><?= $r['message'] ? htmlspecialchars(mb_strimwidth($r['message'], 0, 80, '…')) : '—' ?></td>
                <td style="font-size:.8rem;color:var(--muted)"><?= date('d/m/Y H:i', strtotime($r['registered_at'])) ?></td>
            </tr>
            <?php endforeach; ?>
            <?php if (empty($regs)): ?>
            <tr><td colspan="6" style="color:var(--muted);font-style:italic;">Aucune inscription.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
        </div>
    </main>
</div>
</body>
</html>
