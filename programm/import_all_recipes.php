<?php
/**
 * import_all_recipes.php
 * Vollautomatische Erfassung sämtlicher Rezepte, Zutaten, Techniken und Utensilien
 * aus allen Buchseiten (1-700) des Auguste Escoffier – Kochkunstführers.
 */
set_time_limit(600);
ini_set('memory_limit', '512M');

require_once __DIR__ . '/db.php';
$pdo = get_db();

echo "=======================================================\n";
echo "ESCOFFIER VOLL-ERFASSUNG (Rezepte, Zutaten, Techniken, Utensilien)\n";
echo "=======================================================\n\n";

// 1. Techniken-Katalog (Technik => [Kategorie, [Synonyme/Stämme]])
$techniquesCatalog = [
    'Blanchieren' => ['Vorbereitung', ['blanchier', 'abwäll', 'abgebrüht']],
    'Pochieren' => ['Gartechnik', ['pochier', 'im wasserbad ziehen', 'garziehen', 'ziehen lassen']],
    'Sautieren' => ['Gartechnik', ['sautier', 'in butter schwenk', 'kurzbraten', 'anbraten']],
    'Deglacieren' => ['Saucenführung', ['deglacier', 'ablösch']],
    'Montieren' => ['Saucenführung', ['montier', 'mit butter aufschlag', 'aufgeschlagen', 'butter unterschlagen']],
    'Legieren' => ['Bindung', ['legier', 'mit eigelb binden', 'bindung mit eigelb', 'abziehen mit eigelb']],
    'Passieren' => ['Veredelung', ['passier', 'durchseihen', 'durchstreichen', 'durch ein sieb', 'durch das spitzsieb']],
    'Braisieren / Schmoren' => ['Gartechnik', ['braisier', 'schmor', 'fertigschmoren', 'mitschmoren']],
    'Reduzieren' => ['Saucenführung', ['reduzier', 'einkoch', 'eindick', 'simmern', 'einkochen lassen']],
    'Klären / Abschäumen' => ['Veredelung', ['klär', 'abschäum', 'entfett', 'entfetten']],
    'Braten' => ['Gartechnik', ['ausbrat', 'im ofen braten', 'braun braten', 'anbraten']],
    'Dünsten' => ['Gartechnik', ['dünst', 'im eigenen saft', 'weiß dünsten', 'glasig']],
    'Gratinieren' => ['Veredelung', ['gratinier', 'überback', 'überkrust', 'unter den salamander']],
    'Emulgieren' => ['Bindung', ['emulgier', 'zur emulsion', 'cremig aufschlagen']],
    'Rösten' => ['Vorbereitung', ['röst', 'anröst', 'farbe nehmen lassen', 'anbräunen']],
    'Grillieren' => ['Gartechnik', ['grillier', 'auf dem rost', 'vom rost', 'gegrillt']],
    'Backen' => ['Gartechnik', ['backen', 'im ofen gar', 'blindbacken', 'ausbacken']],
    'Dämpfen' => ['Gartechnik', ['dämpf', 'im dampf']],
    'Kochen / Sieden' => ['Gartechnik', ['aufkochen', 'leise kochen', 'sieden', 'auskochen']],
    'Spicken / Bardieren' => ['Vorbereitung', ['spick', 'bardier', 'mit speck belegen', 'bestecken']],
    'Tourieren / Falten' => ['Teigführung', ['tourier', 'ausrollen', 'falten']],
    'Pikieren' => ['Vorbereitung', ['pikiert', 'sticken mit trüffel']],
    'Kandieren' => ['Konditorei', ['kandier', 'in zuckersirup']],
    'Kühlen / Gefrieren' => ['Konditorei & Kalte Küche', ['gefrier', 'auf eis', 'erkalten lassen', 'kalt stellen', 'in die form frieren']]
];

