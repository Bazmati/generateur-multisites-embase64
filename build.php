<?php
/**
 * ============================================================
 *  Basile Générateur — Générateur de sites statiques multi-sites, PHP pur
 *  Aucune dépendance. Aucune mise à jour. Ton code, tes sites.
 * ============================================================
 *
 *  MULTI-SITES : chaque site vit dans sites/<nom>/ :
 *    config.php (tableau), content/ (articles .md + pages/*.md),
 *    assets/ (images sources), dist/ (généré, un vhost par site).
 *
 *  CSS — RÉSOLUTION EN CASCADE (v3, 13/12/2026) :
 *    1. sites/<nom>/assets/style/style.css : feuille COMPLÈTE propre au
 *       site. Le dossier site est autonome (config + contenu + style) :
 *       pour créer un site qui ressemble à un autre, dupliquer le dossier
 *       ou juste ce fichier, puis changer la palette dans config.php —
 *       AUCUNE couleur ne vit dans le CSS, tout passe par les variables
 *       :root injectées depuis config.php ('theme' => [...]).
 *    2. themes/base.css (fallback) : feuille commune du dépôt, utilisée
 *       quand le site n'a pas la sienne. Variante possible :
 *       'theme' => ['css' => 'x.css'] -> themes/x.css.
 *    Retouches légères d'un site : sites/<nom>/assets/css/*.css, liées
 *       APRÈS la feuille de base (surcharge en cascade).
 *    NB : assets/style/ est ignoré par process_assets (aucune copie
 *    parasite dans dist/).
 *
 *  UTILISATION :
 *      php build.php                  tous les sites
 *      php build.php blog            un seul site
 *      php build.php embase64
 *
 *  NOUVEAUTÉS v2.5 (18/12/2026, SEO local / GEO) :
 *    - org_jsonld(config) : schéma d'entité (LocalBusiness, ProfessionalService,
 *      Organization...) calculé depuis config.php et posé dans le <head> de
 *      TOUTES les pages via le mécanisme $config['jsonld'] de layout() :
 *      index, articles, pages, listes, 404, mentions légales. Jusqu'ici le
 *      bloc n'était émis que sur la page d'accueil, dans le corps.
 *    - areaServed : les villes de 'area_served' deviennent des objets
 *      {'@type':'City','name':...} (exploitables par les moteurs et les IA),
 *      l'email n'est plus préfixé mailto:, @id unique <site>/#entreprise.
 *    - Avis (v2.4) : aggregateRating + review sont FUSIONNÉS dans le schéma
 *      d'entité -> un seul bloc JSON-LD LocalBusiness sur l'accueil, fini
 *      le double bloc concurrent.
 *
 *  NOUVEAUTÉS v2 (décembre 2026, retour de test terrain) :
 *    - Logo : carré dans la nav (60×60) et dans le footer (72×72, plus gros)
 *    - Favicon/logo : la valeur de config.php est respectée et
 *      convertie en .webp (plus d'écrasement par favicon.webp)
 *    - Images positionnables : ![alt](assets/x.jpg "float-left")
 *      le titre markdown devient une classe CSS (float-left,
 *      float-right, full-width — voir les utilitaires dans le CSS)
 *    - Pages : l'image du frontmatter s'affiche en héro de page
 *    - Layout : sans sidebar (show_sidebar => false), le contenu
 *      occupe toute la largeur (classe layout-single)
 *    - CSS : nav plus lisible, survols animés couleur accent,
 *      tableaux à en-tête accentué, cartes relevées au survol
 *    - Nav mobile : menu burger (bouton hamburger/croix, panneau
 *      déroulant en colonne, CTA inclus dans le menu, fermeture
 *      au clic sur un lien)
 *    - Sections h2 : chaque bloc introduit par un <h2> est enfermé
 *      dans une <section> avec clearfix -> une image flottante ne
 *      déborde jamais sur la section suivante
 *    - Ligne '---' convertie en <hr> (au lieu d'un paragraphe "---")
 *    - Fil d'Ariane : doublon « Accueil » supprimé
 *    - Footer : bande couleur accent (cuivre, texte anthracite AA ≈ 5.4:1),
 *      3 colonnes (marque + badges zéro traceur | navigation | contact + CTA)
 *      + barre légale (© année, auteur, legal_line optionnelle) — responsive
 *
 *  NOUVEAUTÉS v2.1 : mentions légales en page .md par site.
 *    Si content/pages/mentions-legales.md existe, elle est rendue par la
 *    boucle des pages statiques (même style : sections, héro, fil d'Ariane,
 *    canonical propre) et la version par défaut générée ici est SAUTÉE.
 *    Un site sans page .md (futures vitrines) garde la génération auto.
 *
 *  NOUVEAUTÉS v2.2 (17/12/2026, rapport Google Search Console) :
 *    - feed.xml : le <link rel="alternate"> du head pointe désormais vers
 *      l'URL ABSOLUE site_url/feed.xml (le flux est unique, servi à la
 *      racine) et n'est émis QUE si le flux est réellement généré
 *      (site avec au moins un article). Fini les /tag/x/feed.xml et
 *      /categorie/x/feed.xml annoncés puis introuvables (18 URL en 404
 *      remontées par Search Console depuis septembre).
 *    - Footer : les liens légaux (Mentions légales, Politique de
 *      confidentialité, Conditions de services) ne sont émis QUE si la
 *      page correspondante existe réellement (auto-générée ou .md du
 *      site). Mentions légales reste toujours présente : elle est
 *      générée par défaut si le site n'a pas sa page .md. Fini les
 *      liens de footer vers des 404 (ex. basile-malin.fr sans page
 *      politique de confidentialité).
 *    - Le calcul des slugs servis ($pageSlugs, $hasMlPage) est remonté
 *      AVANT le rendu de l'index : le footer des pages d'accueil,
 *      articles, listes et 404 utilise la même source de vérité.
 *
 *  NOUVEAUTÉS v2.3 (17/12/2026, client Le Bouche à Oreille) :
 *    - Nav variante « logo-center » (config : 'nav_layout' =>
 *      'logo-center' + 'nav' => ['left' => [...], 'right' => [...],
 *      'logo_size' => 150]) : logo seul centré en desktop (CSS du site
 *      le sort du flux pour déborder de la nav), DOM conforme au thème
 *      de base (marque en zone 1, tous les liens en zone 2, burger en
 *      zone 3) -> le burger mobile standard fonctionne tel quel.
 *      Sans la clé nav_layout : comportement 3 zones actuel inchangé.
 *    - Hero carrousel : 'hero' => ['slides' => [...]] — l'animation
 *      (fondu + Ken Burns, CSS pur) n'est émise qu'à partir de 2 slides ;
 *      une slide unique = fond statique, aucun <style> embarqué.
 *
 *  NOUVEAUTÉS v2.4 (17/12/2026, brique avis Google) :
 *    - content/reviews.json par site, alimenté par import-reviews.php
 *      (script séparé qui interroge l'API Places à la demande : le build
 *      reste offline/déterministe). L'API Google ne sert que 5 avis :
 *      le script FUSIONNE sans perdre les saisies manuelles du fichier.
 *    - Accueil : les 3 derniers avis en cards + le reste repliable
 *      dans un <details> natif (zéro JS) + JSON-LD LocalBusiness /
 *      AggregateRating / Review (étoiles dans les résultats Google).
 *      Aucun widget tiers chargé chez le visiteur : cohérent avec le
 *      « Aucun traceur » du footer.
 *    - Footer, TOUTES les pages : lien « Laisser un avis Google » dès que
 *      la config fournit 'review_url' (sortant, rel=noopener, zéro JS).
 *    - 'host_name' optionnel dans les mentions légales : fallback sur
 *      l'auteur, plus de warning pour un site qui n'a pas la clé.
 *
 *  CONVENTION IMAGES : dans les .md, référencer TOUJOURS le nom
 *  d'origine (assets/atelier.jpg) : la conversion .webp et la
 *  réécriture des chemins sont automatiques.
 * ============================================================
 */

// ------------------------- OUTILS --------------------------------

// Slug propre : minuscules, sans accents, espaces -> tirets.
// "Support IT N1" -> "support-it-n1"
function slugify(string $s): string
{
    $s = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $s) ?: $s;
    $s = strtolower(trim(preg_replace('/[^A-Za-z0-9]+/', '-', $s), '-'));
    return $s;
}

// ------------------------- FRONTMATTER ---------------------------

function parse_article(string $file, array $config): ?array
{
    $raw = file_get_contents($file);
    if ($raw === false) return null;

    $parts = preg_split('/^\s*---\s*$/m', $raw, 3);
    // parts: [avant, frontmatter, corps]
    if (count($parts) < 3) {
        fwrite(STDERR, "AVERTISSEMENT : $file n'a pas de frontmatter, ignoré.\n");
        return null;
    }

    $meta = [];
    foreach (explode("\n", trim($parts[1])) as $line) {
        if ($line === '' || !str_contains($line, ':')) continue;
        [$key, $value] = explode(':', $line, 2);
        $meta[trim(strtolower($key))] = trim($value);
    }

    // Belles URLs : le nom de fichier peut préfixer la date (2026-10-27-mon-article.md)
    // -> l'URL devient simplement /article/mon-article/, la date reste dans le frontmatter.
    $slug = basename($file, '.md');
    $slug = preg_replace('/^\d{4}-\d{2}-\d{2}-/', '', $slug) ?? $slug;
    $date = $meta['date'] ?? date('Y-m-d');

    return [
        'slug'        => $slug,
        'title'       => $meta['title'] ?? $slug,
        'date'        => $date,
        'date_fr'     => DateTime::createFromFormat('Y-m-d', $date)
                             ? (new DateTime($date))->format('d/m/Y') : $date,
        'description'  => $meta['description'] ?? mb_substr(strip_tags($parts[2]), 0, 155),
        'tags'        => array_map('trim', array_filter(explode(',', $meta['tags'] ?? ''))),
        'category'    => $meta['category'] ?? null,
        'category_slug' => $meta['category'] ? slugify($meta['category']) : null,
        // Image de couverture : accepte "atelier.jpg" ou "assets/atelier.jpg"
        'image'       => isset($meta['image']) ? basename($meta['image']) : null,
        'image_alt'   => $meta['image_alt'] ?? ($meta['title'] ?? ''),
        'url'         => $config['site_url'] . '/article/' . $slug . '/',
        'body_html'   => markdown_to_html(trim($parts[2])),
    ];
}

