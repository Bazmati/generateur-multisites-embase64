<?php
/**
 * ============================================================
 *  Basile Générateur — Import AVIS GOOGLE -> content/reviews.json
 *  Script séparé du build : le build reste offline/déterministe,
 *  seul ce script parle à l'API Google, à la demande.
 * ============================================================
 *
 *  USAGE :
 *      GOOGLE_API_KEY=cle_api php import-reviews.php le-bouche-a-oreille
 *
 *  PRÉREQUIS :
 *    1. Clé API Google Maps Platform avec "Places API (New)" activée
 *       (console.cloud.google.com). Les requêtes Place Details (~$5/1000)
 *       sont couvertes plusieurs fois par le crédit mensuel gratuit.
 *    2. 'google_place_id' dans le config.php du site. Pour le trouver :
 *       Place ID Finder (developers.google.com/maps/documentation/places/web-service/place-id)
 *       ou regarder l'URL de la fiche Maps.
 *
 *  LIMITE OFFICIELLE : l'API ne renvoie QUE 5 avis (triés par
 *  pertinence, pas par date). Pour en afficher davantage, compléter
 *  reviews.json à la main — ce script MERGE (ne remplace pas) :
 *  les avis ajoutés manuellement sont conservés, les 5 de l'API sont
 *  rafraîchis (texte, note, date).
 *
 *  RGPD / MARQUE : les avis sont cuits dans le HTML statique au build.
 *  Aucun JS Google ne tourne chez le visiteur : cohérent avec le
 *  « Aucun traceur » du footer.
 * ============================================================
 */

function fail(string $msg): void { fwrite(STDERR, "ERREUR : $msg\n"); exit(1); }

// ---------- Arguments et clé API ----------

$site = $argv[1] ?? null;
if (!$site) fail("usage : GOOGLE_API_KEY=... php import-reviews.php <site>");

$siteDir = __DIR__ . "/sites/$site";
$configFile = "$siteDir/config.php";
if (!is_file($configFile)) fail("pas de config.php dans $siteDir");

$CONFIG = require $configFile;
$placeId = $CONFIG['google_place_id'] ?? null;
if (!$placeId) fail("ajouter 'google_place_id' au config.php de $site");

$apiKey = getenv('GOOGLE_API_KEY');
if (!$apiKey) fail("fournir la clé : GOOGLE_API_KEY=... php import-reviews.php $site");

// ---------- Appel API : Places API (New), Place Details ----------
// GET https://places.googleapis.com/v1/places/{id}?fields=...
// En-têtes requis : X-Goog-Api-Key et X-Goog-FieldMask.

$url = 'https://places.googleapis.com/v1/places/' . rawurlencode($placeId)
     . '?fields=rating,userRatingCount,reviews';
$ctx = stream_context_create(['http' => [
    'method'  => 'GET',
    'header'  => "X-Goog-Api-Key: $apiKey\r\n"
               . "X-Goog-FieldMask: rating,userRatingCount,reviews\r\n",
    'ignore_errors' => true,
]]);
$raw = file_get_contents($url, false, $ctx);
if ($raw === false) fail("échec de la requête HTTP vers l'API Places");
$data = json_decode($raw, true);
if (!is_array($data)) fail("réponse illisible : " . substr($raw, 0, 200));
if (isset($data['error'])) fail("API : " . ($data['error']['message'] ?? json_encode($data['error'])));

$apiReviews = $data['reviews'] ?? [];
fwrite(STDERR, "API : " . count($apiReviews) . " avis servis (maximum officiel : 5)"
             . ", note globale " . ($data['rating'] ?? '?')
             . " sur " . ($data['userRatingCount'] ?? '?') . " avis\n");

// ---------- Fusion avec le fichier existant ----------
// Clé d'unicité : auteur + texte (les avis manuels restent, les 5 de
// l'API sont rafraîchis). Les doublons texte (même avis servi deux
// fois par l'API) sont écrasés.

$target = $CONFIG['content_dir'] . '/reviews.json';
$existing = is_file($target)
    ? (json_decode((string) file_get_contents($target), true) ?: [])
    : [];

$byKey = [];
foreach ($existing as $r) {
    $byKey[($r['author'] ?? '') . '|' . mb_substr(trim($r['text'] ?? ''), 0, 60)] = $r;
}

foreach ($apiReviews as $r) {
    $entry = [
        'author' => $r['authorAttribution']['displayName'] ?? 'Client Google',
        'rating' => (int) ($r['rating'] ?? 5),
        'date'   => substr($r['publishTime'] ?? date('Y-m-d'), 0, 10), // 2026-12-01T... -> 2026-12-01
        'text'   => trim($r['text']['text'] ?? ($r['originalText']['text'] ?? '')),
        'source' => 'google',
        'link'   => $r['authorAttribution']['uri'] ?? null, // profil public de l'auteur (optionnel)
    ];
    if ($entry['text'] === '') continue;
    $byKey[$entry['author'] . '|' . mb_substr($entry['text'], 0, 60)] = $entry;
}

// Tri : du plus récent au plus ancien (les avis à la main doivent
// avoir une 'date' ISO YYYY-MM-DD pour être bien classés).
$merged = array_values($byKey);
usort($merged, fn($a, $b) => strcmp($b['date'] ?? '', $a['date'] ?? ''));

file_put_contents($target,
    json_encode($merged, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n");

echo "✔ $site : " . count($merged) . " avis écrits dans content/reviews.json\n";
echo "  (les 5 de l'API sont rafraîchis ; les ajouts manuels sont conservés)\n";
echo "  Prochaine étape : php build.php $site\n";