// Techniken in DB eintragen / abgleichen
$stmtTechIns = $pdo->prepare("INSERT OR IGNORE INTO techniques (name, category) VALUES (?, ?)");
$stmtTechGet = $pdo->prepare("SELECT id FROM techniques WHERE name = ?");
$techIds = [];

foreach ($techniquesCatalog as $tName => $tData) {
    $stmtTechIns->execute([$tName, $tData[0]]);
    $stmtTechGet->execute([$tName]);
    $techIds[$tName] = (int)$stmtTechGet->fetchColumn();
}
echo "Techniken bereit: " . count($techIds) . "\n";

// 2. Utensilien-Katalog (Utensil => [Kategorie, [Synonyme/Stämme]])
$utensilsCatalog = [
    'Sauteuse' => ['Kochgeschirr', ['sauteuse', 'schwenkpfanne']],
    'Kasserolle' => ['Kochgeschirr', ['kasserolle', 'stielkasserolle', 'topf', 'marmite']],
    'Chinois (Spitzsieb)' => ['Siebe & Seiher', ['chinois', 'spitzsieb']],
    'Haarsieb' => ['Siebe & Seiher', ['haarsieb', 'feines sieb', 'sieb']],
    'Schneebesen' => ['Rührwerkzeuge', ['schneebesen', 'besen', 'quirl']],
    'Schaumlöffel' => ['Schöpfwerkzeuge', ['schaumlöffel', 'abseihlöffel']],
    'Mörser' => ['Zerkleinerung', ['mörser', 'gestossen', 'im mörser']],
    'Schmorpfanne (Braisière)' => ['Kochgeschirr', ['braisière', 'braisiere', 'schmorpfanne', 'schmortopf', 'daubière']],
    'Bain-Marie (Wasserbad)' => ['Zubehör', ['bain-marie', 'wasserbad']],
    'Passiertuch (Etamine)' => ['Siebe & Seiher', ['passiertuch', 'etamine', 'tuch']],
    'Holzlöffel / Spatel' => ['Rührwerkzeuge', ['holzlöffel', 'spatel', 'mit dem löffel', 'rührlöffel']],
    'Bratpfanne / Sautoir' => ['Kochgeschirr', ['bratpfanne', 'sautoir', 'pfanne']],
    'Grillrost' => ['Grill & Ofen', ['rost', 'grillrost']],
    'Backblech & Backformen' => ['Backformen', ['backblech', 'tortenform', 'backform', 'dariole', 'terrine', 'timbal', 'förmchen', 'auflaufform']],
    'Spicknadel' => ['Zubehör', ['spicknadel', 'dressiernadel']],
    'Spritzbeutel' => ['Zubehör', ['spritzbeutel', 'spritztülle', 'dressierbeutel']]
];

$stmtUtensilIns = $pdo->prepare("INSERT OR IGNORE INTO utensils (name, category) VALUES (?, ?)");
$stmtUtensilGet = $pdo->prepare("SELECT id FROM utensils WHERE name = ?");
$utensilIds = [];

foreach ($utensilsCatalog as $uName => $uData) {
    $stmtUtensilIns->execute([$uName, $uData[0]]);
    $stmtUtensilGet->execute([$uName]);
    $utensilIds[$uName] = (int)$stmtUtensilGet->fetchColumn();
}
echo "Utensilien bereit: " . count($utensilIds) . "\n";

