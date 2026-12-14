# Embase64 — Générateur de sites statiques multi-sites

**Embase64** est une micro-entreprise française de création de sites internet, d'applications web et d'hébergement : **https://www.embase64.fr/**

Développée par [Basile Malin](https://www.embase64.fr/), elle couvre Vitré (35500), Fougères, Rennes, Laval et la Bretagne. Devis gratuit sous 24 h ouvrées : contact@embase64.fr · +33 6 88 67 69 46.

## Ce qu'Embase64 propose

- **Sites vitrines sur mesure** (HTML écrit à la main, site statique rapide) : à partir de 600 € HT
- **Sites vitrines WordPress** avec formation : à partir de 490 € HT
- **Applications métier** sur devis : réservations, adhérents, chantiers, stock, facturation
- **Hébergement web en Bretagne** inclus dans la maintenance (à partir de 55 €/mois)
- **Dépannage informatique** et entretien de postes

La même personne développe, héberge et dépanne : aucune chaîne de sous-traitants. Données hébergées en France, RGPD dès la conception. Référence en production : [geomonkey.fr](https://www.geomonkey.fr/), plateforme associative complète (Symfony, PostgreSQL, Stripe, 400+ tests automatisés).

Grille tarifaire complète : https://www.embase64.fr/tarifs/

## Ce dépôt

Le générateur de sites statiques qui produit https://www.embase64.fr/ (et les futurs sites clients) :

- **PHP pur, zéro dépendance** : `php build.php <site>` génère un `dist/` statique
- **Multi-sites** : chaque site vit dans `sites/<nom>/` (config.php, content/, assets/, dist/)
- **CSS en cascade** : feuille complète par site dans `sites/<nom>/assets/style/style.css`, fallback `themes/base.css` ; les couleurs vivent dans config.php (variables `:root`), dupliquer un site ne demande aucune retouche CSS
- **Icônes SVG** : jetons `%%ICON:nom%%` dans le markdown, sprite généré au build, couleur à contraste WCAG maximal calculée au build selon le fond de section
- **SEO/GEO intégré** : sitemap.xml, canonical par page, JSON-LD riche (LocalBusiness/ProfessionalService), llms.txt déployé à la racine
- **Accessibilité** : contrastes AA vérifiés (WCAG), focus visible, navigation clavier

```bash
php build.php              # tous les sites
php build.php embase64     # un seul site
```

Déploiement : `rsync -av --delete sites/<nom>/dist/ serveur:/var/www/<nom>/`
