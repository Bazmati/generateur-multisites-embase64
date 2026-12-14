<?php
/**
 * Configuration du site DÉMO « Crêperie du Château » (Vitré)
 * Site de démonstration réalisé par Embase64 — aucune crêperie réelle
 * ne correspond : nom, adresse, tarifs et horaires sont fictifs.
 *
 * Palette beurre-caramel : crème #FBF3E4, brun #3A2A20, caramel #C05A11.
 * Règle AA reprise d'Embase64 : le caramel ne se pose JAMAIS en texte
 * courant sur crème (≈ 3.4:1) ; bordures, titres et fonds uniquement.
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

    // Palette beurre-caramel (identité crêperie)
    'theme'        => [
        'accent'      => '#C05A11', // caramel : bordures, titres, décorations
        'accent_dark' => '#9C470C', // caramel foncé : survols
        'ink'         => '#3A2A20', // brun chaud : texte (>10:1 sur crème)
        'bg'          => '#FBF3E4', // crème : fond
        'muted'       => '#6E5B4A', // taupe : textes secondaires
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
    ],
];