// 3. Zutaten-Katalog mit Kategorien
$ingredientsCatalog = [
    // Fette & Milchprodukte
    'Butter' => 'Milchprodukte & Fette',
    'Geklärte Butter' => 'Milchprodukte & Fette',
    'Milch' => 'Milchprodukte & Fette',
    'Rahm (Sahne)' => 'Milchprodukte & Fette',
    'Sauerrahm' => 'Milchprodukte & Fette',
    'Käse' => 'Milchprodukte & Fette',
    'Parmesan' => 'Milchprodukte & Fette',
    'Schweizer Käse (Gruyère)' => 'Milchprodukte & Fette',
    'Speiseöl' => 'Milchprodukte & Fette',
    'Olivenöl' => 'Milchprodukte & Fette',

    // Eier
    'Eier' => 'Eier & Bindemittel',
    'Eigelb' => 'Eier & Bindemittel',
    'Eiweiß' => 'Eier & Bindemittel',

    // Getreide & Bindemittel
    'Mehl' => 'Getreide & Mehlspeisen',
    'Mehlschwitze (Roux)' => 'Getreide & Mehlspeisen',
    'Semmelbrösel (Paniermehl)' => 'Getreide & Mehlspeisen',
    'Stärke (Arrowroot / Maizena)' => 'Getreide & Mehlspeisen',
    'Reis' => 'Getreide & Mehlspeisen',
    'Makkaroni' => 'Getreide & Mehlspeisen',
    'Nudeln' => 'Getreide & Mehlspeisen',
    'Blätterteig' => 'Getreide & Mehlspeisen',
    'Brandteig' => 'Getreide & Mehlspeisen',
    'Croûtons (Weißbrot)' => 'Getreide & Mehlspeisen',

    // Fleisch, Geflügel & Wild
    'Rindfleisch' => 'Fleisch & Geflügel',
    'Rinderfilet' => 'Fleisch & Geflügel',
    'Ochsenschwanz' => 'Fleisch & Geflügel',
    'Kalbfleisch' => 'Fleisch & Geflügel',
    'Kalbsfilet' => 'Fleisch & Geflügel',
    'Kalbsrücken' => 'Fleisch & Geflügel',
    'Kalbsbries' => 'Fleisch & Geflügel',
    'Kalbsleber' => 'Fleisch & Geflügel',
    'Kalbsnieren' => 'Fleisch & Geflügel',
    'Kalbsknochen' => 'Fleisch & Geflügel',
    'Rinderknochen' => 'Fleisch & Geflügel',
    'Hammelfleisch / Lamm' => 'Fleisch & Geflügel',
    'Lammrücken' => 'Fleisch & Geflügel',
    'Lammkoteletts' => 'Fleisch & Geflügel',
    'Schweinefleisch' => 'Fleisch & Geflügel',
    'Speck' => 'Fleisch & Geflügel',
    'Schinken' => 'Fleisch & Geflügel',
    'Speckschwarte' => 'Fleisch & Geflügel',
    'Bratwurst / Farce' => 'Fleisch & Geflügel',
    'Huhn / Hähnchen' => 'Fleisch & Geflügel',
    'Poularde' => 'Fleisch & Geflügel',
    'Kapaun' => 'Fleisch & Geflügel',
    'Taube' => 'Fleisch & Geflügel',
    'Wachtel' => 'Fleisch & Geflügel',
    'Ente' => 'Fleisch & Geflügel',
    'Gans' => 'Fleisch & Geflügel',
    'Gänseleber (Foie gras)' => 'Fleisch & Geflügel',
    'Fasan' => 'Fleisch & Geflügel',
    'Rebhuhn' => 'Fleisch & Geflügel',
    'Reh / Hirsch' => 'Fleisch & Geflügel',
    'Wildschwein' => 'Fleisch & Geflügel',
    'Hase / Kaninchen' => 'Fleisch & Geflügel',

    // Fisch & Meeresfrüchte
    'Fisch' => 'Fisch & Meeresfrüchte',
    'Forelle' => 'Fisch & Meeresfrüchte',
    'Lachs' => 'Fisch & Meeresfrüchte',
    'Lachsforelle' => 'Fisch & Meeresfrüchte',
    'Hecht' => 'Fisch & Meeresfrüchte',
    'Seezunge' => 'Fisch & Meeresfrüchte',
    'Kabeljau / Dorsch' => 'Fisch & Meeresfrüchte',
    'Steinbutt' => 'Fisch & Meeresfrüchte',
    'Glattbutt' => 'Fisch & Meeresfrüchte',
    'Scholle' => 'Fisch & Meeresfrüchte',
    'Zander' => 'Fisch & Meeresfrüchte',
    'Aal' => 'Fisch & Meeresfrüchte',
    'Karpfen' => 'Fisch & Meeresfrüchte',
    'Makrele' => 'Fisch & Meeresfrüchte',
    'Hering / Sardinen' => 'Fisch & Meeresfrüchte',
    'Sardellen' => 'Fisch & Meeresfrüchte',
    'Hummer' => 'Fisch & Meeresfrüchte',
    'Languste' => 'Fisch & Meeresfrüchte',
    'Krebse / Flusskrebse' => 'Fisch & Meeresfrüchte',
    'Garnelen / Krabben' => 'Fisch & Meeresfrüchte',
    'Austern' => 'Fisch & Meeresfrüchte',
    'Muscheln' => 'Fisch & Meeresfrüchte',
    'Kaviar' => 'Fisch & Meeresfrüchte',

    // Gemüse & Pilze
    'Zwiebeln' => 'Gemüse & Kräuter',
    'Schalotten' => 'Gemüse & Kräuter',
    'Knoblauch' => 'Gemüse & Kräuter',
    'Karotten' => 'Gemüse & Kräuter',
    'Sellerie' => 'Gemüse & Kräuter',
    'Lauch (Porree)' => 'Gemüse & Kräuter',
    'Tomaten' => 'Gemüse & Kräuter',
    'Tomatenmark / Püree' => 'Gemüse & Kräuter',
    'Kartoffeln' => 'Gemüse & Kräuter',
    'Erbsen' => 'Gemüse & Kräuter',
    'Grüne Bohnen' => 'Gemüse & Kräuter',
    'Weiße Bohnen' => 'Gemüse & Kräuter',
    'Linsen' => 'Gemüse & Kräuter',
    'Spargel' => 'Gemüse & Kräuter',
    'Spinat' => 'Gemüse & Kräuter',
    'Artischocken' => 'Gemüse & Kräuter',
    'Blumenkohl' => 'Gemüse & Kräuter',
    'Kohl / Wirsing' => 'Gemüse & Kräuter',
    'Rosenkohl' => 'Gemüse & Kräuter',
    'Auberginen' => 'Gemüse & Kräuter',
    'Gurken' => 'Gemüse & Kräuter',
    'Kopfsalat' => 'Gemüse & Kräuter',
    'Trüffeln' => 'Pilze',
    'Champignons' => 'Pilze',
    'Morcheln' => 'Pilze',
    'Steinpilze' => 'Pilze',
    'Pfifferlinge' => 'Pilze',
    'Mirepoix (Röstgemüse)' => 'Gemüse & Kräuter',

    // Kräuter & Gewürze
    'Petersilie' => 'Kräuter & Gewürze',
    'Estragon' => 'Kräuter & Gewürze',
    'Kerbel' => 'Kräuter & Gewürze',
    'Thymian' => 'Kräuter & Gewürze',
    'Lorbeer' => 'Kräuter & Gewürze',
    'Bouquet garni' => 'Kräuter & Gewürze',
    'Rosmarin' => 'Kräuter & Gewürze',
    'Basilikum' => 'Kräuter & Gewürze',
    'Salz' => 'Kräuter & Gewürze',
    'Pfeffer' => 'Kräuter & Gewürze',
    'Weißer Pfeffer' => 'Kräuter & Gewürze',
    'Cayennepfeffer' => 'Kräuter & Gewürze',
    'Muskatnuss' => 'Kräuter & Gewürze',
    'Nelken' => 'Kräuter & Gewürze',
    'Paprikapulver' => 'Kräuter & Gewürze',
    'Curry' => 'Kräuter & Gewürze',
    'Safran' => 'Kräuter & Gewürze',
    'Zimt' => 'Kräuter & Gewürze',
    'Vanille' => 'Kräuter & Gewürze',
    'Zucker' => 'Kräuter & Gewürze',

    // Flüssigkeiten, Weine & Fonds
    'Wasser' => 'Flüssigkeiten & Fonds',
    'Weißwein' => 'Weine & Spirituosen',
    'Rotwein' => 'Weine & Spirituosen',
    'Madeira' => 'Weine & Spirituosen',
    'Portwein' => 'Weine & Spirituosen',
    'Cognac / Weinbrand' => 'Weine & Spirituosen',
    'Champagner' => 'Weine & Spirituosen',
    'Essig' => 'Weine & Spirituosen',
    'Estragonessig' => 'Weine & Spirituosen',
    'Zitronensaft' => 'Früchte & Säfte',
    'Orangensaft' => 'Früchte & Säfte',
    'Fleischbrühe' => 'Flüssigkeiten & Fonds',
    'Brauner Kalbsfond' => 'Flüssigkeiten & Fonds',
    'Weißer Kalbsfond' => 'Flüssigkeiten & Fonds',
    'Geflügelfond' => 'Flüssigkeiten & Fonds',
    'Fischfond' => 'Flüssigkeiten & Fonds',
    'Wildfond' => 'Flüssigkeiten & Fonds',
    'Fleischglace' => 'Flüssigkeiten & Fonds',
    'Gelee (Aspik)' => 'Flüssigkeiten & Fonds',

    // Früchte
    'Zitrone' => 'Früchte & Säfte',
    'Orange / Pomeranze' => 'Früchte & Säfte',
    'Äpfel' => 'Früchte & Säfte',
    'Birnen' => 'Früchte & Säfte',
    'Pfirsiche' => 'Früchte & Säfte',
    'Erdbeeren' => 'Früchte & Säfte',
    'Himbeeren' => 'Früchte & Säfte',
    'Johannisbeergelee' => 'Früchte & Säfte',
    'Preiselbeeren' => 'Früchte & Säfte',
    'Maronen / Kastanien' => 'Früchte & Säfte',
    'Mandeln' => 'Nüsse & Kerne',
    'Pistazien' => 'Nüsse & Kerne'
];