// Page statique : même frontmatter qu'un article, sans date ni tags requis.
// La page de slug « accueil » sert de page d'index (vitrine).
// L'image du frontmatter s'affiche en héro en haut de la page.
function parse_page(string $file, array $config): ?array
{
    $raw = file_get_contents($file);
    if ($raw === false) return null;

    $parts = preg_split('/^\s*---\s*$/m', $raw, 3);
    if (count($parts) < 3) {
        fwrite(STDERR, "AVERTISSEMENT : $file n'a pas de frontmatter, ignoré.\n");
        return null;
    }

    $meta = [];
    foreach (explode("\n", trim($parts[1])) as $line) {
        if ($line === '' || !str_contains($line, ':')) continue;
        [$key, $value] = explode(':', $line, 2);
        $meta[trim(strtolower($key))] = trim($value);
    }

    $slug = basename($file, '.md');

    return [
        'slug'        => $slug,
        'title'       => $meta['title'] ?? $slug,
        'description' => $meta['description'] ?? mb_substr(strip_tags($parts[2]), 0, 155),
        'image'       => isset($meta['image']) ? basename($meta['image']) : null,
        'image_alt'   => $meta['image_alt'] ?? ($meta['title'] ?? ''),
        'url'         => $config['site_url'] . '/' . ($slug === 'accueil' ? '' : $slug . '/'),
        'body_html'   => markdown_to_html(trim($parts[2])),
    ];
}

// ------------------- MINI CONVERTISSEUR MARKDOWN ------------------
// Couvre ce qu'un article de blog utilise : titres, gras, italique,
// liens, listes, blocs de code, paragraphes. (Détail volontaire :
// pas de dépendance externe. Si un jour tu veux plus, remplace cette
// fonction par Parsedown — c'est un seul fichier à déposer à côté.)

function markdown_to_html(string $md): string
{
    $md = htmlspecialchars($md, ENT_QUOTES, 'UTF-8');
    $in_code = false; $in_list = false; $in_quote = false;
    $table_rows = []; $in_table = false;
    $html = '';

    // Rendu d'un tableau Markdown accumulé
    $flush_table = function () use (&$table_rows, &$in_table, &$html) {
        if (count($table_rows) < 2) { $table_rows = []; $in_table = false; return; }
        $html .= "<table>\n<thead><tr>";
        foreach (explode('|', trim($table_rows[0], '|')) as $th) $html .= '<th>' . inline(trim($th)) . '</th>';
        $html .= "</tr></thead>\n<tbody>";
        for ($i = 1; $i < count($table_rows); $i++) {
            $html .= '<tr>';
            foreach (explode('|', trim($table_rows[$i], '|')) as $td) $html .= '<td>' . inline(trim($td)) . '</td>';
            $html .= '</tr>';
        }
        $html .= "</tbody></table>\n";
        $table_rows = []; $in_table = false;
    };

    foreach (preg_split('/\r\n|\n|\r/', $md) as $line) {
        // Blocs de code ``` ... ```
        if (str_starts_with($line, '```')) {
            if ($in_table) $flush_table();
            if ($in_quote) { $html .= "</blockquote>\n"; $in_quote = false; }
            $html .= $in_code ? "</code></pre>\n" : '<pre><code>';
            $in_code = !$in_code;
            continue;
        }
        if ($in_code) { $html .= $line . "\n"; continue; }

        // Tableaux Markdown : | a | b |  (2e ligne = séparateur |---|---|)
        if (str_starts_with(trim($line), '|')) {
            if ($in_quote) { $html .= "</blockquote>\n"; $in_quote = false; }
            $cells = trim(trim($line), '|');
            if (preg_match('/^\s*:?-{2,}:?\s*(\|\s*:?-{2,}:?\s*)*$/', $cells)) continue; // ligne séparateur
            $table_rows[] = $cells; $in_table = true;
            continue;
        }
        if ($in_table) $flush_table();

        // Citations : > texte
        if (preg_match('/^>\s?(.*)$/', $line, $m)) {
            if (!$in_quote) { $html .= "<blockquote>\n"; $in_quote = true; }
            $html .= '<p>' . inline($m[1]) . "</p>\n";
            continue;
        }
        if ($in_quote) { $html .= "</blockquote>\n"; $in_quote = false; }

        // Listes
        if (preg_match('/^\s*[-*]\s+(.*)$/', $line, $m)) {
            if (!$in_list) { $html .= "<ul>\n"; $in_list = true; }
            $html .= '<li>' . inline($m[1]) . "</li>\n";
            continue;
        }
        if ($in_list) { $html .= "</ul>\n"; $in_list = false; }

        // Titres — classe optionnelle en fin de ligne : "## Titre {.dark}"
        // (syntaxe kramdown, rétro-compatible : sans {.classe}, rien ne change)
        if (preg_match('/^(#{1,6})\s+(.*?)\s*(?:\{\.\s*([a-z0-9-]+)\s*\})?$/i', $line, $m)) {
            $lvl = strlen($m[1]);
            $cls = isset($m[3]) && $m[3] !== '' ? ' class="' . $m[3] . '"' : '';
            $html .= "<h$lvl$cls>" . inline($m[2]) . "</h$lvl>\n";
            continue;
        }
        // Paragraphe (les lignes vides séparant)
        if (trim($line) === '') { $html .= "\n"; continue; }

        // Séparateur thématique markdown : --- seul sur sa ligne -> <hr>
        if (trim($line) === '---') { $html .= "<hr>\n"; continue; }

        $html .= '<p>' . inline($line) . "</p>\n";
    }
    if ($in_table) $flush_table();
    if ($in_quote) { $html .= "</blockquote>\n"; }
    if ($in_list) { $html .= "</ul>\n"; }
    if ($in_code) { $html .= "</code></pre>\n"; }

    // Sections : chaque bloc commençant par un <h2> est enfermé dans une
    // <section> munie d'un clearfix. Les images flottantes (float-left,
    // float-right) restent ainsi DANS leur section : elles ne débordent
    // plus sur le titre suivant. Le contenu éventuel placé avant le
    // premier <h2> reste hors section (chapeau introductif).
    // Une classe sur le <h2> ("## Titre {.dark}") remonte sur la <section> :
    // la section sombre porte .sec.dark, le titre garde sa classe.
    $seg = preg_split('/(?=<h2)/', $html, -1, PREG_SPLIT_NO_EMPTY);
    if (is_array($seg) && count($seg) > 1) {
        $html = '';
        foreach ($seg as $s) {
            if (str_starts_with($s, '<h2')) {
                preg_match('/^<h2(?:\s+class="([^"]*)")?/', $s, $hm);
                $cls = 'sec' . (!empty($hm[1]) ? ' ' . $hm[1] : '');
                $html .= "<section class=\"$cls\">$s</section>";
            } else {
                $html .= $s;
            }
        }
    }
    return $html;
}

// Inline : gras, italique, liens, images (titre markdown -> classe CSS)
function inline(string $s): string
{
    // Images : ![alt](url) ou ![alt](url "classe-css") — avant les liens
    // pour ne pas être avalées par eux. Le titre markdown optionnel
    // devient l'attribut class de l'image. NB : markdown_to_html a déjà
    // échappé les guillemets (&quot;), on cherche donc la forme échappée.
    $s = preg_replace('/!\[([^\]]*)\]\(([^)\s]+)(?:\s+&quot;([^&]+)&quot;)?\)/',
        '<img src="$2" alt="$1" class="$3" loading="lazy">', $s);
    $s = preg_replace('/\[([^\]]+)\]\(([^)]+)\)/', '<a href="$2">$1</a>', $s);
    $s = preg_replace('/\*\*([^*]+)\*\*/', '<strong>$1</strong>', $s);
    $s = preg_replace('/\*([^*]+)\*/', '<em>$1</em>', $s);
    return $s;
}

// ------------------------- TEMPLATES -----------------------------

// Feuille de style unique, écrite dans dist/assets/style.css et liée
// par toutes les pages (mise en cache navigateur + a11y : contrastes
// WCAG AA, focus clavier visible). $theme : palette par site.
function site_css(array $theme = [], string $siteDir = ''): string
{
    $t = array_merge([
        'accent'      => '#1e40af',
        'accent_dark' => '#1a368f',
        'ink'         => '#1c1e21',
        'bg'          => '#fcfcfa',
        'muted'       => '#565b63',
    ], $theme);

    $root = ':root { --accent:' . $t['accent'] . '; --accent-dark:' . $t['accent_dark']
          . '; --ink:' . $t['ink'] . '; --bg:' . $t['bg'] . '; --muted:' . $t['muted'] . "; }\n";

    // ---- CSS du site, en cascade de résolution :
    // 1. sites/<nom>/assets/style/style.css : feuille COMPLÈTE propre au
    //    site. Un dossier de site copié-collé embarque son style ; si le
    //    style d'un site plaît à un autre, on duplique juste le fichier.
    //    AUCUNE couleur dedans : la palette vit dans config.php et est
    //    injectée par les variables :root ci-dessus -> dupliquer un css
    //    d'un site à l'autre ne demande aucune modification.
    // 2. themes/base.css (ou themes/<x>.css via 'theme' => ['css' => ...]) :
    //    feuille commune du dépôt, utilisée quand le site n'a pas la sienne.
    // NB : le dossier assets/style/ est ignoré par process_assets (qui ne
    // scanne que la racine de assets/) -> pas de copie parasite dans dist.
    $candidates = [];
    if ($siteDir !== '') {
        $candidates[] = $siteDir . '/assets/style/style.css';
    }
    $candidates[] = __DIR__ . '/themes/' . ($t['css'] ?? 'base.css');
    $css = false;
    $cssFile = '';
    foreach ($candidates as $c) {
        if (is_file($c)) { $cssFile = $c; $css = file_get_contents($c); break; }
    }
    if ($css === false) {
        fwrite(STDERR, "ERREUR : aucun CSS trouvé (cherchés : "
            . implode(' | ', $candidates) . ").\n");
        exit(1);
    }

    return $root . $css;
}

// -------- Icônes SVG (sprite généré, jeton %%ICON:nom%%) --------
// Dossier maître : <repo>/assets/icons/<nom>.svg (une icône par fichier).
// Chaque site peut surcharger une icône : sites/<nom>/assets/icons/<nom>.svg.
define('ICONS_DIR', __DIR__ . '/assets/icons');

