---
title: GéoMonkey — une plateforme associative complète, de A à Z
date: 2026-12-01
description: Adhésions en ligne, dons, messagerie intégrée, application mobile, hébergement en France : la plateforme geomonkey.fr, conçue, développée et administrée maison.
category: realisations
image: accueil-geomokey.png
image_alt: capture d'écran de la page d'accueil de geomonkey.fr
---

## Le besoin

Une association avait besoin d'exister en ligne autrement que par un réseau social : gérer ses adhésions, collecter ses dons, publier ses événements et son actualité, tout ça sans dépendre d'un prestataire pour la moindre modification.

## Ce qui a été construit

**Un site complet :** adhésion en ligne avec paiement sécurisé ou paiement hors-ligne (chèque, espèces), dons avec suivi comptable, événements, projets, blog, galerie photos, pages légales.

**Une application mobile :** le site est une PWA — installable sur l'écran d'accueil du téléphone, elle s'utilise comme une application.

**Une messagerie intégrée :** l'équipe de l'association répond à ses membres directement depuis le site, sans passer par une boîte mail séparée.

**Deux langues :** toute l'interface est disponible en français et en anglais.

**Une gouvernance intégrée :** rôles et droits précis par fonction (président, trésorier, secrétaire), l'association s'administre seule.

## La technique, assumée

**Trois serveurs dédiés en France :** reverse proxy, application, base de données — séparés pour la sécurité et la résilience.

**Un socle standard et éprouvé :** Symfony, PostgreSQL, Stripe. N'importe quel développeur peut reprendre la main demain, sans dépendre à personne.

**Plus de 400 tests automatisés** et une intégration continue : chaque évolution est vérifiée avant d'arriver en production.

## Le résultat

Une plateforme en production, utilisée au quotidien par les membres : les adhésions et les dons passent seuls, l'équipe publie et répond sans intervention technique.

**La plateforme se visite sur [www.geomonkey.fr](https://www.geomonkey.fr).**