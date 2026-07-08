# Bivouac — Installation & Configuration

## Structure
```
www/
├── index.php              ← Page d'accueil (liste des bivouacs)
├── bivouac.php            ← Page détail + formulaire d'inscription
├── .htaccess
├── admin/
│   ├── index.php          ← Dashboard admin (liste)
│   ├── login.php          ← Connexion admin
│   ├── logout.php
│   ├── bivouac-edit.php   ← Créer / modifier un bivouac
│   ├── bivouac-delete.php
│   ├── photos.php         ← Upload photos par bivouac
│   ├── registrations.php  ← Liste des inscrits
│   ├── change-password.php
│   └── partials/
│       └── sidebar.php
├── assets/
│   ├── css/style.css
│   ├── uploads/           ← Photos et covers (chmod 775)
│   └── gpx/               ← Fichiers GPX (chmod 775)
├── includes/
│   └── db.php             ← Fonctions & init base de données
└── data/                  ← Base SQLite (chmod 775, hors web idéalement)
    └── bivouac.db         ← Créé automatiquement au 1er chargement
```

## Prérequis OVH
- PHP 8.0+ avec extensions : `pdo`, `pdo_sqlite`, `intl`
- Module Apache `mod_rewrite` activé

## Installation

### 1. Uploader les fichiers
Copier tout le contenu dans `www/` (ou votre dossier web configuré pour `bivouac.oltaa-196.fr`).

### 2. Permissions
```bash
chmod 775 assets/uploads/
chmod 775 assets/gpx/
chmod 775 data/
```

### 3. Premier accès
Ouvrir `https://bivouac.oltaa-196.fr/` dans le navigateur.
La base de données SQLite est créée automatiquement.

### 4. Changer le mot de passe admin (OBLIGATOIRE)
- Accéder à `https://bivouac.oltaa-196.fr/admin/login.php`
- Mot de passe par défaut : **changeme2024**
- Aller dans **Mot de passe** et en choisir un robuste immédiatement.

## Utilisation

### Créer un bivouac
1. Aller sur `/admin/` → **Nouveau trek**
2. Remplir nom, date, description, max participants
3. Uploader une photo de couverture et le fichier GPX (optionnel)
4. Sauvegarder → Le bivouac apparaît sur la page d'accueil avec le formulaire d'inscription

### Clôturer un bivouac
Modifier le bivouac → changer le statut en **Terminé** → la page affiche les photos et masque le formulaire.

### Consulter les inscrits
`/admin/` → cliquer sur **Inscrits** à côté d'un bivouac.
Les emails sont stockés uniquement sous forme de hash SHA-256 + version masquée (j***@gmail.com).

## Sécurité & RGPD
- Aucun email en clair n'est stocké
- Le dossier `data/` est protégé par `.htaccess`
- Sessions PHP standard pour l'admin
- Envisager de déplacer `data/` hors du document root si OVH le permet

## Personnalisation rapide
- **Couleurs** : modifier les variables CSS dans `assets/css/style.css` (section `:root`)
- **Logo/Nom** : chercher `Biv<span>.</span>ouac` dans les fichiers PHP
- **Email de contact** : chercher `hello@bivouac.fr`
- **Mot de passe par défaut** : `ADMIN_PASSWORD_HASH` dans `includes/db.php` (ou via le panel admin)
