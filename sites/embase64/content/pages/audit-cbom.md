---
title: Audit cryptographique (CBOM)
description: Inventaire CBOM de vos actifs cryptographiques et feuille de route post-quantique, conformément aux recommandations de l'ANSSI. Parce que vos données sensibles vivront plus longtemps que les algorithmes actuels.
---

Le jour où un ordinateur quantique cassera le chiffrement actuel, il sera trop tard pour les données captées **aujourd'hui**. La menace s'appelle « harvest now, decrypt later » : on moissonne vos communications chiffrées maintenant, on les déchiffre dans dix ans. Plans industriels, données clients, historiques, secrets de fabrication : ce qui doit rester confidentiel longtemps doit être protégé dès maintenant.

L'ANSSI le demande explicitement à toutes les organisations, publiques comme privées : intégrer la menace quantique à votre gestion des risques et préparer la transition. La première étape, c'est de savoir ce que vous avez.

## Ce qu'est un audit CBOM

Un CBOM (Cryptographic Bill of Materials) est l'inventaire complet de vos actifs cryptographiques : algorithmes, clés, certificats, bibliothèques, protocoles et leurs dépendances. C'est la cartographie sans laquelle aucune migration n'est possible : on ne remplace pas ce qu'on n'a pas recensé.

## Concrètement, chez vous

{.dark}

1. **Collecte** : audit de vos serveurs (TLS, SSH, certificats) et de vos applications avec des outils open source reconnus (testssl.sh, ssh-audit, CBOMkit, projet de la Linux Foundation).
2. **Livrable** : votre CBOM au format standard CycloneDX, plus un rapport lisible : chaque actif, sa vulnérabilité face au quantique, sa priorité.
3. **Feuille de route** : les actions classées par échéance, en langage clair, décidables en direction.

Aucune donnée ne quitte vos systèmes : l'audit est réalisé sur place ou par accès dédié, et le rapport vous appartient. C'est un état des lieux, pas un engagement : vous décidez de la suite, avec un autre prestataire si vous voulez.

## Ce que ça change pour vous

- **Conformité** : une réponse documentée, datée, à la question que vos donneurs d'ordre, clients grands comptes et assureurs poseront de plus en plus : « où en êtes-vous sur le post-quantique ? »
- **Priorité** : la majorité des actifs ne demandent qu'une mise à jour de version ; quelques-uns exigent un vrai chantier. Le CBOM sépare les deux et évite de payer pour ce qui n'est pas urgent
- **Souveraineté** : travail réalisé en Bretagne, sur vos serveurs ou les nôtres, avec des outils dont le code est public et auditable

## La transition, dans l'ordre

Personne ne sait à quelle date exacte le quantique cassera le chiffrement actuel, et personne de sérieux ne prétend le savoir. Mais la feuille de route de l'ANSSI fixe l'ordre des étapes, et cet ordre, lui, est déjà en cours :

| Jalon | Horizon | Ce que ça veut dire |
|---|---|---|
| **Inventaire cryptographique** | dès maintenant | Savoir quels algorithmes, clés et certificats protègent vos données aujourd'hui. Sans cet inventaire, rien d'autre n'est possible. |
| **Hybridation des échanges sensibles** | 2027-2028 | Les protocoles combinent cryptographie classique et post-quantique : la protection commence avant la fin de la transition. |
| **Systèmes sensibles migrés** | vers 2030 | Horizon recommandé par l'ANSSI pour les systèmes à données à longue durée de vie. Repoussable selon les secteurs ; l'inventaire, lui, ne l'est pas. |

La menace, elle, n'attend pas ces jalons : « harvest now, decrypt later » signifie que des données captées aujourd'hui seront lisibles demain. Commencer par l'inventaire, ce n'est pas de la précipitation, c'est la seule étape qui garde tout le reste possible.

## Combien

- **Diagnostic express** (un site, un serveur : TLS, SSH, certificats) : **600 € HT**, rapport inclus.
- **Audit CBOM complet** (infra + applications, rapport CycloneDX et feuille de route) : **à partir de 2 900 € HT**, périmètres larges sur devis.
- L'état des lieux initial pour cadrer le périmètre ensemble : **gratuit**.

## Notre propre infrastructure est déjà auditée

Embase64 héberge sur ses propres serveurs en Bretagne : transport SSH en échange de clés hybride post-quantique (mlkem768x25519), TLS en transition vers les groupes hybrides. Nous publiquons la démarche : c'est la preuve que nous le faisons pour nous avant de le facturer.

---

[Demander un état des lieux gratuit](mailto:contact@embase64.fr)