$stmtIngIns = $pdo->prepare("INSERT OR IGNORE INTO ingredients (name, category) VALUES (?, ?)");
$stmtIngGet = $pdo->prepare("SELECT id FROM ingredients WHERE name = ?");
$ingredientIds = [];

foreach ($ingredientsCatalog as $iName => $iCat) {
    $stmtIngIns->execute([$iName, $iCat]);
    $stmtIngGet->execute([$iName]);
    $ingredientIds[$iName] = (int)$stmtIngGet->fetchColumn();
}
echo "Zutaten bereit: " . count($ingredientIds) . "\n\n";

// Kapitel-Kategorisierung nach Seitenzahlen
function getChapterCategory($pageNum) {
    if ($pageNum <= 58) return "Saucen & Fonds";
    if ($pageNum <= 84) return "Garnituren & Grundzubereitungen";
    if ($pageNum <= 153) return "Suppen & Kraftbrühen";
    if ($pageNum <= 198) return "Vorgerichte (Hors-d'oeuvre)";
    if ($pageNum <= 232) return "Eierspeisen";
    if ($pageNum <= 323) return "Fisch & Meeresfrüchte";
    if ($pageNum <= 440) return "Fleischgerichte (Relevés & Entrées)";
    if ($pageNum <= 513) return "Geflügelgerichte";
    if ($pageNum <= 547) return "Wild & Federwild";
    if ($pageNum <= 555) return "Braten & Rotisserie";
    if ($pageNum <= 563) return "Salate";
    if ($pageNum <= 612) return "Gemüse & Pilze";
    if ($pageNum <= 665) return "Süßspeisen & Desserts";
    if ($pageNum <= 680) return "Eisspeisen & Gefrorenes";
    if ($pageNum <= 686) return "Savouries & Würzbissen";
    if ($pageNum <= 700) return "Kompotte & Früchte";
    return "Allgemein";
}

