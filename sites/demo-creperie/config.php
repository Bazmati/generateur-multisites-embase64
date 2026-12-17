<?php
/**
 * Configuration du site DÉMO « Crêperie du Château » (Vitré)
 * Site de démonstration réalisé par Embase64 — aucune crêperie réelle
 * ne correspond : nom, adresse, tarifs et horaires sont fictifs.
 *
 * Palette miel-doré (esprit Crêpe Touch) : crème chaud #FDF5E4, brun
 * #33231A, doré #E9A400. Règle AA : le doré est réservé aux bordures,
 * titres et FONDS SOMBRES (≈ 7:1 sur brun) ; en texte sur crème il ne
 * passe pas (≈ 2:1) — le brun porte tout le texte courant.
 */
return [
    'site_name'    => 'Crêperie du Château',
    'site_url'     => 'https://demo-creperie.embase64.fr',
    'author'       => 'Embase64',
    'description'  => 'Crêperie traditionnelle à Vitré : galettes de blé noir, crêpes de froment, cidre brut. Produits locaux, salle voûtée, terrasse face au château.',
    'tagline'      => 'Galettes de sarrasin, crêpes de froment, cidre brut — à deux pas du château de Vitré.',
    'email'        => 'contact@demo-creperie.embase64.fr',
    'phone'        => '02 99 00 00 00',
    'phone_tel'    => '+33299000000',
    'host_name'    => 'Site de démonstration — Embase64',
    'home_title'   => 'Crêperie à Vitré | Galettes, crêpes et cidre — Crêperie du Château',
    'footer_note'  => 'Site de démonstration conçu et hébergé par Embase64 — embase64.fr',
    'favicon'      => 'favicon.webp',
    'cta'          => ['label' => 'Réserver une table', 'href' => 'tel:+33299000000'],
    'legal_line'   => 'Site de démonstration — fictif, réalisé par Embase64 (Balazé, 35)',

    // Données structurées Restaurant (GEO) — fictives, marquées comme démo
    'schema_type'  => 'Restaurant',
    'telephone'    => '+33299000000',
    'price_range'  => '€€',
    'address'      => ['@type' => 'PostalAddress', 'addressLocality' => 'Vitré',
                       'postalCode' => '35500', 'addressCountry' => 'FR'],
    'area_served'  => ['Vitré', 'Fougères', 'Rennes'],
    'serves_cuisine' => ['Crêperie', 'Cuisine bretonne'],

    // Palette miel-doré : le doré sur brun sombre ≈ 7:1 ✓ (titres de
    // sections .dark, mots-clés du hero) ; sur crème, décorations seules.
    'theme'        => [
        'accent'      => '#E9A400', // doré miel : bordures, titres sur fond brun
        'accent_dark' => '#B87B00', // doré foncé : survols, titres accentués
        'ink'         => '#33231A', // brun profond : texte (>11:1 sur crème)
        'bg'          => '#FDF5E4', // crème chaud : fond
        'muted'       => '#7A6752', // taupe doré : textes secondaires
    ],

    'brand_html'   => 'Crêperie <span>du Château</span>',
    'brand_alt'    => 'Logo — Crêperie du Château',

    'menu' => [
        ['label' => 'Accueil',   'slug' => ''],
        ['label' => 'La carte',  'slug' => 'carte'],
        ['label' => 'La maison', 'slug' => 'about'],
        ['label' => 'Contact',   'slug' => 'contact'],
    ],

    // Vitrine : pas de sidebar
    'show_sidebar' => false,

    'hero' => [
        'title_html' => 'Des galettes qui <span>croquent</span>, face au château',
        'subtitle'   => 'Blé noir de Bretagne, froment bio, cidre brut du pays de Vitré. Salle voûtée et terrasse, midi et soir, du mercredi au dimanche.',
        'cta2'       => ['label' => 'Voir la carte', 'href' => 'carte/'],
        // Carrousel : photos en fondu + zoom lent, CSS pur généré au build.
        // Images de banque à poser dans sites/demo-creperie/assets/
        // (noms libres : elles sont converties en .webp au build).
        'slides' => [
            ['image' => 'crepe-slide-1.jpg', 'alt' => 'Galette complète sur la planche de blé noir'],
            ['image' => 'crepe-slide-2.jpg', 'alt' => 'Crêpe au caramel au beurre salé, caramélisée'],
            ['image' => 'crepe-slide-3.jpg', 'alt' => 'Bolées de cidre brut sur table en chêne'],
            ['image' => 'crepe-slide-4.jpg', 'alt' => 'La salle voûtée de la crêperie, éclairée aux bougies'],
        ],
        'slides_seconds' => 6,   // durée d'affichage de chaque photo
    ],
];
