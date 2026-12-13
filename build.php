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
 *  UTILISATION :
 *      php build.php                  tous les sites
 *      php build.php blog            un seul site
 *      php build.php embase64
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
 *  NOUVEAUTÉ v2.1 : mentions légales en page .md par site.
 *    Si content/pages/mentions-legales.md existe, elle est rendue par la
 *    boucle des pages statiques (même style : sections, héro, fil d'Ariane,
 *    canonical propre) et la version par défaut générée ici est SAUTÉE.
 *    Un site sans page .md (futures vitrines) garde la génération auto.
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
function site_css(array $theme = []): string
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

    $css = <<<CSS
        * { box-sizing:border-box; }
        html { scroll-behavior:smooth; }
        body { font:17px/1.7 system-ui,-apple-system,"Segoe UI",sans-serif; color:var(--ink); background:var(--bg); margin:0;
               /* Sticky footer : le contenu occupe au moins l'écran, le footer reste en bas */
               min-height:100vh; display:flex; flex-direction:column; }
        .wrap { flex:1; width:100%; margin:0 auto; padding:0rem 2rem; }
        /* Header sticky : la nav reste toujours accessible, mobile inclus */
        header { position:sticky; top:0; z-index:10; background:var(--bg);
                 border-bottom:2px solid var(--accent); box-shadow: 5px 5px 10px var(--accent); }
        header h1 a { color:var(--ink); text-decoration:none; display:inline-flex; align-items:center; gap:.4rem; }
        header h1 a span { color:var(--accent); }
        .logo { border-radius:6px; flex:0 0 auto; }
        /* Nav : plus lisible que le fil d'Ariane (plus grande, plus grasse) */
        nav a { color:var(--muted); text-decoration:none; margin-right:1rem; font-size:1.05rem; font-weight:600; }
        nav a:hover { color:var(--accent); }
        /* Header 3 zones dans .header-inner : marque | nav centrée | CTA.
        Le <header> lui-même est sorti de div.wrap (comme le footer) :
        bande sticky PLEINE LARGEUR — plus de couture ivoire visible
        de part et d'autre quand on fait défiler le hero. */
        .header-inner { display:grid; grid-template-columns:1fr auto 1fr; align-items:center; gap:1rem; }
        /* Marque : logo CARRÉ 60×60 + brand_html alignés sur le MÊME axe
        vertical (flex + align-items:center) — plus de vertical-align au
        pixel près. line-height:1 : la hauteur de la ligne suit le logo
        (60px), pas la typo. Pour changer la taille du logo, toucher les
        attributs width/height du <img> SEULS : l'alignement suit seul. */
        .header-inner h1 { margin:0; padding:3px; font-size:2.25rem; line-height:1; }
        .brand { justify-self:start; }
        .nav-center { justify-self:center; }
        .nav-cta { justify-self:end; display:flex; align-items:center; }
        /* Copie du CTA dans le burger : invisible sur desktop (l'original
        reste dans .nav-cta), affichée en bas du menu sur mobile. */
        .nav-cta-menu { display:none; }
        /* CTA : fond encre / texte fond — AA sur les deux palettes et sur le
        fond cuivre du footer (encre/ivoire ≈ 15.7:1). Bordure encre au repos
        (invisible sur fond encre), bordure ivoire + léger soulèvement au
        survol : la couleur reste décorative, la lisibilité ne dépend que du
        duo encre/ivoire. */
        .cta { display:inline-block; background:var(--ink); color:var(--bg); text-decoration:none;
            padding:.55rem 1.25rem; border-radius:10px; font-weight:700; font-size:1rem;
            border:2px solid var(--ink);
            transition: border-color .25s ease, transform .25s ease; }
        .cta:hover { border-color:var(--bg); transform:translateY(-2px); }
        .cta:focus-visible { outline:2px solid var(--bg); outline-offset:2px; }
        /* Survol des liens : transition douce vers la couleur d'accent */
        /* Aération du contenu : desktop uniquement (sinon ça déborde sur mobile) */
        @media (min-width:801px) { main { margin:0 13.5rem; } }
        a { transition: color .25s ease, border-color .25s ease, background-color .25s ease; }
        main a:not(.card):not(.tag):hover { color:var(--accent); text-decoration:underline; text-underline-offset:3px; }
        /* Accroche de la page d'accueil */
        .hero-intro { font-size:1.05rem; line-height:1.8; margin:0 0 2rem; padding:1.2rem 1.5rem;
                      border-left:3px solid var(--accent); background:color-mix(in srgb, var(--accent) 7%, var(--bg)); border-radius:0 8px 8px 0; }
        article h2 { margin-top:2rem; }
        /* ===== Icônes SVG (sprite généré, jeton %%ICON:nom%%) : la couleur
        est calculée AU BUILD (contraste WCAG maximal de la palette du thème)
        et posée en style inline sur chaque <svg> selon le fond de section
        (clair ou .dark). Le <symbol> ne porte PAS stroke=currentColor :
        sinon il écraserait le style inline. */
        .icon { width:1em; height:1em; vertical-align:-0.125em; margin-right:.3rem;
                fill:none; stroke-width:2; stroke-linecap:round; stroke-linejoin:round; }
        a .icon { text-decoration:none; }
        .phone { white-space:nowrap; }
        /* ===== Design system « premium pass » ===== */
        /* Police : system-ui conservée (zéro téléchargement, vitesse max,
        identité propre) — décision Embase64 du 7/12/2026. */
        /* Échelle typographique fluide : le titre hero respire */
        article h1 { font-size:clamp(2rem, 5vw, 3.2rem); line-height:1.15; letter-spacing:-.02em; margin:.5rem 0 1rem; }
        article h2 { font-size:clamp(1.5rem, 3.2vw, 2.2rem); line-height:1.2; letter-spacing:-.015em; }
        article h3 { font-size:clamp(1.15rem, 2vw, 1.35rem); }
        /* Sections : respiration + variante sombre (.dark via "## Titre {.dark}")
        Fond anthracite : texte ivoire (15.75:1 ✓), titres cuivre (5.42:1 ✓),
        liens ivoire, textes secondaires ivoire fondue — jamais de gris clair
        sur anthracite sans vérification AA. */
        .sec { padding-bottom:.8rem; }
        .sec.dark { background:var(--ink); color:var(--bg); border-radius:16px;
                    padding:1.6rem 2rem 1.8rem; margin:2.2rem 0; }
        .sec.dark > h2 { color:var(--accent); }
        .sec.dark > h2:first-child { margin-top:0; }
        .sec.dark a { color:var(--bg); }
        .sec.dark a:hover { color:var(--accent); }
        .sec.dark .meta, .sec.dark p { color:var(--bg); }
        .sec.dark .meta { opacity:.75; }
        .sec.dark strong { color:var(--bg); }
        .sec.dark img.float-left, .sec.dark img.float-right { border-radius:12px; }
        .sec.dark ul { color:var(--bg); }
        /* ===== Bande héro pleine largeur (vitrine, config 'hero') =====
        Pleine largeur malgré .wrap : le combo width:100vw + décalage
        50%/50vw fait sortir le fond du conteneur centré (astuce full-bleed),
        sans casser le header sticky. Contrastes : ivoire/anthracite 15.75:1,
        cuivre/anthracite 5.42:1 (grands titres et mots-clés uniquement). */
        .hero-band { width:100vw; margin:0 0 2.5rem; margin-left:calc(50% - 50vw);
                     background:var(--ink); color:var(--bg); text-align:center;
                     padding:3.5rem 2rem 3.2rem;
                     /* Hero plein écran : hauteur = viewport moins le
                     header (~2.5rem de compensation), titre/accroche/CTA
                     centrés verticalement, chevron d'appel au scroll
                     en bas de bande. */
                     min-height:calc(100vh - 2.5rem);
                     display:flex; flex-direction:column; justify-content:center;
                     position:relative; }
        /* Chevron animé : « descendez, il y a du contenu » — renvoie à
        l'ancre #contenu posée juste sous le hero. */
        .hero-scroll { position:absolute; bottom:1rem; left:50%;
                       transform:translateX(-50%); color:var(--bg); text-decoration:none;
                       font-size:5rem; line-height:1; opacity:.8;
                       animation:hero-bounce 2s ease-in-out infinite; }
        .hero-scroll:hover { opacity:1; }
        @keyframes hero-bounce { 0%,100% { transform:translateX(-50%) translateY(0); }
                                 50%     { transform:translateX(-50%) translateY(.4rem); } }
        @media (prefers-reduced-motion:reduce) { .hero-scroll { animation:none; } }
        .hero-band .hero-title { font-size:clamp(2.2rem, 5.5vw, 3.6rem); line-height:1.1;
                                letter-spacing:-.02em; margin:0 0 .8rem; color:var(--bg); }
        .hero-band .hero-title span { color:var(--accent); }
        .hero-band .hero-sub { font-size:clamp(1.05rem, 2vw, 1.3rem); max-width:38rem;
                               margin:0 auto 1.6rem; opacity:.85; }
        .hero-band .hero-ctas { display:flex; gap:1rem; justify-content:center; flex-wrap:wrap; margin:0; }
        /* CTA secondaire : contour ivoire sur fond anthracite */
        .cta-ghost { background:transparent; color:var(--bg); border-color:var(--bg); }
        .cta-ghost:hover { background:var(--bg); color:var(--accent); border-color:var(--bg); }
        /* Le 100vw du hero peut dépasser d'un cheveu (barre de défilement) */
        body { overflow-x:hidden; }
        /* Boutons : flèche « aller plus loin » */
        .cta::after { content:" →"; font-weight:700; }
        /* Cartes : ombre douce, relève au survol */
        .cards a.card { box-shadow:0 1px 3px color-mix(in srgb, var(--ink) 8%, transparent); }
        .cards a.card:hover { box-shadow:0 6px 18px color-mix(in srgb, var(--ink) 12%, transparent); }
        /* Séparateurs hr : trait discret, pas de bordure lourde */
        article hr { border:0; border-top:1px solid color-mix(in srgb, var(--ink) 15%, var(--bg)); margin:2.2rem 0; }
        .meta { color:var(--muted); font-size:.9rem; }
        .tag { display:inline-block; background:color-mix(in srgb, var(--ink) 8%, var(--bg)); border-radius:6px; padding:0 .5rem; font-size:.8rem; }
        a.tag { color:inherit; text-decoration:none; }
        a.tag:hover { background:var(--accent); color:#fff; }
        .tag.cat { background:color-mix(in srgb, var(--accent) 15%, var(--bg)); color:var(--accent-dark); }
        a.tag.cat:hover { background:var(--accent); }
        pre { background:color-mix(in srgb, var(--ink) 7%, var(--bg)); padding:1rem; border-radius:8px; overflow-x:auto; font-size:.9em; max-width:100%; -webkit-overflow-scrolling:touch; }
        code { background:color-mix(in srgb, var(--ink) 7%, var(--bg)); padding:.1rem .3rem; border-radius:4px; overflow-wrap:anywhere; }
        pre code { padding:0; }
        blockquote { border-left:3px solid var(--accent); margin:1.2rem 0; padding:.2rem 0 .2rem 1rem; color:var(--muted); }
        /* Tableaux : en-tête accentué (cuivre sur Embase64, bleu sur le blog) */
        table { border-collapse:collapse; margin:1.2rem 0; width:100%; }
        th, td { border:1px solid color-mix(in srgb, var(--ink) 20%, var(--bg)); padding:.4rem .6rem; text-align:left; }
        th { background:color-mix(in srgb, var(--accent) 10%, var(--bg)); border-bottom:2px solid var(--accent); color:var(--accent-dark); }
        /* Footer : bande pleine largeur couleur accent (cuivre sur Embase64,
        bleu sur le blog) — 3 colonnes puis barre légale.
        CONTRASTES WCAG AA : sur fond accent, tout le texte courant est en
        --ink (anthracite/cuivre ≈ 5.4:1). L'ivoire sur cuivre (≈ 3.3:1) ne
        convient qu'aux grands textes : jamais au texte courant, jamais aux
        liens. Les liens anthracite passent au survol par soulignement (le
        changement de couleur cuivre-sur-cuivre serait invisible).
        clear:both conservé : une image flottante ne doit jamais faire
        glisser le footer dans le trou. */
        footer { margin-top:3rem; padding:2rem 0 0; font-size:.9rem; clear:both;
                  background:var(--accent); color:var(--ink); }
        .foot-grid { display:grid; grid-template-columns:2fr 1fr 1fr; gap:2rem; padding-bottom:1.5rem; }
        /* Marque du footer : logo CARRÉ 72×72 (plus gros que la nav, c'est
        la signature) + brand_html alignés sur le même axe vertical, comme
        dans la nav (flex + align-items:center). Le <span> « 64 » passe en
        ivoire. 2.25rem bold = grand texte WCAG -> ivoire/cuivre ≈ 3.3:1
        ≥ 3:1 ✓ */
        .foot-logo { display:inline-flex; align-items:center; gap:.4rem;
                     color:var(--ink); margin-bottom:.4rem; font-size:2.25rem; line-height:1; }
        .foot-logo span { color:var(--bg); }
        .foot-brand p { margin:.3rem 0; line-height:1.6; }
        .foot-badges { font-size:.8rem; font-weight:600; }
        .foot-col h3 { font-size:.8rem; text-transform:uppercase; letter-spacing:.05em; color:var(--ink); margin:0 0 .6rem; }
        /* Liens des pages en ivoire : 1.1rem bold ≈ 18.7px = seuil WCAG du
        grand texte gras (18.66px) -> ivoire/cuivre ≈ 3.3:1 ≥ 3:1 ✓ (AA grand
        texte). Au survol : anthracite (≈ 5.4:1 ✓) + soulignement. */
        .foot-col a { display:block; color:var(--bg); text-decoration:none; padding:.2rem 0;
                      font-weight:700; font-size:1.1rem; }
        .foot-col a:hover { color:var(--ink); text-decoration:underline; text-underline-offset:3px; }
        .cta a:hover { color:var(--accent); text-decoration:underline; text-underline-offset:3px; }
        .foot-mail { margin:0 0 .8rem; line-height:1.5; }
        .foot-mail a { color:var(--ink); font-weight:600; text-decoration:none; }
        .foot-mail a:hover { text-decoration:underline; text-underline-offset:3px; }
        .foot-bar { display:flex; flex-wrap:wrap; gap:.4rem 1.5rem; justify-content:space-between;
                    border-top:1px solid color-mix(in srgb, var(--ink) 25%, var(--accent));
                    padding:.8rem 0 1.2rem; font-size:.8rem; color:var(--ink); }
        /* Cartes « réalisations » : titre sur toute la largeur, puis texte
        à gauche et image de couverture À DROITE (grille 62%/38%). Ce choix
        remplace le titre superposé : une capture d'écran contient déjà du
        texte, un titre par-dessus aurait fait « textes sur textes ». */
        .cards { display:grid; grid-template-columns:repeat(2, 1fr); gap:1rem; }
        .cards a.card { display:grid; grid-template-columns:1fr 38%; gap:0 1rem;
                        align-items:stretch;
                        color:inherit; text-decoration:none;
                        border:1px solid color-mix(in srgb, var(--ink) 15%, var(--bg));
                        border-radius:10px; padding:1rem; background:var(--bg);
                        transition: border-color .25s ease, transform .25s ease; }
        .cards a.card:hover { border-color:var(--accent); transform:translateY(-3px); }
        .cards a.card.no-cover { grid-template-columns:1fr; }
        .cards a.card > h2 { grid-column:1 / -1; margin:0 0 .3rem; font-size:1.15rem; line-height:1.35; }
        .cards a.card .card-body { grid-column:1; min-width:0; }
        .card .meta { font-size:.85rem; }
        .cards a.card p { margin:.45rem 0 0; font-size:.92rem; color:var(--muted); }
        .card img.cover { grid-column:2; grid-row:2; width:100%; height:100%;
                        min-height:150px; object-fit:cover; border-radius:8px; margin:0; }
        article img { max-width:100%; height:auto; border-radius:8px; display:block; margin:1.2rem auto; }
        /* Positionnement libre des images : ![alt](assets/x.jpg "classe") */
        article img.float-left  { float:left;  width:38%; margin:0 1.25rem .5rem 0; border-radius:8px; }
        article img.float-right { float:right; width:38%; margin:0 0 .5rem 1.25rem; border-radius:8px; }
        article img.full-width  { float:none; width:100%; margin:1.2rem 0; }
        /* Clearfix : une image flottante plus haute que son texte ne doit
        jamais faire glisser le footer dans le trou */
        article::after { content:""; display:table; clear:both; }
        /* Sections markdown (une par <h2>) : clearfix local -> une image
        flottante ne déborde jamais sur la section suivante. margin-top
        compensé pour garder le même rythme vertical qu'avant. */
        article section::after { content:""; display:table; clear:both; }
        article section > h2:first-child { margin-top:2rem; }
        /* Réservation d'espace -> pas de saut de texte au chargement (CLS) */
        .hero { width:100%; aspect-ratio:16/9; object-fit:cover; }
        .layout { display:grid; grid-template-columns:1fr 280px; gap:2.5rem; align-items:start; }
        /* Sans sidebar : le contenu occupe toute la largeur */
        .layout-single { display:block; }
        /* Responsive : sans min-width:0, une colonne de grille refuse de rétrécir sous la
        largeur de son contenu (les longues lignes de code) -> toute la page déborde sur
        mobile. Avec min-width:0, pre { overflow-x:auto } peut s'exprimer : le code
        défile dans son bloc, jamais au-delà. */
        .layout > * { min-width:0; }
        .sidebar { border-left:1px solid color-mix(in srgb, var(--ink) 12%, var(--bg)); padding-left:1.5rem; font-size:.92rem; }
        .sidebar h3 { font-size:.85rem; text-transform:uppercase; letter-spacing:.05em; color:var(--muted); margin:1.4rem 0 .5rem; }
        .sidebar ul { list-style:none; padding:0; margin:0; }
        .sidebar li { margin:.3rem 0; }
        .sidebar a { color:inherit; text-decoration:none; }
        .sidebar a:hover { color:var(--accent); }
        .sidebar .tag { margin:0 .25rem .25rem 0; }
        .filter-chip { display:inline-block; background:var(--accent); color:#fff; border-radius:6px; padding:.15rem .7rem; font-size:.85rem; text-decoration:none; }
        .filter-chip:hover { background:var(--accent-dark); }
        .crumbs { font-size:.85rem; color:var(--muted); margin:1.2rem 0 1.2rem 0; }
        .crumbs a { color:inherit; text-decoration:none; }
        .crumbs a:hover { color:var(--accent); }
        .crumbs .sep { margin:0 .35rem; opacity:.5; }
        .crumbs span:last-child { color:var(--ink); }
        /* Accessibilité clavier : focus visible */
        a:focus-visible, a.tag:focus-visible, .card:focus-visible, .burger:focus-visible { outline:2px solid var(--accent); outline-offset:2px; border-radius:4px; }
        /* Burger mobile de la sidebar : <details> natif, replié sur mobile, déroulé sur desktop */
        .sb-menu summary { cursor:pointer; font-size:.85rem; text-transform:uppercase; letter-spacing:.05em;
                           color:var(--accent); font-weight:600; padding:.4rem 0; }
        .sb-menu summary::marker { content:"▸ "; color:var(--accent); }
        .sb-menu[open] summary::marker { content:"▾ "; }
        /* Burger mobile de la nav : caché sur desktop, visible <= 800px.
        Les icônes hamburger/croix basculent via aria-expanded. */
        .burger { display:none; background:none; border:0; cursor:pointer; padding:.35rem .5rem; margin-left:.6rem; color:var(--ink); }
        .burger svg { display:block; }
        .burger .icon-close { display:none; }
        .burger[aria-expanded="true"] .icon-open { display:none; }
        .burger[aria-expanded="true"] .icon-close { display:block; }
        @media (min-width:801px) { .sb-menu summary { display:none; } }
        /* Pagination */
        .pagination { display:flex; gap:1rem; align-items:center; justify-content:space-between; margin:2rem 0; font-size:.9rem; }
        .pagination a { text-decoration:none; color:var(--accent); font-weight:600; }
        .pagination a:hover { text-decoration:underline; }
        .pagination .disabled { color:color-mix(in srgb, var(--ink) 30%, var(--bg)); }
        @media (max-width:800px) {
            .header-inner { grid-template-columns:1fr auto; row-gap:0; }
            /* Mobile : la marque repart à une taille de menu (sinon le
            « Embase64 » à 60px déborde de la rangée burger). */
            .header-inner h1 { font-size:1.6rem; line-height:1.1; }
            .burger { display:block; }
            /* Panneau du burger : caché par défaut, colonne sous le header.
            NB : un seul display ici (le display:none du bug précédent était
            écrasé par le display:flex d'après — maintenant seul .open affiche). */
            .nav-center { grid-column:1 / -1; grid-row:2; justify-self:stretch; display:none; flex-direction:column;
                          padding:.4rem 0 .8rem; border-top:1px solid color-mix(in srgb, var(--ink) 15%, var(--bg)); }
            .nav-center.open { display:flex; }
            .nav-center a { margin-right:0; padding:.55rem 0; font-size:1.1rem;
                            border-bottom:1px solid color-mix(in srgb, var(--ink) 8%, var(--bg)); }
            .nav-center a:last-child { border-bottom:0; }
            /* Mobile : le CTA vit dans le burger, plus dans l'en-tête */
            .nav-cta .cta { display:none; }
            .nav-cta-menu { display:block; padding:.55rem 0 .2rem; }
            .nav-cta-menu .cta { display:inline-block; margin-top:.4rem; }
            .layout { grid-template-columns:1fr; }
            .sidebar { border-left:none; padding-left:0; border-top:1px solid color-mix(in srgb, var(--ink) 20%, var(--bg)); padding-top:1rem; }
            .cards { grid-template-columns:1fr; }
            /* Carte empilée : titre -> image -> texte (l'image reste au
            milieu, pas collée au titre). */
            .cards a.card { display:flex; flex-direction:column; }
            .cards a.card > h2 { order:0; grid-column:auto; }
            .card img.cover { order:1; grid-column:auto; grid-row:auto; width:100%;
                            height:auto; min-height:150px; margin:.4rem 0 .2rem; }
            .cards a.card .card-body { order:2; grid-column:auto; }
            /* Footer : une seule colonne, barre légale empilée */
            .foot-grid { grid-template-columns:1fr; gap:1.5rem; }
            .foot-bar { flex-direction:column; gap:.2rem; }
            .wrap { padding:0 1rem; }
            article img.float-left, article img.float-right { float:none; width:100%; margin:1.2rem 0; }
        }
CSS;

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

    // Données structurées optionnelles (JSON-LD) fournies par config.php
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
    <link rel="alternate" type="application/rss+xml" href="{$root}feed.xml" title="{$config['site_name']}">
    <link rel="icon" href="{$root}assets/{$config['favicon']}" type="image/webp">
    <link rel="stylesheet" href="{$root}assets/style.css?v={$config['style_v']}">
$css_links    $crumb_script
</head>
<body>
<header>
    <div class="wrap header-inner">
        <h1 class="brand"><a href="{$config['site_url']}/"><img class="logo" src="{$root}assets/{$config['favicon']}" alt="$brand_alt" width="60" height="60"> $brand_html</a></h1>
        <nav class="nav-center" id="nav-menu">$nav<span class="nav-cta-menu">$cta</span></nav>
        <div class="nav-cta">$cta $burger</div>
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
                <a href="{$root}mentions-legales/">Mentions légales</a>
                <a href="{$root}politique-de-confidentialite/">Politique de confidentialité</a>
                <a href="{$root}conditions-generales-de-services/">Conditions de services</a>
            </nav>
            <div class="foot-col">
                <h3>Parlons-en</h3>
                <p class="foot-mail"><a href="mailto:{$config['email']}">{$config['email']}</a><br>{$phone} — lun.–ven. 9 h–18 h<br>Réponse sous 24 h ouvrées</p>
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
    // une entrée Accueil, que ce helper préfixe lui aussi -> on la retire.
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
    file_put_contents("$out/assets/style.css", site_css($CONFIG['theme'] ?? []));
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
            $hero = '<section class="hero-band">'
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

        $jsonld_org = json_encode([
            '@context' => 'https://schema.org',
            '@type' => $CONFIG['schema_type'] ?? 'Organization',
            'name' => $CONFIG['site_name'],
            'url' => $CONFIG['site_url'] . '/',
            'email' => 'mailto:' . $CONFIG['email'],
            'description' => $CONFIG['description'],
            'sameAs' => array_values(array_filter(array_column($CONFIG['menu'] ?? [], 'href'))),
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        file_put_contents("$out/index.html", layout(
            // SEO : title d'accueil dédié, configurable, sans toucher à la
            // marque (site_name sert au footer, au RSS, aux mentions légales).
            $CONFIG['home_title'] ?? $CONFIG['site_name'],
            $CONFIG['description'],
            $hero . $body . '<script type="application/ld+json">' . $jsonld_org . '</script>',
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
    $hasMlPage = false;
    foreach ($pages as $p) {
        if ($p['slug'] === 'mentions-legales') { $hasMlPage = true; break; }
    }
    if (!$hasMlPage) {
    $owner = $CONFIG['author'];
    $host = $CONFIG['host_name'];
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
        $CONFIG, null, '', $make_sidebar(''),
        [['label' => 'Accueil', 'rel' => '', 'abs' => $CONFIG['site_url'] . '/'],
         ['label' => 'Mentions légales', 'rel' => '', 'abs' => '']]
    ), $CONFIG['site_url'] . '/mentions-legales/'));
    } // fin if (!$hasMlPage) : pas d'écrasement de la page .md du site

    /* ---- Fichiers de vérification racine (Search Console etc.) : copie directe ---- */
    foreach (glob("$siteDir/google*.html") ?: [] as $f) {
        copy($f, "$out/" . basename($f));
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
        . '  <title>' . htmlspecialchars($CONFIG['site_name']) . '</title>' . "\n"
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
        "User-agent: *\nDisallow: \nSitemap: " . $CONFIG['site_url'] . "/sitemap.xml\n");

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