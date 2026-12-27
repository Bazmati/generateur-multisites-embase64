<?php
/**
 * Configuration du site VITRINE Embase64 (embase64.fr)
 * Palette Atelier : anthracite #16181D, cuivre #D9730D, ivoire #F5F1E8.
 * Règle AA : le cuivre ne se pose jamais en texte sur ivoire (2.91:1) ;
 * il est réservé aux bordures, titres et fonds. Les liens restent en
 * anthracite pour garder 4.5:1 minimum.
 */
return [
    'site_name'    => 'Embase64',
    'site_url'     => 'https://www.embase64.fr',
    'author'       => 'Basile Malin',
    'description'  => 'Embase64 : création de sites et applications web sur mesure, hébergement et maintenance sur serveurs propres en Bretagne. Vitré, Fougères, Rennes.',
    'tagline'      => 'La base de votre numérique : sites, applications et serveurs, livrés et exploités par la même personne.',
    'email'        => 'contact@embase64.fr',
    'phone'        => '06 88 67 69 46',
    'phone_tel'    => '+33688676946', 
    'host_name'    => 'Embase64 — auto-hébergé',
    'home_title' => 'Création de sites internet à Vitré et Rennes | Embase64',
    'footer_note'  => 'Embase64 — sites statiques et applications Symfony, auto-hébergés en Bretagne.',
    'favicon'      => 'logo_embase64_ivoire.png',
    'cta' => ['label' => 'Devis gratuit', 'href' => 'mailto:contact@embase64.fr'],
    'legal_line'   => 'Basile Malin — SIRET 133 743 591 00017 — Balazé (35)',
    'category_pages' => ['realisations' => 'realisations'],
    'schema_type' => 'ProfessionalService',
    'telephone'    => '+33688676946',
    'founded'      => '2026-12',
    'price_range'  => '€€',
    'address'      => ['@type' => 'PostalAddress', 'addressLocality' => 'Balazé',
                    'postalCode' => '35500', 'addressCountry' => 'FR'],
    'area_served'  => ['Vitré', 'Fougères', 'Rennes', 'Laval', 'Bretagne'],
    'same_as'      => ['https://github.com/Bazmati'],   // profils externes seulement

    // Palette Atelier (version claire : ivoire dominant, anthracite en texte)
    'theme'        => [
        'accent'      => '#D9730D', // cuivre : bordures, titres, décorations
        'accent_dark' => '#B45F0A', // cuivre foncé : survols et grands textes
        'ink'         => '#343638', // anthracite : texte (15.75:1 sur ivoire)
        'bg'          => '#F5F1E8', // ivoire : fond
        'muted'       => '#565248', // gris chaud : textes secondaires
    ],

    'brand_html'   => 'Embase<span>64</span>',
    'brand_alt'    => 'Logo Embase64 — embase supportant une puce 64',

    // Pages du vitrine : « accueil » sert d'index, les autres ont leur slug
    'menu' => [
        ['label' => 'Accueil',      'slug' => ''],
        ['label' => 'À propos',   'slug' => 'about'],
        ['label' => 'Services',     'slug' => 'services'],
        ['label' => 'Expertise',     'slug' => 'referencement'],
        ['label' => 'Audit CBOM',  'slug' => 'audit-cbom'],
        ['label' => 'Tarifs',       'slug' => 'tarifs'],
        ['label' => 'Réalisations', 'slug' => 'realisations'],
        ['label' => 'FAQ',         'slug' => 'faq'],
        
    ],

    // Vitrine : pas de sidebar articles
    'show_sidebar' => false,

    // Mentions légales : éditeur professionnel (micro-entreprise)
    'editor_status' => 'exploitant une micro-entreprise (micro-entrepreneur)',

    'hero' => [
        'title_html' => 'La base de votre <span>numérique</span>',
        'subtitle'   => 'La même personne conçoit, livre et fait tourner votre site. Vitrine dès 490 € HT · données hébergées en Bretagne · devis gratuit en 24 h ouvrées.',
        'cta2'       => ['label' => 'Découvrir les services', 'href' => 'services/'],
    ],
];
