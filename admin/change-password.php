<?php
require_once __DIR__ . '/../includes/db.php';
require_admin();

$success = false;
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $current = $_POST['current'] ?? '';
    $new1    = $_POST['new1'] ?? '';
    $new2    = $_POST['new2'] ?? '';

    $stored = file_exists(__DIR__ . '/../data/admin_hash.txt')
        ? trim(file_get_contents(__DIR__ . '/../data/admin_hash.txt'))
        : ADMIN_PASSWORD_HASH;

    if (!password_verify($current, $stored)) {
        $error = 'Mot de passe actuel incorrect.';
    } elseif (strlen($new1) < 8) {
        $error = 'Le nouveau mot de passe doit faire au moins 8 caractères.';
    } elseif ($new1 !== $new2) {
        $error = 'Les deux mots de passe ne correspondent pas.';
    } else {
        $hash = password_hash($new1, PASSWORD_DEFAULT);
        file_put_contents(__DIR__ . '/../data/admin_hash.txt', $hash);
        $success = true;
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Mot de passe — Admin</title>
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
<div class="admin-layout">
    <?php include __DIR__ . '/partials/sidebar.php'; ?>
    <main class="admin-main">
        <div class="admin-header"><h1>Changer le mot de passe</h1></div>

        <?php if ($success): ?>
        <div class="alert alert-success">Mot de passe mis à jour.</div>
        <?php endif; ?>
        <?php if ($error): ?>
        <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST" style="max-width:400px;">
            <div class="form-group">
                <label>Mot de passe actuel</label>
                <input type="password" name="current" required>
            </div>
            <div class="form-group">
                <label>Nouveau mot de passe</label>
                <input type="password" name="new1" required minlength="8">
            </div>
            <div class="form-group">
                <label>Confirmer</label>
                <input type="password" name="new2" required minlength="8">
            </div>
            <button type="submit" class="btn btn-primary">Enregistrer</button>
        </form>
        <p style="color:var(--muted);font-size:.8rem;margin-top:1.5rem;">Mot de passe par défaut : <code style="background:var(--bg3);padding:.1rem .4rem;">changeme2024</code> — À changer immédiatement.</p>
    </main>
</div>
</body>
</html>
