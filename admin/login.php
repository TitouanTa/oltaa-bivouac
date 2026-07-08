<?php
require_once __DIR__ . '/../includes/db.php';
if (session_status() === PHP_SESSION_NONE) session_start();

if (is_admin()) {
    header('Location: /admin/');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pw = $_POST['password'] ?? '';
    // Check against hash defined in db.php — change ADMIN_PASSWORD_HASH there
    // For flexibility, store the real hash in a file outside web root or env var
    $stored = file_exists(__DIR__ . '/../data/admin_hash.txt')
        ? trim(file_get_contents(__DIR__ . '/../data/admin_hash.txt'))
        : ADMIN_PASSWORD_HASH;

    if (password_verify($pw, $stored)) {
        $_SESSION[ADMIN_SESSION_KEY] = true;
        header('Location: /admin/');
        exit;
    }
    $error = 'Mot de passe incorrect.';
    sleep(1);
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin — Bivouac</title>
    <link rel="stylesheet" href="/assets/css/style.css">
    <style>
        body { display:flex; align-items:center; justify-content:center; min-height:100vh; }
        .login-box { width:360px; }
        .login-box h2 { margin-bottom:2rem; }
    </style>
</head>
<body>
<div class="login-box">
    <p style="font-size:.7rem;letter-spacing:.2em;text-transform:uppercase;color:var(--muted);margin-bottom:.75rem;">Administration</p>
    <h2>Connexion</h2>
    <?php if ($error): ?>
    <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    <form method="POST">
        <div class="form-group">
            <label>Mot de passe</label>
            <input type="password" name="password" autofocus required>
        </div>
        <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;">Entrer</button>
    </form>
</div>
</body>
</html>
