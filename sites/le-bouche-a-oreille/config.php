<?php
return [
    'site_name'   => 'Le Bouche à Oreille',
    'site_url'    => 'https://www.lebouche-a-oreille.fr',
    'author'      => 'Le Bouche à Oreille — Charles Fougères',
    'host_name' => 'Basile Malin — serveur privé',
    'favicon'     => 'logo.svg',
    'email'       => 'fougerescharles@gmail.com',
    'description' => 'Traiteur d\'amuse-bouches sucrés et salés à Vitré, Laval, Port-Brillet, Argentré et Étrées : apéro dinatoire, réception, mariage, séminaire, communion.',
    'home_title'  => 'Traiteur amuse-bouches à Vitré et Laval — Le Bouche à Oreille',
    'phone'     => '06 45 34 78 12',
    'phone_tel' => '+33645347812',
    'google_place_id' => 'ChIJu--ly-AoCUgRgBrJamD41QI',
    'review_url'      => 'https://search.google.com/local/writereview?placeid=ChIJu--ly-AoCUgRgBrJamD41QI',

    // Palette officielle du logo (clé 'theme' du builder)
    'theme' => [
        'accent'      => '#EE4159',  // rouge du logo (accents, boutons, liens)
        'accent_dark' => '#C2132F',  // rouge foncé : survols/actifs
        'ink'         => '#58595A',  // gris du logo : textes et titres
        'bg'          => '#FEFEFE',  // blanc du logo : fond des pages
        'muted'       => '#757677',  // gris clair : textes secondaires
    ],

    'brand_html' => 'Le Bouche à <span>Oreille</span>',

    'hero' => [
        'title_html' => 'Vos événements, <em>petits plats et grands moments</em>',
        'subtitle'    => '...votre sous-titre actuel...',
        'cta2'        => ['label' => 'Composer ma commande', 'href' => '/commander/'],
        'slides' => [
            ['image' => 'hero.webp', 'alt' => 'Plateau de dégustation : amuse-bouches sucrés et salés, verrines et brochettes'],
        ],
    ],

    'menu' => [
        ['label' => 'Accueil',       'slug' => ''],
        ['label' => 'Notre histoire', 'slug' => 'notre-histoire'],
        ['label' => 'Commander',      'slug' => 'commander'],
        ['label' => 'Contact',        'slug' => 'contact'],
    ],

    'legal_line' => 'SIRET 519 979 058 00020 — Port-Brillet (53)',

    'css_files' => ['assets/css/site.css'],

    'nav_layout' => 'logo-center',

    // La nav centrée-logo utilise des listes explicites ;
    // 'menu' reste inchangé pour le reste du builder (sitemap, etc.)
    'nav' => [
        'logo_size' => 150,
        'left'  => [
            ['label' => 'Accueil',       'slug' => ''],
            ['label' => 'Notre histoire', 'slug' => 'notre-histoire'],
        ],
        'right' => [
            ['label' => 'Commander', 'slug' => 'commander'],
            ['label' => 'Contact',   'slug' => 'contact'],
        ],
    ],

    'footer_note' => 'Site conçu, développé et hébergé par <a href="https://www.embase64.fr/">Embase64</a> — zéro traceur, 100 % statique.',

];