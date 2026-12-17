<?php
/**
 * Configuration du site BLOG (basile-malin.fr)
 * Identique à l'ancien $CONFIG : le comportement du blog est inchangé.
 */
return [
    'site_name'    => 'Basile Malin — Développeur',
    'site_url' => 'https://www.basile-malin.fr',
    'author'       => 'Basile Malin',
    'description'  => 'Blog de Basile Malin : développement web, reconversion depuis l\'industrie, PHP, Symfony, systèmes.',
    // Tagline : la phrase « Je recherche un poste... » est retirée du hero
    // (signal candidat -> vit dans le CV et les plateformes de recrutement,
    // pas en vitrine du blog que visitent aussi les prospects Embase64).
    'tagline'      => "Après douze ans de terrain industriel, j'ai repris les études pour devenir développeur. Ici, je raconte ce que je code, ce que j'administre et ce que je dépanne — souvent les trois à la fois.",
    'email'        => 'basilemalin@gmx.fr',
    'host_name'    => 'Basile Malin — auto-hébergé',
    'footer_note'  => 'Basile Malin — généré statiquement en PHP, auto-hébergé.',
    'favicon'      => 'favicon.webp',
    'cta' => ['label' => 'Contact', 'href' => 'mailto:basilemalin@gmx.fr'],

    // Thème inchangé : bleu du blog d'origine
    'theme'        => [
        'accent'      => '#1e40af',
        'accent_dark' => '#1a368f',
        'ink'         => '#1c1e21',
        'bg'          => '#fcfcfa',
        'muted'       => '#565b63',
    ],

    // Marque de l'en-tête (identique à l'ancien rendu)
    'brand_html'   => 'Basile <span>Malin</span>',
    'brand_alt'    => 'Logo — Basile Malin',

    // Menu : pages internes (slug) ou liens externes (href + external).
    // « Embase64 » : lien retour vers l'activité (présent dans la nav ET
    // dans la colonne nav du footer, reprise du même menu par le builder).
    'menu' => [
        ['label' => 'Blog',        'slug' => ''],
        ['label' => 'Embase64',   'href' => 'https://www.embase64.fr/', 'external' => true],
        ['label' => 'CV',          'href' => 'https://bazmati.github.io/basile-malin-cv-2026/', 'external' => true],
        ['label' => 'GitHub',      'href' => 'https://github.com/bazmati', 'external' => true],
        ['label' => 'RSS', 'href' => 'https://www.basile-malin.fr/feed.xml', 'external' => true],
    ],

    // Sidebar catégories/tags/derniers articles
    'show_sidebar' => true,

    // Données structurées profil Person (JSON-LD), comme à l'origine
    'jsonld' => [
        '@context' => 'https://schema.org',
        '@type'    => 'Person',
        'name'     => 'Basile Malin',
        'url'      => 'https://basile-malin.fr',
        'email'    => 'mailto:basilemalin@gmx.fr',
        'jobTitle' => 'Développeur d\'applications',
        'sameAs'   => ['https://github.com/bazmati', 'https://bazmati.github.io/basile-malin-cv-2026/', 'https://www.embase64.fr/'],
    ],
];
