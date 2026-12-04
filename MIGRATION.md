# Migration mono-site → multi-sites

Ce dépôt est passé d'un générateur de blog mono-site à un générateur
de **sites statiques multi-sites**. Le comportement du blog existant
(basile-malin.fr) est inchangé.

## Nouvelle structure

```
build.php                  moteur commun (génération, templates, images)
sites/
├── blog/                  le blog existant
│   ├── config.php         ancien $CONFIG, sous forme de tableau retourné
│   ├── content/           vos articles .md (inchangés)
│   ├── assets/            vos images (inchangées)
│   └── dist/              généré ici
└── embase64/              le vitrine Embase64 (nouveau)
    ├── config.php
    ├── content/pages/     accueil, services, tarifs, realisations, contact
    ├── assets/            favicon à déposer ici (favicon.png ou .jpg)
    └── dist/              généré ici
```

## Étapes locales (une seule fois)

1. Remplacer le `build.php` par la nouvelle version, ajouter le
   dossier `sites/` fourni, puis déplacer vos contenus :

   ```bash
   mkdir -p sites/blog
   git mv content sites/blog/content
   git mv assets  sites/blog/assets
   ```

2. Le `dist/` à la racine n'est plus utilisé : chacun des sites
   génère dans `sites/<nom>/dist/`. Ajuster le `.gitignore` si besoin.

## Utilisation

```bash
php build.php              # tous les sites
php build.php blog         # uniquement le blog
php build.php embase64     # uniquement le vitrine
```

## Déploiement (un vhost par domaine)

```bash
rsync -rav --delete sites/blog/dist/     user@serveur:/var/www/blog/
rsync -rav --delete sites/embase64/dist/ user@serveur:/var/www/embase64/
```

## Nouveautés utilisables par n'importe quel site (config.php)

- `'menu'` : liste d'entrées, internes (`['label' =>, 'slug' =>]`)
  ou externes (`['label' =>, 'href' =>, 'external' => true]`)
- `'theme'` : palette du site
  (`accent`, `accent_dark`, `ink`, `bg`, `muted`)
- `'show_sidebar' => false` : masque la colonne articles (vitrine)
- `'editor_status'` : statut de l'éditeur dans les mentions légales
  (professionnel pour une entreprise)
- `'brand_html'` / `'brand_alt'` : marque affichée dans l'en-tête
- `'jsonld'` : données structurées optionnelles injectées sur toutes
  les pages
- `'schema_type'` : type schema.org de la page d'accueil vitrine
  (`ProfessionalService`, `Organization`,…)

## Pages statiques (nouveauté)

Tout `.md` placé dans `sites/<nom>/content/pages/` devient une page
du site : `dist/<slug>/`. Frontmatter minimal :

```
---
title: Services
description: …
---
```

La page de slug `accueil` devient la page d'index. C'est le mécanisme
du vitrine Embase64 : le générateur de blog devient un générateur de
sites, sans ajouter une seule dépendance.

## Vérifications faites avant livraison

- Syntaxe PHP validée (parse complet) sur build.php et les deux
  config.php
- À vérifier localement au premier lancement :
  `php build.php blog` doit produire une sortie identique au site
  actuel (même articles, même pages, même sitemap)
