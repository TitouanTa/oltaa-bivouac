<?php
require_once __DIR__ . '/includes/db.php';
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
    <title>Bivouac — Partir avec des inconnus</title>
    <meta name="description" content="Des treks en bivouac organisés pour des inconnus. Un point GPS, une date, une aventure.">
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>

<nav>
    <div class="inner">
        <a href="/" class="nav-brand">Biv<span>.</span>ouac</a>
        <div class="nav-links">
            <a href="/">Treks</a>
            <a href="#manifeste">Manifeste</a>
            <a href="#contact">Contact</a>
        </div>
    </div>
</nav>

<section class="hero">
    <div class="container">
        <p class="hero-eyebrow">Bivouac & Rencontres</p>
        <h1>Partir avec<br><em>des inconnus.</em></h1>
        <p class="hero-lead">Un point GPS, une date, un groupe limité. Des gens que tu ne connais pas, une montagne, du silence. C'est tout ce qu'il faut.</p>
        <div class="hero-cta">
            <a href="#bivouacs" class="btn btn-primary">Voir les treks</a>
            <a href="#manifeste" class="btn btn-outline">Notre approche</a>
        </div>
    </div>
</section>

<section class="section" id="bivouacs">
    <div class="container">
        <div class="section-header">
            <p class="eyebrow">Prochains départs</p>
            <h2>Les bivouacs</h2>
        </div>

        <?php if (empty($bivouacs)): ?>
            <p style="color:var(--muted); font-style:italic;">Aucun bivouac pour l'instant. Revenez bientôt !</p>
        <?php else: ?>
        <div class="bivouacs-grid">
            <?php foreach ($bivouacs as $b): ?>
            <?php
                $pct = $b['max_participants'] > 0 ? round(($b['reg_count'] / $b['max_participants']) * 100) : 0;
                $full = $b['reg_count'] >= $b['max_participants'];
            ?>
            <a href="/bivouac.php?slug=<?= urlencode($b['slug']) ?>" style="text-decoration:none;color:inherit;">
                <div class="card">
                    <?php if ($b['cover_image']): ?>
                    <img src="/assets/uploads/<?= htmlspecialchars($b['cover_image']) ?>" alt="" class="card-cover">
                    <?php endif; ?>

                    <div class="card-status status-<?= $b['status'] ?>">
                        <span class="status-dot"></span>
                        <?php
                            $labels = ['open' => 'Inscriptions ouvertes', 'done' => 'Terminé', 'cancelled' => 'Annulé'];
                            echo $labels[$b['status']] ?? $b['status'];
                        ?>
                    </div>

                    <h3><?= htmlspecialchars($b['name']) ?></h3>
                    <p class="card-date"><?= format_date_fr($b['date']) ?></p>

                    <div class="card-meta">
                        <?php if ($b['km']): ?><span>📍 <?= $b['km'] ?> km</span><?php endif; ?>
                        <?php if ($b['elevation']): ?><span>⛰ +<?= $b['elevation'] ?>m</span><?php endif; ?>
                        <span>👥 <?= $b['reg_count'] ?>/<?= $b['max_participants'] ?></span>
                    </div>

                    <?php if ($b['status'] === 'open'): ?>
                    <div class="card-bar">
                        <div class="card-bar-fill" style="width:<?= $pct ?>%"></div>
                    </div>
                    <p class="card-bar-label">
                        <?php if ($full): ?>Complet<?php else: ?><?= $b['max_participants'] - $b['reg_count'] ?> place<?= ($b['max_participants'] - $b['reg_count']) > 1 ? 's' : '' ?> restante<?= ($b['max_participants'] - $b['reg_count']) > 1 ? 's' : '' ?><?php endif; ?>
                    </p>
                    <?php endif; ?>

                    <span class="card-link">Voir le trek</span>
                </div>
            </a>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
</section>

<section class="manifesto" id="manifeste">
    <div class="container--narrow">
        <p class="manifesto-text">
            On ne choisit pas ses compagnons de route. On reçoit un point GPS, une heure, une date.
            On arrive. Des visages inconnus. Un sac sur le dos.
            Et puis on marche. On cherche l'eau ensemble. On plante les tentes à la tombée du jour.
            On mange au-dessus de la vallée.
            <em>Les meilleures conversations naissent dans les endroits sans réseau.</em>
        </p>
    </div>
</section>

<section class="section" id="contact">
    <div class="container--narrow">
        <div class="section-header">
            <p class="eyebrow">Une question ?</p>
            <h2>Contact</h2>
        </div>
        <p style="color:var(--muted);">Retrouvez-nous sur Instagram ou envoyez un mail à <a href="mailto:hello@bivouac.fr">hello@bivouac.fr</a>.</p>
    </div>
</section>

<footer>
    <div class="inner">
        <span class="footer-brand">Biv<span style="color:var(--accent)">.</span>ouac</span>
        <span><?= date('Y') ?> — Tous droits réservés</span>
    </div>
</footer>

</body>
</html>