// Fabrique le sprite pour une liste d'icônes : ne contient QUE celles
// réellement utilisées par le site. Retourne '' si aucune.
function build_icon_sprite(array $names, string $siteIconsDir): string
{
    $symbols = '';
    foreach (array_unique($names) as $name) {
        $file = (is_file("$siteIconsDir/$name.svg") ? $siteIconsDir : ICONS_DIR) . "/$name.svg";
        if (!is_file($file)) {
            fwrite(STDERR, "AVERTISSEMENT : icône inconnue « $name » (pas de $name.svg au maître).\n");
            continue;
        }
        $inner = trim((string) file_get_contents($file));
        // Le <svg> du maître ne sert que de coquille : on n'embarque que le contenu.
        $inner = preg_replace('#^<svg[^>]*>|</svg>$#', '', $inner) ?? $inner;
        // NB : aucun attribut de couleur ici — la couleur de trait est
        // calculée au build (contraste du thème) et posée en style inline
        // sur le <svg> : un attribut stroke l'emporterait sur l'héritage.
        $symbols .= "\n  <symbol id=\"icon-$name\" viewBox=\"0 0 24 24\">$inner</symbol>";
    }
    return $symbols === '' ? '' : "<svg xmlns=\"http://www.w3.org/2000/svg\" style=\"display:none\">$symbols\n</svg>\n";
}

// ---------- Contraste WCAG : choisir la couleur d'icône au build ----------
// Le builder connaît le fond réel de chaque contexte (section claire =
// --bg, section sombre .dark = --ink) et la palette du site (config theme).
// Pour chaque fond, on choisit la couleur de palette au contraste
// maximal avec ce fond : jamais d'icône noire sur fond noir.
function icon_luminance(string $hex): float
{
    $hex = ltrim(trim($hex), '#');
    if (strlen($hex) === 3) $hex = implode('', array_map(fn($c) => $c . $c, str_split($hex)));
    if (strlen($hex) < 6) return 0.0;
    $rgb = [hexdec(substr($hex, 0, 2)), hexdec(substr($hex, 2, 2)), hexdec(substr($hex, 4, 2))];
    $lin = array_map(
        function (float $v): float {
            $c = $v / 255.0;
            return $c <= 0.03928 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4;
        },
        $rgb
    );
    return 0.2126 * $lin[0] + 0.7152 * $lin[1] + 0.0722 * $lin[2];
}

function icon_contrast(string $a, string $b): float
{
    $la = icon_luminance($a);
    $lb = icon_luminance($b);
    [$hi, $lo] = $la >= $lb ? [$la, $lb] : [$lb, $la];
    return ($hi + 0.05) / ($lo + 0.05);
}

// Parmi les couleurs du thème (+ garde-fous noir/blanc si la palette est
// trop pauvre), renvoie celle qui contraste le plus avec $bg.
function icon_pick_color(string $bg, array $theme): string
{
    $candidates = array_values(array_filter(array_unique([
        $theme['ink'] ?? '', $theme['bg'] ?? '',
        $theme['accent'] ?? '', $theme['accent_dark'] ?? '',
        '#000000', '#ffffff',
    ]), fn($c) => $c !== '' && strcasecmp($c, $bg) !== 0));
    usort($candidates, fn(string $x, string $y) => icon_contrast($y, $bg) <=> icon_contrast($x, $bg));
    return $candidates[0] ?? '#000000';
}

// Jeton %%ICON:nom%% -> <svg><use>, avec le préfixe de profondeur de la page
// (même logique que %%ASSET:) et la couleur de trait calculée selon le fond
// de la section courante (claire ou .dark). L'icône est décorative :
// aria-hidden — l'information reste portée par le texte.
function icon_html(string $name, string $prefix, string $stroke): string
{
    // Version du sprite (cache-busting) : le navigateur recharge le sprite
    // dès que son contenu change, malgré le cache 30 j des assets.
    $v = $GLOBALS['ICON_SPRITE_V'] ?? '';
    // Les attributs de présentation sont volontairement sur le <svg> :
    // même si style.css est en cache (ancienne version sans la règle
    // .icon), l'icône garde sa taille (1em) et sa couleur — un SVG sans
    // fill:none se remplit de NOIR et sans width/height devient énorme.
    return '<svg class="icon icon-' . htmlspecialchars($name) . '"'
         . ' width="1em" height="1em" viewBox="0 0 24 24" fill="none"'
         . ' stroke="' . htmlspecialchars($stroke) . '" stroke-width="2"'
         . ' stroke-linecap="round" stroke-linejoin="round"'
         . ' aria-hidden="true" focusable="false">'
         . '<use href="' . $prefix . 'assets/icons.svg'
         . ($v !== '' ? '?v=' . $v : '')
         . '#icon-' . htmlspecialchars($name) . '"></use></svg>';
}

// Remplace tous les %%ICON:nom%% en suivant le contexte : chaque ouverture
// de <section class="sec ..."> met à jour le fond courant (sombre si la
// classe contient "dark"). Les sections ne s'emboîtent pas (une par <h2>),
// le suivi séquentiel est exact.
function rewrite_icon_tokens(string $html, string $prefix, string $onLight, string $onDark): string
{
    $dark = false;
    return preg_replace_callback(
        '/(<section class="sec[^"]*">)|(%%ICON:([a-z0-9-]+)%%)/',
        function (array $m) use ($prefix, $onLight, $onDark, &$dark): string {
            if ($m[1] !== '') {
                $dark = str_contains($m[1], 'dark');
                return $m[1];
            }
            return icon_html($m[3], $prefix, $dark ? $onDark : $onLight);
        },
        $html
    ) ?? $html;
}

// Lien téléphone anti-robots : le numéro est encodé en entités HTML
// décimales (&#48; = 0…). Le navigateur le décode et compose l'appel
// en mobile ; un scanner de HTML brut ne voit que des entités.
function phone_html(array $CONFIG): string
{
    if (empty($CONFIG['phone']) || empty($CONFIG['phone_tel'])) {
        return '';
    }
    // Un seul passage : chaque caractère (espace compris) devient une entité décimale.
    // L'espace ressort naturellement en &#32;, illisible pour un scanner, parfait pour le navigateur.
    $enc = fn(string $s) => implode('', array_map(
        fn($c) => '&#' . ord($c) . ';', preg_split('//u', $s, -1, PREG_SPLIT_NO_EMPTY) ?: []));
    return '<a class="phone" href="tel:' . $enc($CONFIG['phone_tel']) . '">'
         . $enc($CONFIG['phone']) . '</a>';
}

// Menu de navigation : rendu du tableau 'menu' de config.php.
// Entrée interne :  ['label' => 'Services', 'slug' => 'services']
// Entrée externe :  ['label' => 'GitHub', 'href' => 'https://…', 'external' => true]
function menu_html(array $menu, string $root): string
{
    $html = '';
    foreach ($menu as $item) {
        if (!empty($item['href'])) {
            $ext = !empty($item['external']) ? ' rel="noopener"' : '';
            $html .= '<a href="' . htmlspecialchars($item['href']) . '"' . $ext . '>'
                   . htmlspecialchars($item['label']) . '</a>';
        } else {
            $href = $root . (($item['slug'] ?? '') === '' ? '' : $item['slug'] . '/');
            $html .= '<a href="' . $href . '">' . htmlspecialchars($item['label']) . '</a>';
        }
    }
    return $html;
}