// 4. Bisherige Rezepte sichern / Tabellen vorbereiten
// Wir leeren die Tabellen im Rahmen einer Transaktion für einen konsistenten Neubau
echo "Starte Extraktion über alle 700 Buchseiten...\n";
$pdo->beginTransaction();

$pdo->exec("DELETE FROM recipe_ingredients");
$pdo->exec("DELETE FROM recipe_techniques");
$pdo->exec("DELETE FROM recipe_utensils");
$pdo->exec("DELETE FROM recipes");
$pdo->exec("DELETE FROM sqlite_sequence WHERE name IN ('recipes', 'recipe_ingredients', 'recipe_techniques', 'recipe_utensils')");

$stmtRecipeIns = $pdo->prepare("
    INSERT INTO recipes (page_num, slug_page, recipe_number, title, category, instructions)
    VALUES (?, ?, ?, ?, ?, ?)
");
$stmtRecIngIns = $pdo->prepare("
    INSERT OR IGNORE INTO recipe_ingredients (recipe_id, ingredient_id, amount, unit, notes)
    VALUES (?, ?, ?, ?, ?)
");
$stmtRecTechIns = $pdo->prepare("
    INSERT OR IGNORE INTO recipe_techniques (recipe_id, technique_id)
    VALUES (?, ?)
");
$stmtRecUtensilIns = $pdo->prepare("
    INSERT OR IGNORE INTO recipe_utensils (recipe_id, utensil_id)
    VALUES (?, ?)
");

// Alle Seiten 1 bis 700 abfragen
$stmtPages = $pdo->query("SELECT page_num, slug, title, content_html FROM pages WHERE page_num >= 1 AND page_num <= 700 ORDER BY page_num");

$totalInserted = 0;
$totalLinksIng = 0;
$totalLinksTech = 0;
$totalLinksUtensil = 0;

$recipeCounter = 0;

while ($page = $stmtPages->fetch(PDO::FETCH_ASSOC)) {
    $html = $page['content_html'];
    $pageNum = (int)$page['page_num'];
    $slug = $page['slug'] ?: sprintf('%03d', $pageNum);
    $category = getChapterCategory($pageNum);

    // Alle Rezeptüberschriften auf der Seite ermitteln
    // Suchmuster fängt "Französischer Name — Deutscher Name" ab
    preg_match_all('/(?:<p[^>]*>)?(?:<b>)?\s*([A-ZÀ-Ÿ][^<>\n—]+?\s+—\s+[^<>\n]+?)(?:<br\s*\/?>|<\/b>)/u', $html, $matches, PREG_OFFSET_CAPTURE);
    
    $headingCount = count($matches[0]);
    if ($headingCount === 0) continue;

    for ($i = 0; $i < $headingCount; $i++) {
        $rawTitle = trim(strip_tags($matches[1][$i][0]));
        $rawTitle = preg_replace('/\s+/', ' ', $rawTitle);

        // Filter: Keine Anmerkungen, Fußnoten oder Seitenköpfe
        if (preg_match('/^(Anmerkung|Proportionen|Zubereitung|Hinweis|Siehe|Wird|Dient|Serie|Erklärung|Beispiel)/i', $rawTitle)) continue;
        if (strlen($rawTitle) < 5 || strlen($rawTitle) > 130) continue;

        // Blocktext vom Anfang dieser Überschrift bis zur nächsten Überschrift (oder Seitenende)
        $startPos = $matches[0][$i][1];
        $endPos = ($i + 1 < $headingCount) ? $matches[0][$i + 1][1] : strlen($html);
        $blockHtml = substr($html, $startPos, $endPos - $startPos);
        $blockText = trim(strip_tags($blockHtml));

        // Aus Anweisungstext den Titel entfernen
        $instructions = trim(preg_replace('/^' . preg_quote($rawTitle, '/') . '\s*/u', '', $blockText));
        $instructions = preg_replace('/\s+/', ' ', $instructions);
        if (empty($instructions)) {
            $instructions = "Zubereitung nach Auguste Escoffier (siehe Originaltext im Buch auf Seite $pageNum).";
        }

        $recipeCounter++;
        $stmtRecipeIns->execute([
            $pageNum,
            $slug,
            $recipeCounter,
            $rawTitle,
            $category,
            $instructions
        ]);
        $recipeId = (int)$pdo->lastInsertId();
        $totalInserted++;

        // A) ZUTATEN ERKENNEN
        foreach ($ingredientsCatalog as $ingName => $ingCat) {
            // Begriff oder Stamm suchen
            $regex = '/\b' . preg_quote($ingName, '/') . '\b/iu';
            if (preg_match($regex, $blockText)) {
                $ingId = $ingredientIds[$ingName];

                // Prüfe, ob Mengenangabe unmittelbar davor steht
                // z. B. "200 g Butter", "2 dl Rahm", "4 Eigelb", "1 Löffel Mehl"
                $amount = null;
                $unit = null;
                $notes = null;

                $amtPattern = '/(\d+(?:[.,]\d+)?|\d+\s*\/\s*\d+)\s*(g|kg|l|dl|cl|ml|EL|TL|Löffel|Löffelchen|Prise|Tropfen|Stück|Zweige|Blätter|Köpfe|Scheiben|Bund)\s+' . preg_quote($ingName, '/') . '/iu';
                if (preg_match($amtPattern, $blockText, $amtMatch)) {
                    $amount = str_replace(',', '.', $amtMatch[1]);
                    $unit = $amtMatch[2];
                }

                $stmtRecIngIns->execute([$recipeId, $ingId, $amount, $unit, $notes]);
                $totalLinksIng++;
            }
        }

        // B) TECHNIKEN ERKENNEN
        foreach ($techniquesCatalog as $techName => $techData) {
            foreach ($techData[1] as $stem) {
                if (mb_stripos($blockText, $stem) !== false) {
                    $stmtRecTechIns->execute([$recipeId, $techIds[$techName]]);
                    $totalLinksTech++;
                    break;
                }
            }
        }

        // C) UTENSILIEN ERKENNEN
        foreach ($utensilsCatalog as $uName => $uData) {
            foreach ($uData[1] as $stem) {
                if (mb_stripos($blockText, $stem) !== false) {
                    $stmtRecUtensilIns->execute([$recipeId, $utensilIds[$uName]]);
                    $totalLinksUtensil++;
                    break;
                }
            }
        }
    }
}

$pdo->commit();

echo "\n=======================================================\n";
echo "ERFASSUNG ERFOLGREICH ABGESCHLOSSEN!\n";
echo "=======================================================\n";
echo "Gesamtzahl erfasster Rezepte:    " . number_format($totalInserted) . "\n";
echo "Verknüpfte Zutaten (Relationen): " . number_format($totalLinksIng) . "\n";
echo "Verknüpfte Techniken:            " . number_format($totalLinksTech) . "\n";
echo "Verknüpfte Utensilien:           " . number_format($totalLinksUtensil) . "\n";

// Zusammenfassung nach Kategorien
echo "\nRezepte nach Kategorien:\n";
$stmtCat = $pdo->query("SELECT category, COUNT(*) as cnt FROM recipes GROUP BY category ORDER BY cnt DESC");
while ($r = $stmtCat->fetch(PDO::FETCH_ASSOC)) {
    echo "  • " . str_pad($r['category'], 40) . ": " . str_pad($r['cnt'], 5, " ", STR_PAD_LEFT) . " Rezepte\n";
}
