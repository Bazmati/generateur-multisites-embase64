---
title: GéoMonkey — une plateforme associative complète, de A à Z
date: 2026-12-01
description: Adhésions en ligne, dons, messagerie intégrée, application mobile, hébergement en France : la plateforme geomonkey.fr, conçue, développée et administrée maison.
category: realisations
image: accueil-geomonkey.png
image_alt: capture d'écran de la page d'accueil de geomonkey.fr
---

*Un projet à part : j'en suis à la fois le développeur et le secrétaire de l'association. Le besoin, je l'ai vécu de l'intérieur avant de le coder.*

## Le besoin

Une association loi 1901 toute jeune a besoin d'exister en ligne autrement que par un réseau social : gérer ses adhésions, collecter ses dons, publier ses événements et son actualité — sans dépendre d'un prestataire pour la moindre modification, et sans cotiser chaque mois pour un service en ligne générique.

Autrement dit : **sa propre plateforme, à elle.**

## Ce qui a été construit

![Parcours d'adhésion en 4 étapes](assets/realisation-geomonkey-inscription.png "float-right")

**Un site complet.** Adhésion en ligne avec paiement sécurisé ou paiement hors-ligne (chèque, espèces) pour ceux qui préfèrent le papier, dons avec suivi comptable, événements, projets, blog, galerie photos, pages légales.

**Une application mobile.** Le site est une PWA — installable sur l'écran d'accueil du téléphone, elle s'utilise comme une vraie application, y compris la messagerie.

**Une messagerie intégrée.** L'équipe de l'association répond à ses membres directement depuis le site : lecture, réponse, archivage, sans quitter l'administration. Plus de boîte mail séparée à jongler entre deux fenêtres.

**Deux langues.** Toute l'interface est disponible en français et en anglais, changée d'un clic.

**Une gouvernance intégrée.** Rôles et droits précis par fonction (président, trésorier, secrétaire) : l'association s'administre seule, y comptablement — chaque don et chaque cotisation est tracé, avec les frais et le net.


## La technique, assumée

![Back-office : adhésions et encaissements hors-ligne](assets/realisation-geomonkey-backoffice.png "float-left")

Je ne cache pas la pile logicielle : c'est au contraire l'argument.

**Trois serveurs dédiés en France.** Reverse proxy, application, base de données — séparés pour la sécurité et la résilience, administrés maison.

**Un socle standard et éprouvé.** Symfony, PostgreSQL, Stripe : le code appartient à l'association, dans un dépôt GitHub documenté et testé. Transmettre le projet à un autre développeur demain, c'est une passation de clés — pas une reconstruction.

**Plus de 400 tests automatisés** et une intégration continue : chaque évolution est vérifiée avant d'arriver en production. Le site ne casse pas un mardi matin.

## Le résultat

Une plateforme en production, utilisée au quotidien par les membres : les adhésions et les dons passent seuls, l'équipe publie et répond sans intervention technique.

**La plateforme se visite sur [www.geomonkey.fr](https://www.geomonkey.fr)** — et l'association n'a pas payé un centime d'abonnement pour l'exploiter.

---

*Votre association ou votre entreprise a le même besoin d'indépendance
numérique ? [Parlons-en](/contact/).*