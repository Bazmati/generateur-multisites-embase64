---
title: "Géomonkey — rendre une plateforme bilingue sans la réécrire : 421 clés, un cookie, et le droit de ne pas traduire"
description: FR/EN pour le front de l'asso sans URLs multi-langues ni refonte : locale en session, catalogues PHP symétriques, livraison par lots testés, et les frontières qu'on choisit de ne pas franchir.
date: 2026-12-14
category: Géomonkey
tags: symfony, i18n, twig, traduction
image: illustration-i18n.webp
image_alt: Écran partagé en deux moitiés « Bonjour / Hello », avec le singe de GéoMonkey et un pot de cookies « locale »
---

## Le besoin, version association

« Ce serait bien d'avoir le site en anglais. » Une phrase qu'on entend dans plein d'associations — la nôtre accueille des membres qui ne lisent pas le français, et la moitié des fonctionnalités (adhésion, dons, événements) mérite d'être compréhensible par tous. Sauf que traduire une plateforme Symfony de 40+ templates, ça se prépare. Et surtout, ça se décide : traduire **quoi**, **jusqu'où**, et surtout **quoi pas**.

Cet article raconte le chantier i18n de GéoMonkey tel qu'il s'est passé : pas un tutoriel « activez translator.yaml », mais les décisions qui ont fait que deux mois plus tard le site est bilingue de bout en bout côté front, sans avoir réécrit une ligne de logique métier.

## Décision n°1 : pas d'URLs multi-langues

La question classique « /en/events/ ou pas ? » a une réponse contre-intuitive ici : **non**. La locale vit en session, dans un cookie `gm_locale` valable un an, basculée par une route `/locale/{fr|en}` et un petit sélecteur dans la navbar.

Les raisons, dans l'ordre d'importance pour une asso :

1. **Le SEO existant est français** et il a coûté des mois à se construire. Des URLs `/en/...` sans contenu distinct, c'est le risque de cannibalisation pour un bénéfice nul — la plateforme n'est pas un média, ses pages événements n'ont pas vocation à ranker en anglais.
2. **La traduction est un service aux membres**, pas une offre publique. Le membre anglais navigue, adhère, paie ; Google, lui, n'a pas besoin de savoir.
3. **Zéro refonte de routes.** Le routeur, les contrôleurs, les tests fonctionnels existants : rien ne bouge. Un `LocaleSubscriber` à priorité 16 lit la session, le `<html lang>` suit, c'est tout.

C'est le genre de décision qui paraît un détail et qui détermine 80 % du chantier. Traduire **dans** les URLs, c'est un chantier de routing ; traduire **dans la session**, c'est un chantier d'affichage. Le second tient en lots.

## Décision n°2 : des lots, des frontières, des tests à chaque étape

Le travail a été découpé en lots livrés séparément, chacun avec ses tests fonctionnels : infra (LocaleController, cookies, priorité du subscriber), page d'accueil, listings (événements, projets, blog, galerie), pages légales, formulaires, partials, puis les libellés des FormType et les messages flash des contrôleurs. À la fin : **421 clés symétriques** dans deux catalogues PHP `messages.{fr,en}.php`.

Pourquoi symétrique ? Parce qu'une clé absente d'une langue, c'est un `missing` silencieux en prod. Deux fichiers de même longueur, relus côte à côte, la clé oubliée se voit.

Les frontières, elles, sont assumées et documentées :

- **Le backoffice reste en français.** Les administrateurs de l'asso parlent français. Traduire des écrans d'admin pour personne, c'est du coût sans usage. À revoir le jour où la plateforme deviendrait un produit multi-assos — pas avant.
- **Le contenu de la base n'est pas traduit** : titres des événements, descriptions de projets, articles. L'i18n traduit l'interface, pas la vie de l'asso. Un événement s'appelle « Repas de Noël », il s'appellera ainsi dans les deux langues — c'est le nom propre de la chose.
- **Les mentions légales : structure bilingue, corps juridique en français, version française faisant foi.** La mention n'apparaît d'ailleurs que si la locale n'est pas FR. C'est la traduction la plus honnête juridiquement : la loi qui régit l'association est française, on ne va pas faire croire autrement à un gabarit traduit.

## Les pièges que le tutoriel ne raconte pas

Trois embûches méritent d'être écrites, parce qu'elles coûtent chacune une soirée :

**Le premier : les assertions Twig qui mentent.** Les tests fonctionnels qui vérifient le HTML traduit échouaient de façon incompréhensible. La cause : les apostrophes. Le texte passe par l'échappement, `l'asso` devient `l&#039;asso` dans le HTML brut, et le `assertResponseContains` sur la chaîne avec apostrophe ne matche jamais. La parade : crawler le DOM et assérer sur le **texte** (`assertSelectorTextContains`), pas sur le HTML. La traduction était correcte depuis le début ; c'est le test qui regardait au mauvais endroit.

**Le deuxième : `|raw` doit vivre DANS l'expression.** Certaines clés contiennent du HTML volontaire (`<strong>%email%</strong>`, un lien « rejoins l'assoc' »). Twig auto-escape la sortie de `trans()` — très bien — donc la clé sort littéralement avec ses balises visibles. On lève l'échappement avec `|raw`, mais **collé à l'expression** : `{{ 'ma.cle'|trans({...})|raw }}`. Un `}}|raw` posé juste après la clôture, c'est le cas que j'ai rencontré : le filtre sort littéralement dans la page. C'est d'ailleurs une bonne occasion de se demander si la clé mérite vraiment du HTML — souvent, la réponse est de remettre les balises dans le template et de ne traduire que du texte.

**Le troisième : les tests ne passent pas dans le vide.** Le formulaire d'inscription redirige s'il n'y a pas de tarif d'adhésion en base — donc le test de traduction des libellés doit semer un `MembershipFee` avant de vouloir voir le formulaire. Et un `<h1>` coupé par un `<br>` se lit, côté crawler, comme un texte collé sans espace. Les tests traduction sont des tests comme les autres : ils exigent des fixtures.

## Ce que ça donne

Le front est bilingue de bout en bout : navigation, accueil, listings, formulaires, libellés, validation, flashs, fil d'Ariane, pages légales. 421 clés, chaque lot couvert par un test dédié, aucune régression sur les 400+ tests existants. Le membre anglophone adhère, paie et s'installe en PWA sans voir un mot de français — sauf le contenu que l'asso écrit en français, et c'est écrit noir sur blanc pourquoi.

La leçon que je retiens : l'i18n n'est pas un problème de traduction, c'est un problème de **frontières**. Décider ce qu'on traduit, ce qu'on ne traduit pas et pourquoi — puis tenir la frontière à chaque lot — c'est ça qui fait qu'un chantier de 40+ templates se termine. Les 421 clés, au fond, c'est le plus facile.
