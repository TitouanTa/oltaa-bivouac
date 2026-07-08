<?php
require_once __DIR__ . '/includes/db.php';
$db = get_db();

$slug = $_GET['slug'] ?? '';
$b = $db->prepare("SELECT * FROM bivouacs WHERE slug = ?");
$b->execute([$slug]);
$bivouac = $b->fetch();

if (!$bivouac) {
    http_response_code(404);
    die('<h1>Bivouac introuvable</h1>');
}

$reg_count = get_bivouac_count($bivouac['id']);
$full = $reg_count >= $bivouac['max_participants'];
$pct = $bivouac['max_participants'] > 0 ? round(($reg_count / $bivouac['max_participants']) * 100) : 0;

$photos = $db->prepare("SELECT * FROM photos WHERE bivouac_id = ? ORDER BY uploaded_at ASC");
$photos->execute([$bivouac['id']]);
$photos = $photos->fetchAll();

// Handle form submission
$success = false;
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $bivouac['status'] === 'open' && !$full) {
    $firstname = trim($_POST['firstname'] ?? '');
    $email     = trim($_POST['email'] ?? '');
    $experience = $_POST['experience'] ?? '';
    $message   = trim($_POST['message'] ?? '');

    if (!$firstname || !$email || !$experience) {
        $error = 'Merci de remplir tous les champs obligatoires.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Adresse email invalide.';
    } elseif (is_registered($bivouac['id'], $email)) {
        $error = 'Cette adresse email est déjà inscrite pour ce bivouac.';
    } else {
        $stmt = $db->prepare("
            INSERT INTO registrations (bivouac_id, firstname, email_hash, email_masked, experience, message)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $bivouac['id'],
            $firstname,
            hash_email($email),
            mask_email($email),
            $experience,
            $message,
        ]);
        $success = true;
        $reg_count++;
        $full = $reg_count >= $bivouac['max_participants'];
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($bivouac['name']) ?> — Bivouac</title>
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>

<nav>
    <div class="inner">
        <a href="/" class="nav-brand">Biv<span>.</span>ouac</a>
        <div class="nav-links">
            <a href="/">← Retour</a>
        </div>
    </div>
</nav>

<section class="bivouac-hero">
    <div class="container">
        <p class="eyebrow"><?= format_date_fr($bivouac['date']) ?><?php if ($bivouac['meeting_time']): ?> · <?= htmlspecialchars($bivouac['meeting_time']) ?><?php endif; ?></p>
        <h1><?= htmlspecialchars($bivouac['name']) ?></h1>
    </div>
</section>

<?php if ($bivouac['cover_image']): ?>
<div style="max-height:480px;overflow:hidden;">
    <img src="/assets/uploads/<?= htmlspecialchars($bivouac['cover_image']) ?>" alt="" style="width:100%;object-fit:cover;filter:brightness(.75);display:block;">
</div>
<?php endif; ?>

<div class="container">
    <div class="bivouac-stats">
        <?php if ($bivouac['km']): ?>
        <div class="stat">
            <div class="stat-value"><?= $bivouac['km'] ?></div>
            <div class="stat-label">Kilomètres</div>
        </div>
        <?php endif; ?>
        <?php if ($bivouac['elevation']): ?>
        <div class="stat">
            <div class="stat-value">+<?= $bivouac['elevation'] ?></div>
            <div class="stat-label">Dénivelé (m)</div>
        </div>
        <?php endif; ?>
        <div class="stat">
            <div class="stat-value"><?= $reg_count ?>/<?= $bivouac['max_participants'] ?></div>
            <div class="stat-label">Participants</div>
        </div>
        <div class="stat">
            <div class="card-status status-<?= $bivouac['status'] ?>" style="margin:0;padding:.5rem 0;">
                <span class="status-dot"></span>
                <?php
                    $labels = ['open' => 'Inscriptions ouvertes', 'done' => 'Terminé', 'cancelled' => 'Annulé'];
                    echo $labels[$bivouac['status']] ?? $bivouac['status'];
                ?>
            </div>
        </div>
    </div>

    <div class="detail-grid">
        <!-- LEFT: Content -->
        <div>
            <?php if ($bivouac['description']): ?>
            <div style="margin-bottom:2.5rem;">
                <p style="color:var(--text);font-size:1.05rem;line-height:1.8;"><?= nl2br(htmlspecialchars($bivouac['description'])) ?></p>
            </div>
            <?php endif; ?>

            <?php if ($bivouac['meeting_point']): ?>
            <div style="margin-bottom:2.5rem;padding:1.5rem;background:var(--bg2);border:1px solid var(--border);border-radius:var(--radius);">
                <p style="font-size:.7rem;letter-spacing:.12em;text-transform:uppercase;color:var(--muted);margin-bottom:.5rem;">Point de rendez-vous</p>
                <p style="color:var(--text);"><?= htmlspecialchars($bivouac['meeting_point']) ?></p>
                <?php if ($bivouac['meeting_time']): ?>
                <p style="color:var(--accent);font-family:var(--font-serif);font-size:1.25rem;margin-top:.5rem;"><?= htmlspecialchars($bivouac['meeting_time']) ?></p>
                <?php endif; ?>
                <p style="font-size:.8rem;color:var(--muted);margin-top:.75rem;">Les coordonnées GPS précises seront envoyées par mail 48h avant le départ.</p>
            </div>
            <?php endif; ?>

            <?php if ($bivouac['gpx_file']): ?>
            <div style="margin-bottom:2.5rem;">
                <p style="font-size:.7rem;letter-spacing:.12em;text-transform:uppercase;color:var(--muted);margin-bottom:.75rem;">Tracé GPX</p>
                <div class="gpx-map">
                    <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M3 7l6 6 4-4 8 5"/><circle cx="3" cy="7" r="1.5" fill="currentColor"/><circle cx="21" cy="15" r="1.5" fill="currentColor"/></svg>
                    <span>Tracé disponible</span>
                    <a href="/assets/gpx/<?= htmlspecialchars($bivouac['gpx_file']) ?>" download class="btn btn-outline btn-sm" style="margin-top:.5rem;">Télécharger le GPX</a>
                </div>
            </div>
            <?php endif; ?>

            <?php if (!empty($photos)): ?>
            <div>
                <p style="font-size:.7rem;letter-spacing:.12em;text-transform:uppercase;color:var(--muted);margin-bottom:.75rem;">Photos du bivouac</p>
                <div class="gallery">
                    <?php foreach ($photos as $photo): ?>
                    <img src="/assets/uploads/<?= htmlspecialchars($photo['filename']) ?>"
                         alt="<?= htmlspecialchars($photo['caption'] ?? '') ?>"
                         loading="lazy"
                         onclick="openLightbox(this.src)">
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>
        </div>

        <!-- RIGHT: Registration -->
        <div>
            <?php if ($bivouac['status'] !== 'open'): ?>
            <div class="reg-box">
                <h3><?= $bivouac['status'] === 'done' ? 'Bivouac terminé' : 'Inscriptions fermées' ?></h3>
                <p class="reg-box-sub">Ce bivouac n'accepte plus d'inscriptions.</p>
                <a href="/" class="btn btn-outline" style="width:100%;justify-content:center;">Voir les prochains treks</a>
            </div>

            <?php elseif ($success): ?>
            <div class="reg-box" style="text-align:center;">
                <div style="font-size:2.5rem;margin-bottom:1rem;">🏕</div>
                <h3>Tu es inscrit·e !</h3>
                <p class="reg-box-sub" style="margin-top:.5rem;">On t'enverra les infos de départ 48h avant. Prépare ton sac.</p>
                <a href="/" class="btn btn-ghost btn-sm" style="margin-top:1rem;">← Retour à l'accueil</a>
            </div>

            <?php elseif ($full): ?>
            <div class="reg-box">
                <div class="reg-full">
                    <p style="font-size:1.5rem;margin-bottom:.5rem;">Complet</p>
                    <p style="color:var(--muted);font-size:.875rem;">Ce bivouac affiche complet. Surveille les prochains !</p>
                </div>
            </div>

            <?php else: ?>
            <div class="reg-box">
                <h3>Je m'inscris</h3>
                <p class="reg-box-sub"><?= $bivouac['max_participants'] - $reg_count ?> place<?= ($bivouac['max_participants'] - $reg_count) > 1 ? 's' : '' ?> restante<?= ($bivouac['max_participants'] - $reg_count) > 1 ? 's' : '' ?>.</p>

                <?php if ($error): ?>
                <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
                <?php endif; ?>

                <form method="POST">
                    <div class="form-group">
                        <label>Prénom *</label>
                        <input type="text" name="firstname" required placeholder="Alex" value="<?= htmlspecialchars($_POST['firstname'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label>Email *</label>
                        <input type="email" name="email" required placeholder="toi@mail.com">
                        <small style="color:var(--muted);font-size:.75rem;display:block;margin-top:.35rem;">Utilisé uniquement pour t'envoyer les infos de départ.</small>
                    </div>
                    <div class="form-group">
                        <label>Expérience randonnée *</label>
                        <select name="experience" required>
                            <option value="" disabled selected>Choisir…</option>
                            <option value="debutant">Débutant·e — quelques sorties</option>
                            <option value="intermediaire">Intermédiaire — habitué·e des sentiers</option>
                            <option value="experimente">Expérimenté·e — bivouac & longues distances</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Message (optionnel)</label>
                        <textarea name="message" placeholder="Une remarque, une question…"><?= htmlspecialchars($_POST['message'] ?? '') ?></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;">Confirmer mon inscription</button>
                </form>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<footer>
    <div class="inner">
        <span class="footer-brand">Biv<span style="color:var(--accent)">.</span>ouac</span>
        <a href="/">← Tous les treks</a>
    </div>
</footer>

<!-- Lightbox -->
<div class="lightbox" id="lightbox" onclick="closeLightbox()">
    <button class="lightbox-close" onclick="closeLightbox()">✕</button>
    <img id="lightbox-img" src="" alt="">
</div>

<script>
function openLightbox(src) {
    document.getElementById('lightbox-img').src = src;
    document.getElementById('lightbox').classList.add('open');
}
function closeLightbox() {
    document.getElementById('lightbox').classList.remove('open');
}
document.addEventListener('keydown', e => { if (e.key === 'Escape') closeLightbox(); });
</script>

</body>
</html>