function layout(string $title, string $description, string $body, array $config, ?string $og_image = null, string $root = '', string $sidebar = '', array $breadcrumbs = []): string
{
    $url = $config['site_url'];
    $og_image ??= "$url/assets/avatar.jpg";
    $phone = phone_html($config);
    // Taille du logo de la variante logo-center (config 'nav' => ['logo_size' => …]).
    // Défaut 60, comme le layout standard.
    $logo_size = (int) ($config['nav']['logo_size'] ?? 60);

    // Fil d'Ariane : inséré en haut de la colonne principale
    if ($breadcrumbs) {
        $body = crumbs_html($breadcrumbs, $root) . $body;
    }
    $crumb_script = $breadcrumbs ? '<script type="application/ld+json">' . crumbs_jsonld($breadcrumbs, $url) . '</script>' : '';

    // Marque et menu : issus de config.php ; à défaut, marque = nom du site.
    $brand_html = $config['brand_html']
        ?? '<span>' . htmlspecialchars($config['site_name']) . '</span>';
    $brand_alt  = $config['brand_alt'] ?? 'Logo';
    $nav = menu_html($config['menu'] ?? [], $root);
    // Nav : par défaut marque à gauche, nav centrée, CTA à droite.
    // Variante « logo-center » (config : nav_layout + nav[left/right]) :
    // DOM conforme au thème de base — marque (logo seul) en zone 1,
    // TOUS les liens en zone 2 (panneau burger en mobile), zone 3 = burger.
    // Desktop : le logo est centré et déborde via le CSS du site
    // (position:absolute + column-gap central), mobile : comportement
    // burger standard du thème, aucune contorsion.
    if (($config['nav_layout'] ?? '') === 'logo-center' && !empty($config['nav'])) {
        $brand_h1  = '<h1 class="brand brand-logo-center"><a href="'
                   . htmlspecialchars($config['site_url']) . '/"><img class="logo" src="'
                   . htmlspecialchars($root . 'assets/' . $config['favicon'])
                   . '" alt="' . $brand_alt . '" width="' . $logo_size . '" height="' . $logo_size . '"></a></h1>';
        $nav_menu  = '<span class="nav-group nav-group-left">'
                   . menu_html($config['nav']['left'] ?? [], $root) . '</span>'
                   . '<span class="nav-group nav-group-right">'
                   . menu_html($config['nav']['right'] ?? [], $root) . '</span>';
        $nav_right = '';
    } else {
        $brand_h1  = '<h1 class="brand"><a href="' . htmlspecialchars($config['site_url']) . '/'
                   . '"><img class="logo" src="'
                   . htmlspecialchars($root . 'assets/' . $config['favicon'])
                   . '" alt="' . $brand_alt . '" width="60" height="60"> ' . $brand_html . '</a></h1>';
        $nav_menu  = $nav;
        $nav_right = '';
    }
    // CTA (zone droite de l'en-tête) : optionnel.
    // Externe/mailto : ['label' => 'Devis gratuit', 'href' => 'mailto:contact@…']
    // Interne :        ['label' => 'Contact', 'href' => 'contact/']
    $cta = '';
    if (!empty($config['cta'])) {
        $ctaHref = $config['cta']['href'] ?? '';
        if (!str_contains($ctaHref, '://') && !str_starts_with($ctaHref, 'mailto:')) {
            $ctaHref = $root . ltrim($ctaHref, '/');
        }
        $cta = '<a class="cta" href="' . htmlspecialchars($ctaHref) . '">'
            . htmlspecialchars($config['cta']['label'] ?? 'Contact') . '</a>';
    }

    // Lien « Laisser un avis » (brique avis v2.4) : présent sur TOUTES les
    // pages (footer) dès que la config fournit 'review_url'. Sortant,
    // rel=noopener, zéro JS tiers — cohérent avec le zéro traceur.
    $review_link = !empty($config['review_url'])
        ? '<p class="foot-review"><a rel="noopener" href="'
          . htmlspecialchars($config['review_url']) . '">★★★★★ Laisser un avis Google</a></p>'
        : '';

    // Bouton burger (mobile uniquement, masqué en CSS au-delà de 800px) :
    // deux SVG inline — hamburger (ouvert) et croix (fermé) — pilotés par
    // aria-expanded, le JS du layout fait la bascule. Zéro dépendance.
    $burger = '<button class="burger" type="button" aria-expanded="false" aria-controls="nav-menu" aria-label="Ouvrir le menu">'
        . '<svg class="icon-open" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>'
        . '<svg class="icon-close" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><line x1="5" y1="5" x2="19" y2="19"/><line x1="19" y1="5" x2="5" y2="19"/></svg>'
        . '</button>';

    $hasSidebar = trim($sidebar) !== '';
    $sidebar_html = $hasSidebar
        ? '<aside class="sidebar">' . $sidebar . '</aside>'
        : '';
    // Sans sidebar : classe layout-single -> le contenu occupe toute la largeur
    $layoutClass = $hasSidebar ? 'layout' : 'layout layout-single';

    $footer_nav = menu_html($config['menu'] ?? [], $root);

    // [v2.2] Flux RSS : URL ABSOLUE (un seul flux, servi à la racine du
    // site — un chemin relatif cassait sur les pages de profondeur > 0,
    // d'où les /tag/x/feed.xml en 404 remontés par Search Console) et
    // émis uniquement si le flux est réellement généré (site avec
    // articles : has_feed, calculé dans build_site).
    $feed_link = !empty($config['has_feed'])
        ? '    <link rel="alternate" type="application/rss+xml" href="' . $config['site_url'] . '/feed.xml" title="' . $config['site_name'] . '">' . "\n"
        : '';

    // [v2.2] Liens légaux du footer : UNIQUEMENT les pages réellement
    // servies. La liste est calculée dans build_site (footer_legal_links)
    // selon les pages .md du site ; à défaut (appel direct), on retombe
    // sur mentions-legales, toujours présente (auto-générée par défaut).
    $legal_nav = '';
    $legal_links = $config['footer_legal_links'] ?? [
        ['slug' => 'mentions-legales', 'label' => 'Mentions légales'],
    ];
    foreach ($legal_links as $ll) {
        $legal_nav .= '                <a href="' . $root . htmlspecialchars($ll['slug']) . '/">'
            . htmlspecialchars($ll['label']) . "</a>\n";
    }

    // Données structurées optionnelles (JSON-LD) fournies par config.php
    // [v2.5] : build_site y dépose le schéma d'entité org_jsonld(config)
    // -> le bloc est émis dans le <head> de TOUTES les pages.
    $jsonld = !empty($config['jsonld'])
        ? '<script type="application/ld+json">'
          . json_encode($config['jsonld'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)
          . '</script>'
        : '';

    $footer_note = $config['footer_note'] ?? $config['author'];

    // Footer : année du copyright + ligne légale optionnelle (ex. SIRET,
    // localisation) fournie par config.php ('legal_line'). Absente = rien.
    $year = date('Y');
    $legal_line = trim((string) ($config['legal_line'] ?? ''));

    // CSS de décoration du site (sites/<nom>/assets/css/*.css, copiés par
    // build_site) : liés APRÈS le cœur -> peuvent surcharger la cascade.
    $css_links = '';
    foreach (($config['css_files'] ?? []) as $cssFile) {
        $v = $config['css_files_v'][$cssFile] ?? '';
        $css_links .= '    <link rel="stylesheet" href="' . $root . 'assets/css/'
                    . htmlspecialchars($cssFile) . ($v !== '' ? "?v=$v" : '') . "\">\n";
    }

    return <<<HTML
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>$title</title>
    <meta name="description" content="$description">
    <link rel="canonical" href="$url/">
    $jsonld
    <meta property="og:type" content="website">
    <meta property="og:title" content="$title">
    <meta property="og:description" content="$description">
    <meta property="og:image" content="$og_image">
    <meta name="twitter:card" content="summary">
$feed_link    <link rel="icon" href="{$root}assets/{$config['favicon']}" type="image/webp">
    <link rel="stylesheet" href="{$root}assets/style.css?v={$config['style_v']}">
$css_links    $crumb_script
</head>
<body>
<header>
    <div class="wrap header-inner">
        {$brand_h1}
        <nav class="nav-center" id="nav-menu">{$nav_menu}<span class="nav-cta-menu">$cta</span></nav>
        <div class="nav-cta">{$nav_right}$cta $burger</div>
    </div>
</header>
<div class="wrap">
    <div class="$layoutClass">
    <main>
    $body
    </main>
    $sidebar_html
    </div>
    <script>
    // Seul JS du site : replie la sidebar en burger sur mobile (état par défaut).
    if (matchMedia('(max-width:800px)').matches) {
        document.querySelectorAll('.sb-menu').forEach(function (d) { d.open = false; });
    }
    // Menu burger de la nav (mobile) : ouverture/fermeture + refermer au clic sur un lien.
    (function () {
        var burger = document.querySelector('.burger');
        var menu = document.getElementById('nav-menu');
        if (!burger || !menu) return;
        burger.addEventListener('click', function () {
            var open = menu.classList.toggle('open');
            burger.setAttribute('aria-expanded', open);
            burger.setAttribute('aria-label', open ? 'Fermer le menu' : 'Ouvrir le menu');
        });
        menu.addEventListener('click', function (e) {
            if (e.target.closest('a')) {
                menu.classList.remove('open');
                burger.setAttribute('aria-expanded', 'false');
                burger.setAttribute('aria-label', 'Ouvrir le menu');
            }
        });
    })();
    </script>
    </div><!-- /.wrap : le footer spanse toute la largeur de la page -->
    <footer>
     <div class="wrap">
        <div class="foot-grid">
            <div class="foot-brand">
                <strong class="foot-logo"><img class="logo" src="{$root}assets/{$config['favicon']}" alt="$brand_alt" width="72" height="72"> $brand_html</strong>
                <p>$footer_note</p>
                <p class="foot-badges">Aucun cookie · Aucun traceur · Hébergé en France</p>
            </div>
            <nav class="foot-col" aria-label="Navigation de pied de page">
                <h3>Le site</h3>
                $footer_nav
$legal_nav            </nav>
            <div class="foot-col">
                <h3>Parlons-en</h3>
                <p class="foot-mail"><a href="mailto:{$config['email']}">{$config['email']}</a><br>{$phone} — lun.–ven. 9 h–18 h<br>Réponse sous 24 h ouvrées</p>
                {$review_link}
                $cta
            </div>
        </div>
        <div class="foot-bar">
            <span>© $year {$config['site_name']} — {$config['author']}</span>
            <span>$legal_line</span>
        </div>
     </div>
    </footer>
</body>
</html>
HTML;
}

// ------------------- TRAITEMENT DES IMAGES -----------------------
// Redimensionne (1500 px max) et convertit en WebP sans renommage.
// Retourne la table de correspondance : "atelier.jpg" => "atelier.webp"

define('IMG_MAX_WIDTH', 1500);
define('IMG_WEBP_QUALITY', 82);

function process_assets(string $srcDir, string $dstDir): array
{
    $map = [];
    if (!is_dir($srcDir)) return $map;
    if (!is_dir($dstDir)) @mkdir($dstDir, 0775, true);
    if (!function_exists('imagewebp')) {
        fwrite(STDERR, "AVERTISSEMENT : GD/WebP absent (php-gd), images copiées sans conversion.\n");
        foreach (scandir($srcDir) ?: [] as $f) {
            if (is_file("$srcDir/$f")) { copy("$srcDir/$f", "$dstDir/$f"); }
        }
        return $map;
    }

    foreach (scandir($srcDir) ?: [] as $f) {
        $path = "$srcDir/$f";
        if (!is_file($path)) continue;
        $ext = strtolower(pathinfo($f, PATHINFO_EXTENSION));

        // SVG : copie directe, rien à optimiser
        if ($ext === 'svg') { copy($path, "$dstDir/$f"); continue; }

        if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'])) continue;

        $src = match ($ext) {
            'png'    => imagecreatefrompng($path),
            'webp'   => imagecreatefromwebp($path),
            default  => imagecreatefromjpeg($path),
        };
        if (!$src) { fwrite(STDERR, "AVERTISSEMENT : image illisible : $f\n"); continue; }

        // Redimension si trop large
        $w = imagesx($src); $h = imagesy($src);
        if ($w > IMG_MAX_WIDTH) {
            $nw = IMG_MAX_WIDTH;
            $nh = (int) round($h * $nw / $w);
            $dst = imagecreatetruecolor($nw, $nh);
            imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);
            imagedestroy($src);
            $src = $dst;
        }

        $name = pathinfo($f, PATHINFO_FILENAME);
        $webp = "$dstDir/$name.webp";
        imagewebp($src, $webp, IMG_WEBP_QUALITY);
        imagedestroy($src);

        $map[$f] = "$name.webp";
    }

    // Polices auto-hébergées : assets/fonts/ -> dist/assets/fonts/ (copie
    // directe, woff2 déjà optimisé — le CSS référence fonts/<nom>.woff2)
    if (is_dir("$srcDir/fonts")) {
        if (!is_dir("$dstDir/fonts")) @mkdir("$dstDir/fonts", 0775, true);
        foreach (scandir("$srcDir/fonts") ?: [] as $f) {
            if (is_file("$srcDir/fonts/$f")) copy("$srcDir/fonts/$f", "$dstDir/fonts/$f");
        }
    }
    return $map;
}

// Réécrit les URLs d'images du Markdown en jetons neutres : le chemin
// final (relatif, adapté à la profondeur de la page) est résolu au
// rendu. Convention : référencer "assets/nom.jpg" depuis le Markdown.
function rewrite_asset_urls(string $html, array $map): string
{
    foreach ($map as $orig => $webp) {
        // Jeton SANS marqueur de fin : le rendu remplace '%%ASSET:' seul,
        // un marqueur de fin resterait collé au nom de fichier (bug v1-v3).
        $html = str_replace("assets/$orig", "%%ASSET:$webp", $html);
    }
    return $html;
}

// Fil d'Ariane : HTML visible + données structurées BreadcrumbList.
// $items : [['label' =>, 'rel' => chemin relatif, 'abs' => URL absolue]]
// Le dernier élément (page courante) est un texte simple, pas un lien.
function crumbs_html(array $items, string $root): string
{
    // Doublon « Accueil » : les tableaux d'appel contiennent souvent déjà
    // une entrée Accueil, que ce helper préfixe aussi -> on la retire.
    while (($items[0]['label'] ?? '') === 'Accueil') array_shift($items);
    $html = '<nav class="crumbs"><a href="' . $root . '">Accueil</a>';
    $last = array_pop($items);
    foreach ($items as $it) {
        $html .= '<span class="sep">›</span><a href="' . $it['rel'] . '">' . htmlspecialchars($it['label']) . '</a>';
    }
    $html .= '<span class="sep">›</span><span>' . htmlspecialchars($last['label']) . '</span></nav>';
    return $html;
}

