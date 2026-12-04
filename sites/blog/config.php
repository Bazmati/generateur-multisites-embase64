<?php
/**
 * Configuration du site BLOG (basile-malin.fr)
 * Identique à l'ancien $CONFIG : le comportement du blog est inchangé.
 */
return [
    'site_name'    => 'Basile Malin — Développeur',
    'site_url'     => 'https://basile-malin.fr',
    'author'       => 'Basile Malin',
    'description'  => 'Blog de Basile Malin : développement web, reconversion depuis l\'industrie, PHP, Symfony, systèmes.',
    'tagline'      => "Après douze ans de terrain industriel, j'ai repris les études pour devenir développeur. Ici, je raconte ce que je code, ce que j'administre et ce que je dépanne — souvent les trois à la fois. Je recherche un poste de développeur PHP/Symfony en Mayenne ou Ille-et-Vilaine.",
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

    // Menu : pages internes (slug) ou liens externes (href + external)
    'menu' => [
        ['label' => 'Blog',        'slug' => ''],
        ['label' => 'CV',          'href' => 'https://bazmati.github.io/basile-malin-cv-2026/', 'external' => true],
        ['label' => 'GitHub',      'href' => 'https://github.com/bazmati', 'external' => true],
        ['label' => 'RSS',         'href' => 'feed.xml'],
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
        'sameAs'   => ['https://github.com/bazmati', 'https://bazmati.github.io/basile-malin-cv-2026/'],
    ],
];