function crumbs_jsonld(array $items, string $siteUrl): string
{
    // Même règle que crumbs_html : pas de « Accueil » en double dans le JSON-LD.
    while (($items[0]['label'] ?? '') === 'Accueil') array_shift($items);
    $list = [[
        '@type' => 'ListItem', 'position' => 1,
        'name' => 'Accueil', 'item' => $siteUrl . '/',
    ]];
    $pos = 2;
    foreach ($items as $it) {
        $entry = ['@type' => 'ListItem', 'position' => $pos++, 'name' => $it['label']];
        if (!empty($it['abs'])) $entry['item'] = $it['abs'];
        $list[] = $entry;
    }
    return json_encode([
        '@context' => 'https://schema.org',
        '@type' => 'BreadcrumbList',
        'itemListElement' => $list,
    ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
}

/* ---- JSON-LD entité (v2.5) -------------------------------------
   Schéma LocalBusiness / ProfessionalService / Organization calculé
   depuis config.php, déposé dans $config['jsonld'] par build_site :
   layout() l'émet dans le <head> de TOUTES les pages (index, articles,
   pages, listes, 404, mentions légales). Chaque site décrit ainsi
   lui-même partout — moteur de recherche ET IA (GEO).
   Clés absentes de config.php = omises. area_served (liste de villes)
   devient des objets City. Les avis (reviews.json) sont fusionnés par
   l'index dans ce même schéma -> un seul bloc, jamais de doublon. */
function org_jsonld(array $CONFIG): array
{
    $jsonld = [
        '@context'    => 'https://schema.org',
        '@type'       => $CONFIG['schema_type'] ?? 'Organization',
        '@id'         => $CONFIG['site_url'] . '/#entreprise',
        'name'        => $CONFIG['site_name'],
        'url'         => $CONFIG['site_url'] . '/',
        'email'       => $CONFIG['email'],
        'description' => $CONFIG['description'],
    ];
    $geo_keys = [
        'telephone'    => $CONFIG['telephone'] ?? null,
        'foundingDate' => $CONFIG['founded'] ?? null,
        'priceRange'   => $CONFIG['price_range'] ?? null,
        'address'      => $CONFIG['address'] ?? null,
        'founder'      => isset($CONFIG['author'])
            ? ['@type' => 'Person', 'name' => $CONFIG['author']] : null,
        'sameAs'       => $CONFIG['same_as'] ?? null,
    ];
    foreach ($geo_keys as $k => $v) {
        if ($v !== null) { $jsonld[$k] = $v; }
    }
    // areaServed : ['Vitré', ...] -> [{'@type':'City','name':'Vitré'}, ...]
    if (!empty($CONFIG['area_served'])) {
        $jsonld['areaServed'] = array_map(
            fn($v) => is_array($v) ? $v : ['@type' => 'City', 'name' => $v],
            (array) $CONFIG['area_served']
        );
    }
    return $jsonld;
}

// --------------------------- BUILD D'UN SITE ----------------------

function build_site(string $name, string $siteDir): int
{
    $configFile = "$siteDir/config.php";
    if (!is_file($configFile)) {
        fwrite(STDERR, "AUCUN config.php dans $siteDir, site ignoré.\n");
        return 1;
    }
    $CONFIG = require $configFile;

    // Chemins normalisés : un site = un dossier, un dist par site.
    $CONFIG['content_dir'] = $siteDir . '/content';
    $out = $siteDir . '/dist';
    if (!isset($CONFIG['favicon'])) $CONFIG['favicon'] = 'favicon.webp';

    @mkdir("$out/article", 0775, true);

    // Les images sont traitées AVANT de parser : la table de
    // correspondance sert ensuite à réécrire les URLs dans le HTML généré.
    $assetMap = process_assets("$siteDir/assets", "$out/assets");

    // style.css thémé par site
    if (!is_dir("$out/assets")) @mkdir("$out/assets", 0775, true);
    file_put_contents("$out/assets/style.css", site_css($CONFIG['theme'] ?? [], $siteDir));
    // Cache-busting : les assets sont cachés 30 j côté nginx, donc l'URL
    // du CSS porte l'empreinte de son contenu. Un seul octet qui change ->
    // nouvelle URL -> le navigateur (même un iPhone avec son vieux cache)
    // recharge la feuille. Indispensable tant qu'on déploie par rsync.
    $CONFIG['style_v'] = substr(md5_file("$out/assets/style.css"), 0, 8);

    // CSS de décoration par site : tout sites/<nom>/assets/css/*.css est
    // copié vers dist/assets/css/ et lié APRÈS le cœur dans le <head>.
    // Le cœur (généré : tokens + structure) reste commun aux sites, le
    // fichier du site arrive après dans la cascade et peut donc tout
    // surcharger. Découpage futur : un themes/ partagé le jour où deux
    // clients réclament le même look.
    $CONFIG['css_files'] = [];
    $CONFIG['css_files_v'] = [];
    if (is_dir("$siteDir/assets/css")) {
        if (!is_dir("$out/assets/css")) @mkdir("$out/assets/css", 0775, true);
        foreach (glob("$siteDir/assets/css/*.css") ?: [] as $cssFile) {
            $cssName = basename($cssFile);
            copy($cssFile, "$out/assets/css/$cssName");
            $CONFIG['css_files'][] = $cssName;
            $CONFIG['css_files_v'][$cssName] = substr(md5_file($cssFile), 0, 8);
        }
    }

    // Favicon / logo : process_assets convertit l'image en .webp — on référence
    // le nom converti, en RESPECTANT la valeur choisie dans config.php.
    // (Bug v1 corrigé : la valeur n'est plus écrasée par favicon.webp.)
    $fav = $CONFIG['favicon'];
    foreach ($assetMap as $orig => $webp) {
        if ($orig === $fav || $webp === $fav) { $CONFIG['favicon'] = $webp; break; }
    }

    /* ---- Articles ---- */
    $articles = [];
    foreach (glob($CONFIG['content_dir'] . '/*.md') ?: [] as $file) {
        $a = parse_article($file, $CONFIG);
        if ($a) $articles[] = $a;
    }
    // Du plus récent au plus ancien
    usort($articles, fn($a, $b) => strcmp($b['date'], $a['date']));

    /* ---- Pages statiques (vitrine) ---- */
    $pages = [];
    foreach (glob($CONFIG['content_dir'] . '/pages/*.md') ?: [] as $file) {
        $p = parse_page($file, $CONFIG);
        if ($p) $pages[] = $p;
    }

    if (!$articles && !$pages) {
        fwrite(STDERR, "Aucun article ni page dans {$CONFIG['content_dir']} pour le site « $name ».\n");
        return 1;
    }

    // Réécriture des images : le frontmatter garde le nom final (webp),
    // le corps Markdown est converti en jetons résolus au rendu.
    foreach ($articles as &$a) {
        $a['image'] = isset($assetMap[$a['image']]) ? $assetMap[$a['image']] : $a['image'];
        $a['body_html'] = rewrite_asset_urls($a['body_html'], $assetMap);
    }
    unset($a);
    foreach ($pages as &$p) {
        $p['image'] = isset($assetMap[$p['image']]) ? $assetMap[$p['image']] : $p['image'];
        $p['body_html'] = rewrite_asset_urls($p['body_html'], $assetMap);
    }
    unset($p);

    /* ---- Icônes : collecte des %%ICON:nom%% réellement utilisés par ce
       site, puis génération du sprite minimal vers dist/assets/icons.svg.
       Un site sans jeton (ex. le blog) ne génère rien et ne consomme rien. */
    $iconNames = [];
    foreach ($pages as $p) {
        if (preg_match_all('/%%ICON:([a-z0-9-]+)%%/', $p['body_html'], $m)) {
            $iconNames = array_merge($iconNames, $m[1]);
        }
    }
    foreach ($articles as $a) {
        if (preg_match_all('/%%ICON:([a-z0-9-]+)%%/', $a['body_html'], $m)) {
            $iconNames = array_merge($iconNames, $m[1]);
        }
    }
    $sprite = build_icon_sprite($iconNames, $siteDir . '/assets/icons');
    if ($sprite !== '') {
        file_put_contents("$out/assets/icons.svg", $sprite);
        // Cache-busting du sprite (les assets sont cachés 30 j côté nginx).
        $GLOBALS['ICON_SPRITE_V'] = substr(md5($sprite), 0, 8);
    }

    /* ---- Couleur des icônes : calculée AU BUILD à partir de la palette.
       Fond des sections claires = --bg, fond des sections .dark = --ink.
       Pour chaque fond, la couleur de palette au contraste WCAG maximal
       est choisie (sur Embase64 : anthracite sur ivoire, ivoire sur
       anthracite, ≈ 15.7:1 chacun). Un thème futur ne demande aucune
       règle CSS : le build calcule, le navigateur affiche. */
    $theme = $CONFIG['theme'] ?? [];
    $iconOnLight = icon_pick_color($theme['bg'] ?? '#fcfcfa', $theme);
    $iconOnDark  = icon_pick_color($theme['ink'] ?? '#1c1e21', $theme);

    /* ---- Page d'index issue d'une page « accueil » (vitrine) ---- */
    $homePage = null;
    foreach ($pages as $i => $p) {
        if ($p['slug'] === 'accueil') { $homePage = $p; unset($pages[$i]); break; }
    }
    $pages = array_values($pages);

    /* ---- [v2.2] Pages réellement servies : slugs + liens légaux du footer.
       Calculé ICI, avant tout rendu : index, articles, listes et 404
       utilisent la même source de vérité. Mentions légales est TOUJOURS
       dans la liste : soit le site fournit sa page .md, soit la version
       par défaut est générée plus bas. Politique de confidentialité et
       Conditions de services : uniquement si le site a une page .md —
       c'est ce qui supprime les liens de footer vers des 404. */
    $pageSlugs = array_column($pages, 'slug');
    $hasMlPage = in_array('mentions-legales', $pageSlugs, true);
    $CONFIG['footer_legal_links'] = [
        ['slug' => 'mentions-legales', 'label' => 'Mentions légales'],
    ];
    foreach ([
        ['slug' => 'politique-de-confidentialite', 'label' => 'Politique de confidentialité'],
        ['slug' => 'conditions-generales-de-services', 'label' => 'Conditions de services'],
    ] as $ll) {
        if (in_array($ll['slug'], $pageSlugs, true)) $CONFIG['footer_legal_links'][] = $ll;
    }
    // Flux RSS : annoncé dans le <head> uniquement s'il sera écrit
    // (un site vitrine sans article ne génère pas de feed.xml).
    $CONFIG['has_feed'] = $articles !== [];

    // [v2.5] Schéma d'entité JSON-LD : calculé une fois, émis dans le
    // <head> de TOUTES les pages par layout(). Les avis de l'accueil
    // y sont fusionnés plus bas -> un seul bloc LocalBusiness.
    $CONFIG['jsonld'] = org_jsonld($CONFIG);

    // Regroupement catégories / tags (articles uniquement)
    $categories = []; $allTags = [];
    foreach ($articles as $a) {
        if ($a['category']) $categories[$a['category_slug']] = ['label' => $a['category'], 'articles' => []];
        foreach ($a['tags'] as $t) $allTags[slugify($t)] = ['label' => $t, 'articles' => []];
    }
    foreach ($articles as $a) {
        if ($a['category']) $categories[$a['category_slug']]['articles'][] = $a;
        foreach ($a['tags'] as $t) $allTags[slugify($t)]['articles'][] = $a;
    }

    // Barre latérale : 3 derniers articles, catégories, tags.
    // Désactivable par site via 'show_sidebar' => false (vitrine).
    $showSidebar = $CONFIG['show_sidebar'] ?? true;
    $make_sidebar = function (string $p, bool $showBack = false) use ($articles, $categories, $allTags, $showSidebar): string {
        if (!$showSidebar) return '';
        $html = $showBack
            ? '<p><a href="' . $p . '">&larr; Tous les articles</a></p>'
            : '';
        if ($articles) {
            $html .= '<h3>Derniers articles</h3><ul>';
            foreach (array_slice($articles, 0, 3) as $a) {
                $html .= '<li><a href="' . $p . 'article/' . $a['slug'] . '/">' . htmlspecialchars($a['title']) . '</a></li>';
            }
            $html .= '</ul>';
        }
        if ($categories) {
            $html .= '<h3>Catégories</h3><ul>';
            foreach ($categories as $slug => $data) {
                $html .= '<li><a href="' . $p . 'categorie/' . $slug . '/">' . htmlspecialchars($data['label'])
                       . '</a> <span class="meta">(' . count($data['articles']) . ')</span></li>';
            }
            $html .= '</ul>';
        }
        if ($allTags) {
            $html .= '<h3>Tags</h3><p>';
            foreach ($allTags as $slug => $data) {
                $html .= '<a class="tag" href="' . $p . 'tag/' . $slug . '/">' . htmlspecialchars($data['label']) . '</a>';
            }
            $html .= '</p>';
        }
        if ($html === '') return '';
        // Burger mobile : <details> natif — replié sur mobile (voir JS du layout),
        // toujours déroulé sur desktop (summary masqué en CSS).
        return '<details class="sb-menu" open><summary>Catégories, tags & derniers articles</summary>'
             . $html . '</details>';
    };

    /* ---- Cartes d'articles réutilisées par toutes les listes ---- */
    $render_cards = function (array $list, string $p) {
        $cards = '';
        foreach ($list as $a) {
            $cover = $a['image']
                ? '<img class="cover" src="' . $p . 'assets/' . htmlspecialchars($a['image']) . '" alt="' . htmlspecialchars($a['image_alt']) . '" loading="lazy">'
                : '';
            // Carte : titre, puis texte à gauche / image à droite (le CSS
            // place l'image en colonne 2 par grid-column, quel que soit
            // l'ordre du DOM — mobile : titre, image, texte empilés).
            $cards .= '<a class="card' . ($a['image'] ? '' : ' no-cover') . '" href="' . $p . 'article/' . $a['slug'] . '/">'
                . '<h2>' . htmlspecialchars($a['title']) . '</h2>'
                . $cover
                . '<span class="card-body">'
                . '<div class="meta"><time datetime="' . $a['date'] . '">' . $a['date_fr'] . '</time></div>'
                . '<p>' . htmlspecialchars($a['description']) . '</p>'
                . '</span>'
                . '</a>';
        }
        return $cards;
    };

    /* ---- Page d'index ---- */
    if ($homePage) {
        // Vitrine : la page « accueil » est la page d'index du site.
        // L'image du frontmatter s'affiche en héro au-dessus du texte.
        $body = '<article>'
            . ($homePage['image']
                ? '<img class="hero" src="assets/' . htmlspecialchars($homePage['image']) . '" alt="' . htmlspecialchars($homePage['image_alt']) . '">'
                : '')
            . rewrite_icon_tokens(
                str_replace('%%ASSET:', 'assets/', $homePage['body_html']),
                '', $iconOnLight, $iconOnDark)
            . '</article>';

        /* ---- Brique avis Google (v2.4) : content/reviews.json, statique pur.
           3 derniers en cards + le reste dans un <details> natif (zéro JS),
           + JSON-LD Review/AggregateRating (étoiles dans Google) [v2.5 :
           fusionnés dans le schéma d'entité, plus de bloc séparé].
           Alimentation : import-reviews.php (API Places, 5 avis max,
           fusion sans perte) + saisies manuelles dans le même fichier. */
        $reviews = is_file($CONFIG['content_dir'] . '/reviews.json')
            ? (json_decode((string) file_get_contents($CONFIG['content_dir'] . '/reviews.json'), true) ?: [])
            : [];
        $reviews_html = '';
        if ($reviews !== []) {
            $star = fn(int $n): string => str_repeat('★', $n) . str_repeat('☆', 5 - $n);
            // Card avis : citation tronquée à 300 caractères, note en étoiles,
            // auteur et date FR. Clés défensives (?? ...) : un avis importé à la
            // main sans champ ne casse pas le build.
            $card = fn(array $r): string => '<figure class="review">'
                . '<blockquote><p>' . htmlspecialchars(mb_substr($r['text'] ?? '', 0, 300))
                . (mb_strlen($r['text'] ?? '') > 300 ? '…' : '') . '</p></blockquote>'
                . '<figcaption>' . $star((int) ($r['rating'] ?? 5)) . ' — '
                . htmlspecialchars($r['author'] ?? 'Client Google') . ', '
                . htmlspecialchars(date('d/m/Y', strtotime($r['date'] ?? 'now'))) . '</figcaption>'
                . '</figure>';
            $top = array_slice($reviews, 0, 3);
            $rest = array_slice($reviews, 3);
            $reviews_html = '<section class="reviews"><h2>Ils goûtent, ils en parlent</h2>'
                . '<div class="reviews-grid">' . implode('', array_map($card, $top)) . '</div>';
            if ($rest !== []) {
                $reviews_html .= '<details class="reviews-more"><summary>Les ' . count($rest)
                    . ' autres avis</summary><div class="reviews-grid">'
                    . implode('', array_map($card, $rest)) . '</div></details>';
            }
            $reviews_html .= '<p class="reviews-cta"><a rel="noopener" href="'
                . htmlspecialchars($CONFIG['review_url'] ?? '#') . '">Laisser un avis Google</a></p>'
                . '</section>';
        }

        // Bande héro pleine largeur (optionnelle, config 'hero') :
        //   'hero' => [
        //     'title_html' => 'La base de votre <span>numérique</span>',  // span = cuivre
        //     'subtitle'   => '…phrase d'accroche…',
        //     'cta2'       => ['label' => 'Découvrir les services', 'href' => 'services/'],
        //   ]
        // Le CTA principal vient de config 'cta'. title_html est du HTML
        // contrôlé par la config (pas du markdown utilisateur) : pas d'échappement,
        // pour permettre le <span> cuivre.
        $hero = '';
        if (!empty($CONFIG['hero'])) {
            $h = $CONFIG['hero'];

            /* ---- Carrousel héro (optionnel, config 'hero' => ['slides' => ...]) :
               fonds photo qui se succèdent en fondu + zoom lent (Ken Burns),
               en CSS PUR : le builder écrit les delays et les @keyframes
               calculés selon le nombre de slides, aucune lib, aucun JS.
               Le texte du héro reste par-dessus, lisible (voile --ink,
               règle AA inchangée). Images dans assets/ du site.
               'slides' => [ ['image' => 'x.jpg', 'alt' => '...'], ... ]
               'slides_seconds' => 6 (durée par slide) */
            $heroSlides = '';
            $heroSlidesStyle = '';
            $slides = $h['slides'] ?? [];
            if ($slides !== []) {
                $n = count($slides);
                $dur = max(2, (int) ($h['slides_seconds'] ?? 6)); // s par slide
                $total = $n * $dur;
                $fade = min(15, (int) round(100 / $n / 4)); // % de fondu
                $on = round(100 / $n, 2);                   // fenêtre visible
                // Animation UNIQUEMENT à partir de 2 slides : avec une
                // seule image, les keyframes feraient un cycle opacity 1 -> 0
                // (image invisible en fin de cycle) et le <style> injecté
                // dans le body écraserait toute règle du site. Une slide =
                // fond statique, aucun style embarqué.
                $heroSlidesStyle = $n > 1 ? ('<style>'
                    . '.hero-band.has-slides .hero-slide { animation:heroSlide ' . $total . 's linear infinite; }'
                    . '@keyframes heroSlide { 0% { opacity:1; transform:scale(1); }'
                    . ' ' . max(0, $on - $fade) . '% { opacity:1; transform:scale(1.07); }'
                    . ' ' . $on . '% { opacity:0; transform:scale(1.07); }'
                    . ' 100% { opacity:0; transform:scale(1.07); } }'
                    . '</style>') : '';
                $i = 0;
                foreach ($slides as $s) {
                    $heroSlides .= '<figure class="hero-slide" role="img" aria-label="'
                        . htmlspecialchars($s['alt'] ?? '') . '" style="background-image:url(\''
                        . 'assets/' . htmlspecialchars($s['image'] ?? '') . '\'); animation-delay:'
                        . ($i * $dur) . 's;"></figure>';
                    $i++;
                }
            }

            $heroCta = '';
            if (!empty($CONFIG['cta'])) {
                $heroHref = $CONFIG['cta']['href'] ?? '#';
                if (!str_contains($heroHref, '://') && !str_starts_with($heroHref, 'mailto:')) {
                    $heroHref = ltrim($heroHref, '/');
                }
                $heroCta = '<a class="cta" href="' . htmlspecialchars($heroHref) . '">'
                    . htmlspecialchars($CONFIG['cta']['label'] ?? 'Contact') . '</a>';
            }
            $heroCta2 = '';
            if (!empty($h['cta2'])) {
                $heroCta2 = '<a class="cta cta-ghost" href="' . htmlspecialchars(ltrim($h['cta2']['href'] ?? '#', '/')) . '">'
                    . htmlspecialchars($h['cta2']['label'] ?? 'En savoir plus') . '</a>';
            }
            $hero = $heroSlidesStyle
                . '<section class="hero-band' . ($heroSlides !== '' ? ' has-slides' : '') . '">'
                . $heroSlides
                . '<h1 class="hero-title">' . ($h['title_html'] ?? htmlspecialchars($h['title'] ?? $CONFIG['site_name'])) . '</h1>'
                . (isset($h['subtitle']) ? '<p class="hero-sub">' . htmlspecialchars($h['subtitle']) . '</p>' : '')
                . '<p class="hero-ctas">' . $heroCta . $heroCta2 . '</p>'
                // Chevron animé : appel au scroll vers le début du contenu
                . '<a class="hero-scroll" href="#contenu" aria-label="Découvrir le contenu">&#9662;</a>'
                . '</section>'
                // Ancre cible : posée juste sous le hero, le scroll (smooth)
                // s'arrête net au début du contenu, pas sur le haut du body.
                . '<span id="contenu"></span>';
        }

        /* ---- [v2.5] Avis : FUSION dans le schéma d'entité $CONFIG['jsonld']
           (déjà calculé plus haut). Un seul bloc LocalBusiness émis dans le
           <head> par layout(), avec aggregateRating + review dedans —
           fini le double bloc LocalBusiness concurrent de la v2.4. */
        if ($reviews !== []) {
            $avg = array_sum(array_column($reviews, 'rating')) / max(1, count($reviews));
            $CONFIG['jsonld']['aggregateRating'] = ['@type' => 'AggregateRating',
                'ratingValue' => round($avg, 1), 'reviewCount' => count($reviews)];
            $CONFIG['jsonld']['review'] = array_map(fn($r) => [
                '@type' => 'Review',
                'author' => ['@type' => 'Person', 'name' => $r['author'] ?? 'Client Google'],
                'reviewRating' => ['@type' => 'Rating', 'ratingValue' => (int) ($r['rating'] ?? 5)],
                'datePublished' => $r['date'] ?? null,
                'reviewBody' => $r['text'] ?? '',
            ], array_slice($reviews, 0, 5));
        }

        file_put_contents("$out/index.html", layout(
            // SEO : title d'accueil dédié, configurable, sans toucher à la
            // marque (site_name sert au footer, au RSS, aux mentions légales).
            $CONFIG['home_title'] ?? $CONFIG['site_name'],
            $CONFIG['description'],
            $hero . $body . $reviews_html,
            $CONFIG,
            $homePage['image'] ? $CONFIG['site_url'] . '/assets/' . $homePage['image'] : null,
            '',
            $make_sidebar('')
        ));
    } else {
        /* ---- Accueil blog + pagination (10 articles par page) ---- */
        $pagesList = array_chunk($articles, 10);
        if ($pagesList === []) { $pagesList = [[]]; }
        $totalPages = count($pagesList);
        foreach ($pagesList as $i => $chunk) {
            $n = $i + 1;                 // numéro de page (1 = accueil)
            $p = $n === 1 ? '' : '../../'; // préfixe relatif selon la profondeur

            $nav = '';
            if ($totalPages > 1) {
                $prev = $n === 2 ? '' : 'page/' . ($n - 1) . '/';
                $nav = '<nav class="pagination">'
                    . ($n > 1 ? '<a href="' . $p . $prev . '">&larr; Plus récents</a>' : '<span class="disabled">&larr; Plus récents</span>')
                    . '<span>Page ' . $n . ' sur ' . $totalPages . '</span>'
                    . ($n < $totalPages ? '<a href="' . $p . 'page/' . ($n + 1) . '/">Plus anciens &rarr;</a>' : '<span class="disabled">Plus anciens &rarr;</span>')
                    . '</nav>';
            }

            $hero = $n === 1 && ($CONFIG['tagline'] ?? '') !== ''
                ? '<p class="hero-intro">' . htmlspecialchars($CONFIG['tagline']) . '</p>' : '';

            $pageHtml = layout(
                $n === 1 ? $CONFIG['site_name'] : $CONFIG['site_name'] . ' — page ' . $n,
                $CONFIG['description'],
                $hero . '<section class="cards">' . $render_cards($chunk, $p) . '</section>' . $nav,
                $CONFIG,
                $CONFIG['site_url'] . '/assets/' . ($assetMap['avatar.jpg'] ?? 'avatar.jpg'),
                $p,
                $make_sidebar($p)
            );

            if ($n === 1) {
                file_put_contents("$out/index.html", $pageHtml);
            } else {
                @mkdir("$out/page/$n", 0775, true);
                file_put_contents("$out/page/$n/index.html", $pageHtml);
            }
        }
    }

    /* ---- Pages articles ---- */
    foreach ($articles as $a) {
        $tags = implode(' ', array_map(
            fn($t) => '<a class="tag" href="../../tag/' . slugify($t) . '/">' . htmlspecialchars($t) . '</a>',
            $a['tags']
        ));
        $cat = $a['category']
            ? '<a class="tag cat" href="../../categorie/' . $a['category_slug'] . '/">' . htmlspecialchars($a['category']) . '</a>'
            : '';

        $jsonld_article = json_encode([
            '@context' => 'https://schema.org',
            '@type' => 'BlogPosting',
            'headline' => $a['title'],
            'description' => $a['description'],
            'datePublished' => $a['date'],
            'author' => ['@type' => 'Person', 'name' => $CONFIG['author']],
            'mainEntityOfPage' => $a['url'],
            'image' => $a['image'] ? $CONFIG['site_url'] . $a['image'] : null,
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        $body = '<article>'
            . '<h1>' . htmlspecialchars($a['title']) . '</h1>'
            . '<p class="meta"><time datetime="' . $a['date'] . '">' . $a['date_fr'] . '</time></p>'
            . ($a['image']
                ? '<img class="hero" src="../../assets/' . htmlspecialchars($a['image']) . '" alt="' . htmlspecialchars($a['image_alt']) . '">'
                : '')
            . rewrite_icon_tokens(
                str_replace('%%ASSET:', '../../assets/', $a['body_html']),
                '../../', $iconOnLight, $iconOnDark)
            . '<p>' . $cat . ' ' . $tags . '</p>'
            . '<p><a href="../../">&larr; Tous les articles</a></p>'
            . '</article>'
            . '<script type="application/ld+json">' . $jsonld_article . '</script>';

        $bc = [['label' => 'Accueil', 'rel' => '../../', 'abs' => $CONFIG['site_url'] . '/']];
        if ($a['category']) {
            $bc[] = ['label' => $a['category'],
                     'rel' => '../../categorie/' . $a['category_slug'] . '/',
                     'abs' => $CONFIG['site_url'] . '/categorie/' . $a['category_slug'] . '/'];
        }
        $bc[] = ['label' => $a['title'], 'rel' => '', 'abs' => $a['url']];

        $page = layout(
            $a['title'] . ' — ' . $CONFIG['site_name'],
            $a['description'],
            $body,
            $CONFIG,
            $a['image'] ? $CONFIG['site_url'] . '/assets/' . $a['image'] : null,
            '../../',
            $make_sidebar('../../', true),
            $bc
        );
        // lien canonique correct par article : on remplace dans le layout générique
        $page = preg_replace('#<link rel="canonical" href="[^"]*">#',
                             '<link rel="canonical" href="' . $a['url'] . '">', $page)
              ?? $page;

        $dir = "$out/article/" . $a['slug'];
        @mkdir($dir, 0775, true);
        file_put_contents("$dir/index.html", $page);
    }

    /* ---- Pages statiques (hors accueil) ---- */
    foreach ($pages as $p) {
        // Les pages vivent à la profondeur 1 : dist/<slug>/index.html
        $depth = '../';
        // L'image du frontmatter s'affiche en héro au-dessus du texte
        $body = '<article>'
            . ($p['image']
                ? '<img class="hero" src="' . $depth . 'assets/' . htmlspecialchars($p['image']) . '" alt="' . htmlspecialchars($p['image_alt']) . '">'
                : '')
            . rewrite_icon_tokens(
                str_replace('%%PHONE%%', phone_html($CONFIG),
                    str_replace('%%ASSET:', $depth . 'assets/', $p['body_html'])),
                $depth, $iconOnLight, $iconOnDark)
            . '</article>';

        $bc = [['label' => 'Accueil', 'rel' => $depth, 'abs' => $CONFIG['site_url'] . '/'],
               ['label' => $p['title'], 'rel' => '', 'abs' => $p['url']]];

        $page = layout(
            $p['title'] . ' — ' . $CONFIG['site_name'],
            $p['description'],
            $body,
            $CONFIG,
            $p['image'] ? $CONFIG['site_url'] . '/assets/' . $p['image'] : null,
            $depth,
            $make_sidebar($depth),
            $bc
        );
        $page = preg_replace('#<link rel="canonical" href="[^"]*">#',
                             '<link rel="canonical" href="' . $p['url'] . '">', $page)
              ?? $page;

        $dir = "$out/" . $p['slug'];
        @mkdir($dir, 0775, true);
        file_put_contents("$dir/index.html", $page);
    }

    /* ---- Pages catégories et tags ---- */
    // Rendu d'une page de liste (catégorie ou tag). $prefix : chemin relatif
    // selon la profondeur de la page ('../../' pour /categorie/x/,
    // '../' pour une URL vitrine à la racine).
    $render_list_page = function (string $label, array $list, string $title, string $filterType, string $prefix = '../../') use ($CONFIG, $out, $make_sidebar) {
        $cards = '';
        foreach ($list as $a) {
            $cover = $a['image']
                ? '<img class="cover" src="' . $prefix . 'assets/' . htmlspecialchars($a['image']) . '" alt="' . htmlspecialchars($a['image_alt']) . '" loading="lazy">'
                : '';
            $cards .= '<a class="card' . ($a['image'] ? '' : ' no-cover') . '" href="' . $prefix . 'article/' . $a['slug'] . '/">'
                . '<h2>' . htmlspecialchars($a['title']) . '</h2>'
                . $cover
                . '<span class="card-body">'
                . '<div class="meta">' . $a['date_fr'] . '</div>'
                . '<p>' . htmlspecialchars($a['description']) . '</p>'
                . '</span>'
                . '</a>';
        }
        $page = layout($title . ' — ' . $CONFIG['site_name'],
                       'Articles ' . $filterType . ' : ' . $title,
                       '<p><a class="filter-chip" href="' . $prefix . '">&#10006; Retirer le filtre</a></p>'
                       . '<h1>' . htmlspecialchars($title) . '</h1>'
                       . '<p class="meta">' . count($list) . ' article(s)</p>'
                       . '<section class="cards">' . $cards . '</section>',
                       $CONFIG, null, $prefix,
                       $make_sidebar($prefix),
                       [['label' => 'Accueil', 'rel' => $prefix, 'abs' => $CONFIG['site_url'] . '/'],
                        ['label' => $title, 'rel' => '', 'abs' => '']]);
        return $page;
    };

    // URL « vitrine » pour une catégorie : 'category_pages' =>
    // ['realisations' => 'realisations'] sert la catégorie realisations à
    // l'URL /realisations/ (profondeur 1) au lieu de /categorie/realisations/
    // (profondeur 2). Différenciation voulue : pas d'URL technique visible.
    // NB : ne pas choisir un slug déjà pris par une page statique.
    $categoryPages = $CONFIG['category_pages'] ?? [];
    // Canonical propre pour chaque page de liste (catégorie/tag) : sans
    // cette étape, le layout générique laisse le canonical de l'accueil
    // -> toutes ces pages signalent à Google être des copies de la page
    // d'accueil (contenu dupliqué, excellence SEO oblige).
    $set_canonical = function (string $page, string $url): string {
        return preg_replace('#<link rel="canonical" href="[^"]*">#',
                            '<link rel="canonical" href="' . $url . '">', $page)
               ?? $page;
    };
    foreach ($categories as $slug => $data) {
        $custom = $categoryPages[$slug] ?? null;
        $catPath = $custom ? slugify($custom) : 'categorie/' . $slug;
        $catUrl = $CONFIG['site_url'] . '/' . $catPath . '/';
        $page = $render_list_page($data['label'], $data['articles'], $data['label'],
                                  'par catégorie', $custom ? '../' : '../../');
        $dir = "$out/$catPath";
        @mkdir($dir, 0775, true);
        file_put_contents("$dir/index.html", $set_canonical($page, $catUrl));
    }
    foreach ($allTags as $slug => $data) {
        $tagUrl = $CONFIG['site_url'] . '/tag/' . $slug . '/';
        $page = $render_list_page($data['label'], $data['articles'], 'Tag : ' . $data['label'], 'par tag');
        $dir = "$out/tag/$slug";
        @mkdir($dir, 0775, true);
        file_put_contents("$dir/index.html", $set_canonical($page, $tagUrl));
    }

    /* ---- Page 404 ---- */
    file_put_contents("$out/404.html", layout(
        'Page introuvable — ' . $CONFIG['site_name'],
        'Cette page n\'existe pas ou a été déplacée.',
        '<h1>404 — Page introuvable</h1>'
        . '<p>La page que vous cherchez n\'existe pas (ou n\'existe plus).</p>'
        . '<p><a href="">&larr; Retour à l\'accueil</a></p>',
        $CONFIG, null, '', $make_sidebar('')
    ));

    /* ---- Mentions légales (LCEN) ---- */
    // v2.1 : mentions légales personnalisables par site. Si le site fournit
    // sa propre page content/pages/mentions-legales.md, elle est déjà rendue
    // par la boucle des pages statiques ci-dessus (même style : sections,
    // héro possible, fil d'Ariane, canonical propre) -> on ne génère PAS la
    // version par défaut ci-dessous. Un site sans page .md (futures
    // vitrines) garde le comportement historique.
    // NB v2.2 : $hasMlPage est calculé plus haut, AVANT le rendu de l'index,
    // car la liste des liens légaux du footer en dépend.
    if (!$hasMlPage) {
    $owner = $CONFIG['author'];
    // host_name optionnel (v2.4) : un site sans la clé retombe sur l'auteur,
    // plus de warning « Undefined array key ».
    $host = $CONFIG['host_name'] ?? $CONFIG['author'];
    $mail = $CONFIG['email'];
    $editor_status = $CONFIG['editor_status'] ?? "à titre personnel et non professionnel";
    $data_note = $CONFIG['legal_data_note']
        ?? 'Ce site ne dépose <strong>aucun cookie</strong>, n\'embarque aucun traceur (publicité,
statistiques, réseaux sociaux) et ne collecte aucune donnée via formulaire. Aucune donnée
personnelle n\'est donc traitée ni transmise à des tiers.';
    $ml_body = <<<HTML
<article>
<h1>Mentions légales</h1>

<h2>Éditeur du site</h2>
<p>Le site est édité par <strong>$owner</strong>, $editor_status.<br>
Contact : <a href="mailto:$mail">$mail</a></p>
<p>Conformément à l'article 6 de la LCEN, l'éditeur, personne physique,
choisit de ne pas publier son adresse personnelle.</p>

<h2>Hébergement</h2>
<p>Le site est <strong>auto-hébergé</strong> par l'éditeur ($host) sur un serveur privé situé en France.<br>
Directeur de la publication : $owner.</p>

<h2>Propriété intellectuelle</h2>
<p>Sauf mention contraire, les contenus de ce site (textes, illustrations, images) sont la
propriété de l'éditeur. Toute reproduction sans autorisation est interdite. Les outils
libres et morceaux de code présentés restent soumis à leurs licences d'origine.</p>

<h2>Données personnelles</h2>
<p>$data_note</p>

<h2>Liens externes</h2>
<p>Ce site contient des liens vers des sites externes dont l'éditeur n'est pas responsable.</p>
</article>
HTML;
    if (!is_dir("$out/mentions-legales")) @mkdir("$out/mentions-legales", 0775, true);
    file_put_contents("$out/mentions-legales/index.html", $set_canonical(layout(
        'Mentions légales — ' . $CONFIG['site_name'],
        'Mentions légales, hébergement et données personnelles du site ' . $CONFIG['site_name'] . '.',
        $ml_body,
        $CONFIG, null, '../', $make_sidebar(''),
        [['label' => 'Accueil', 'rel' => '', 'abs' => $CONFIG['site_url'] . '/'],
         ['label' => 'Mentions légales', 'rel' => '', 'abs' => '']]
    ), $CONFIG['site_url'] . '/mentions-legales/'));
    } // fin if (!$hasMlPage) : pas d'écrasement de la page .md du site

    /* ---- Fichiers de vérification racine (Search Console etc.) : copie directe ---- */
    foreach (glob("$siteDir/google*.html") ?: [] as $f) {
        copy($f, "$out/" . basename($f));
    }
    // llms.txt (convention pour les crawlers d'IA : Perplexity, GPTBot...)
    // : posé à la racine du site -> servi à https://<site>/llms.txt.
    if (is_file("$siteDir/llms.txt")) {
        copy("$siteDir/llms.txt", "$out/llms.txt");
    }

    /* ---- sitemap.xml ---- */
    $totalPages = 0; // pages de pagination du blog uniquement
    $paginationPages = [];
    if ($homePage === null) {
        $paginationPages = array_chunk($articles, 10);
        $totalPages = max(1, count($paginationPages));
    }
    $sitemap = '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
        . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
    $add = function (string $loc, string $date) use (&$sitemap) {
        $sitemap .= "  <url><loc>$loc</loc><lastmod>$date</lastmod></url>\n";
    };
    $add($CONFIG['site_url'] . '/', date('Y-m-d'));
    foreach ($articles as $a) $add($a['url'], $a['date']);
    foreach ($pages as $p) $add($p['url'], date('Y-m-d'));
    for ($i = 2; $i <= $totalPages; $i++) $add($CONFIG['site_url'] . '/page/' . $i . '/', date('Y-m-d'));
    foreach (array_keys($categories) as $slug) {
        // URL vitrine (category_pages) ou chemin technique par défaut
        $catPath = isset($categoryPages[$slug]) ? slugify($categoryPages[$slug]) : 'categorie/' . $slug;
        $add($CONFIG['site_url'] . '/' . $catPath . '/', date('Y-m-d'));
    }
    foreach (array_keys($allTags) as $slug) $add($CONFIG['site_url'] . '/tag/' . $slug . '/', date('Y-m-d'));
    // v2.1 : si la page .md existe, son URL est déjà ajoutée par la boucle
    // « foreach ($pages as $p) » ci-dessus -> pas de doublon dans le sitemap.
    if (!$hasMlPage) $add($CONFIG['site_url'] . '/mentions-legales/', date('Y-m-d'));
    $sitemap .= "</urlset>\n";
    file_put_contents("$out/sitemap.xml", $sitemap);

    /* ---- feed.xml (RSS) ---- */
    $rss = '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
        . '<rss version="2.0"><channel>' . "\n"
        . '  <title>' . htmlspecialchars($CONFIG['site_name']) . "</title>\n"
        . '  <link>' . $CONFIG['site_url'] . "</link>\n"
        . '  <description>' . htmlspecialchars($CONFIG['description']) . "</description>\n";
    foreach (array_slice($articles, 0, 10) as $a) {
        $rss .= "  <item>\n"
            . '    <title>' . htmlspecialchars($a['title']) . "</title>\n"
            . '    <link>' . $a['url'] . "</link>\n"
            . '    <guid>' . $a['url'] . "</guid>\n"
            . '    <pubDate>' . (new DateTime($a['date']))->format(DATE_RFC822) . "</pubDate>\n"
            . '    <description>' . htmlspecialchars($a['description']) . "</description>\n"
            . "  </item>\n";
    }
    $rss .= '</channel></rss>';
    if ($articles) file_put_contents("$out/feed.xml", $rss);

    /* ---- robots.txt ---- */
    file_put_contents("$out/robots.txt",
        "User-agent: *\nDisallow: /outils/\nSitemap: " . $CONFIG['site_url'] . "/sitemap.xml\n");

    echo "✔ site « $name » : " . count($articles) . ' article(s), '
       . count($pages) . ' page(s) — généré dans ' . $out . "\n";
    echo "  Déploiement : rsync -rav --delete $out/ user@serveur:/var/www/$name/\n";
    return 0;
}

// --------------------------- MAIN --------------------------------

$sitesDir = __DIR__ . '/sites';
$requested = $argv[1] ?? null;

$candidates = is_dir($sitesDir)
    ? array_filter(scandir($sitesDir) ?: [], fn($d) => $d[0] !== '.' && is_dir("$sitesDir/$d"))
    : [];

if ($candidates === []) {
    fwrite(STDERR, "Aucun site trouvé dans $sitesDir. Crée sites/<nom>/config.php.\n");
    exit(1);
}

if ($requested !== null) {
    if (!in_array($requested, $candidates, true)) {
        fwrite(STDERR, "Site inconnu : $requested. Sites disponibles : " . implode(', ', $candidates) . "\n");
        exit(1);
    }
    exit(build_site($requested, "$sitesDir/$requested"));
}

$failures = 0;
foreach ($candidates as $site) {
    $failures += build_site($site, "$sitesDir/$site") === 0 ? 0 : 1;
}
exit($failures === 0 ? 0 : 1);