<?php
/**
 * Initialer Seed für Techniken, Utensilien und Escoffier-Rezepte
 */
require_once __DIR__ . '/db.php';

$pdo = get_db();
echo "Initialisiere Datenbank...\n";

// 1. Techniken anlegen
$techniques = [
    ['Blanchieren', 'Vorbereitung', 'Kurzes Überbrühen von Zutaten in kochendem Wasser mit anschließendem Abschrecken in Eiswasser.'],
    ['Pochieren', 'Gartechnik', 'Schonendes Garen in siedender Flüssigkeit knapp unter dem Kochpunkt (ca. 75–85 °C).'],
    ['Sautieren', 'Gartechnik', 'Kurzes, schnelles Braten in einer Sauteuse bei starker Hitze mit wenig Fett unter ständiger Bewegung.'],
    ['Deglacieren', 'Saucen & Fonds', 'Ablöschen des Bratensatzes mit Wein, Fond oder Wasser zur Aromalösung.'],
    ['Montieren', 'Saucen', 'Einrühren von eiskalten Butterflocken in eine heiße Sauce kurz vor dem Servieren für Glanz und sämige Bindung.'],
    ['Legieren', 'Saucen & Suppen', 'Binden von Flüssigkeiten mit einer Mischung aus Eigelb und Rahm/Sahne, nicht mehr aufkochen lassen.'],
    ['Passieren', 'Verfeinerung', 'Durchstreichen von Saucen, Fonds oder Pürees durch ein feines Sieb (Chinois) oder Passiertuch.'],
    ['Braisieren', 'Schmoren', 'Langsames Schmoren von zäheren Fleischstücken im geschlossenen Gefäß auf einem Gemüsebett mit wenig Fond.'],
    ['Reduzieren', 'Saucen & Fonds', 'Starkes Einkochen von Flüssigkeiten zur Intensivierung des Geschmacks und natürlichen Eindickung.'],
    ['Klären', 'Fonds & Brühen', 'Entfernen von Trübstoffen aus Brühen (Consommé) oder Butter mittels Eiklar oder Schmelzen.'],
    ['Braten', 'Gartechnik', 'Garen von Fleisch oder Geflügel bei trockener, intensiver Hitze im Ofen oder der Pfanne.'],
    ['Dünsten', 'Gartechnik', 'Garen in sehr wenig Flüssigkeit oder eigenem Saft bei geschlossenem Deckel und sanfter Hitze.'],
    ['Gratinieren', 'Gartechnik', 'Überbacken von vorbereiteten Speisen unter starker Oberhitze zur Erzeugung einer goldbraunen Kruste.'],
    ['Emulgieren', 'Saucen', 'Stabiles Verbinden zweier nicht mischbarer Komponenten (z. B. flüssige Butter und Eigelb bei Hollandaise).'],
    ['Rösten', 'Vorbereitung', 'Bräunen von Knochen, Mehl oder Gemüse ohne oder mit wenig Fett zur Bildung von Röstaromen.']
];

$stmtTech = $pdo->prepare("INSERT OR IGNORE INTO techniques (name, category, description) VALUES (?, ?, ?)");
foreach ($techniques as $t) {
    $stmtTech->execute($t);
}
echo "Techniken angelegt: " . count($techniques) . "\n";

// 2. Utensilien anlegen
$utensils = [
    ['Sauteuse', 'Kochgeschirr', 'Konische Stielkasserolle mit schrägen Wänden, ideal zum Schwenken, Sautieren und Saucenrühren.'],
    ['Kasserolle', 'Kochgeschirr', 'Topf mit geradem, hohem Rand und langem Stiel für Saucen, Suppen und Fonds.'],
    ['Chinois (Spitzsieb)', 'Siebe & Filter', 'Feines, trichterförmiges Metallsieb zum rückstandsfreien Abseihen und Passieren.'],
    ['Haarsieb', 'Siebe & Filter', 'Sehr engmaschiges Sieb zum Klären von Brühen oder Durchstreichen feiner Farcen.'],
    ['Schneebesen', 'Rührgeräte', 'Ballonförmiger Drahtbesen zum schaumigen Aufschlagen, Emulgieren und Montieren.'],
    ['Schaumlöffel', 'Schöpfgeräte', 'Flacher, gelochter Löffel zum Abschöpfen von Schaum und Fett sowie zum Heben von Gargut.'],
    ['Mörser & Stößel', 'Zerkleinerung', 'Massives Reibgefäß aus Stein oder Marmor zum Zerreiben von Gewürzen, Kräutern und Pasten.'],
    ['Schmorpfanne (Braisière)', 'Kochgeschirr', 'Schwerer, rechteckiger oder runder Schmortopf mit dicht schließendem Deckel.'],
    ['Bain-Marie (Wasserbad)', 'Zubehör', 'Doppelwandiger Einsatz oder Wasserbadtopf zum schonenden Zubereiten temperaturempfindlicher Saucen.'],
    ['Passiertuch (Etamine)', 'Siebe & Filter', 'Ungestärktes, feines Baumwolltuch zum absolut klaren Abseihen von Gelees und Kraftbrühen.'],
    ['Holzlöffel', 'Rührgeräte', 'Klassischer Rührlöffel zum Anschwitzen und Prüfen der Saucenbindung auf dem Löffelrücken.']
];

$stmtUtensil = $pdo->prepare("INSERT OR IGNORE INTO utensils (name, category, description) VALUES (?, ?, ?)");
foreach ($utensils as $u) {
    $stmtUtensil->execute($u);
}
echo "Utensilien angelegt: " . count($utensils) . "\n";

// 3. Rezepte mit Zutaten, Techniken und Utensilien anlegen
$sampleRecipes = [
    [
        'title' => 'Sauce Béarnaise',
        'page_num' => 22,
        'slug_page' => '022',
        'recipe_number' => 84,
        'category' => 'Warme Saucen',
        'instructions' => "In einer Sauteuse Schalotten, Estragon, Kerbel, Pfeffer, Weißwein und Essig um zwei Drittel einkochen. Abkühlen lassen, Eigelbe beigeben und im Wasserbad cremig aufschlagen. Nach und nach die geklärte, lauwarm geschmolzene Butter unterschlagen. Durch ein Chinois passieren, mit frischem gehacktem Estragon und Kerbel vollenden und mit Salz und Cayennepfeffer abschmecken.",
        'ingredients' => [
            ['Butter', 500, 'g', 'geklärt, lauwarm'],
            ['Eigelb', 4, 'Stück', 'frisch'],
            ['Weißweinessig', 50, 'ml', 'fein'],
            ['Weißwein', 50, 'ml', 'trocken'],
            ['Schalotten', 20, 'g', 'fein gehackt'],
            ['Estragon', 10, 'g', 'frisch, gehackt'],
            ['Kerbel', 5, 'g', 'frisch, gehackt'],
            ['Salz', null, 'Prise', 'nach Geschmack'],
            ['Cayennepfeffer', null, 'Prise', 'nach Geschmack']
        ],
        'techniques' => ['Reduzieren', 'Emulgieren', 'Montieren', 'Passieren'],
        'utensils' => ['Sauteuse', 'Schneebesen', 'Bain-Marie (Wasserbad)', 'Chinois (Spitzsieb)']
    ],
    [
        'title' => 'Sauce Hollandaise',
        'page_num' => 27,
        'slug_page' => '027',
        'recipe_number' => 88,
        'category' => 'Warme Saucen',
        'instructions' => "Eigelb mit Wasser und einer Prise Salz in eine Sauteuse geben und über sanftem Wasserbad schaumig und dicklich aufschlagen. Die flüssige lauwarme Butter tröpfchenweise, dann im dünnen Strahl unter ständigem Schlagen einarbeiten, bis eine feste, cremige Emulsion entsteht. Mit einigen Tropfen frischem Zitronensaft und einer Prise Cayennepfeffer vollenden.",
        'ingredients' => [
            ['Butter', 400, 'g', 'geschmolzen, lauwarm'],
            ['Eigelb', 4, 'Stück', 'frisch'],
            ['Wasser', 2, 'EL', 'kalt'],
            ['Zitronensaft', 1, 'EL', 'frisch gepresst'],
            ['Salz', null, 'Prise', 'nach Geschmack'],
            ['Cayennepfeffer', null, 'Prise', 'nach Geschmack']
        ],
        'techniques' => ['Emulgieren', 'Montieren', 'Pochieren'],
        'utensils' => ['Sauteuse', 'Schneebesen', 'Bain-Marie (Wasserbad)']
    ],
    [
        'title' => 'Braune Grundsauce (Espagnole)',
        'page_num' => 9,
        'slug_page' => '009',
        'recipe_number' => 1,
        'category' => 'Grundsaucen',
        'instructions' => "Aus Butter und Mehl eine braune Mehlschwitze bereiten. Unter kräftigem Rühren mit dem heißen braunen Kalbsfond aufgießen und klumpenfrei glattrühren. Leicht simmern lassen. Das Mirepoix in Butter anbräunen, Tomatenmark und Bouquet garni hinzufügen und zur Sauce geben. Bei milder Hitze langsam 2 Stunden kochen lassen, dabei regelmäßig entfetten und abschäumen. Durch ein Chinois passieren.",
        'ingredients' => [
            ['Mehl', 100, 'g', 'Weizenmehl Type 405'],
            ['Butter', 100, 'g', 'für Mehlschwitze'],
            ['Brauner Kalbsfond', 1.5, 'l', 'kräftig, heiß'],
            ['Mirepoix (Wurzelgemüse)', 150, 'g', 'fein gewürfelt'],
            ['Tomatenmark', 50, 'g', 'dreifach konzentriert'],
            ['Bouquet garni', 1, 'Stück', 'Thymian, Lorbeer, Petersilienstängel']
        ],
        'techniques' => ['Rösten', 'Kochen', 'Reduzieren', 'Passieren', 'Deglacieren'],
        'utensils' => ['Kasserolle', 'Chinois (Spitzsieb)', 'Schaumlöffel', 'Holzlöffel']
    ],
    [
        'title' => 'Béchamelsauce',
        'page_num' => 11,
        'slug_page' => '011',
        'recipe_number' => 4,
        'category' => 'Weiße Grundsaucen',
        'instructions' => "Butter in der Kasserolle zerlassen, Mehl einrühren und farblos anschwitzen. Kochende Milch unter ständigem Rühren mit dem Schneebesen nach und nach zugießen. Die mit der Nelke besteckte halbe Zwiebel einlegen. Etwa 20 Minuten unter gelegentlichem Rühren leise köcheln lassen. Zwiebel entfernen, mit Salz, weißem Pfeffer und frisch geriebener Muskatnuss abschmecken und durch ein Chinois passieren.",
        'ingredients' => [
            ['Butter', 60, 'g', 'frisch'],
            ['Mehl', 60, 'g', 'gesiebt'],
            ['Milch', 1, 'l', 'Vollmilch, kochend heiß'],
            ['Zwiebel', 0.5, 'Stück', 'mit Gewürznelke gespickt'],
            ['Muskatnuss', null, 'Prise', 'frisch gerieben'],
            ['Salz', null, 'Prise', 'fein'],
            ['Weißer Pfeffer', null, 'Prise', 'frisch gemahlen']
        ],
        'techniques' => ['Kochen', 'Passieren', 'Reduzieren'],
        'utensils' => ['Kasserolle', 'Schneebesen', 'Holzlöffel', 'Chinois (Spitzsieb)']
    ],
    [
        'title' => 'Brauner Kalbsfond (Fond brun de veau)',
        'page_num' => 4,
        'slug_page' => '004',
        'recipe_number' => 2,
        'category' => 'Fonds & Grundbrühen',
        'instructions' => "Kalbsknochen und Fleischabschnitte zerkleinern und in der Schmorpfanne im Ofen rundum goldbraun rösten. Mirepoix zugeben und mitrösten. Das Fett abgießen, den Bratensatz mit etwas Wasser deglacieren und alles in eine große Kasserolle umfüllen. Mit kaltem Wasser auffüllen, langsam zum Kochen bringen und sorgfältig abschäumen. Bouquet garni zugeben und 6 bis 8 Stunden leise sieden. Durch ein Passiertuch filtern.",
        'ingredients' => [
            ['Kalbsknochen', 2, 'kg', 'zerkleinert'],
            ['Kalbfleisch', 500, 'g', 'Waden- oder Halsstücke'],
            ['Wasser', 4, 'l', 'kalt, weich'],
            ['Karotten', 150, 'g', 'grob geschnitten'],
            ['Zwiebeln', 150, 'g', 'halbiert, angebräunt'],
            ['Lauch', 100, 'g', 'gewaschen'],
            ['Bouquet garni', 1, 'Stück', 'Thymian, Lorbeer']
        ],
        'techniques' => ['Rösten', 'Deglacieren', 'Kochen', 'Passieren', 'Klären'],
        'utensils' => ['Schmorpfanne (Braisière)', 'Kasserolle', 'Schaumlöffel', 'Passiertuch (Etamine)']
    ]
];

// Hilfsfunktionen für IDs
$stmtIngGet = $pdo->prepare("SELECT id FROM ingredients WHERE name = ?");
$stmtIngIns = $pdo->prepare("INSERT OR IGNORE INTO ingredients (name, category) VALUES (?, ?)");
$stmtTechGet = $pdo->prepare("SELECT id FROM techniques WHERE name = ?");
$stmtUtensilGet = $pdo->prepare("SELECT id FROM utensils WHERE name = ?");

$stmtRecIns = $pdo->prepare("
    INSERT OR REPLACE INTO recipes (title, page_num, slug_page, recipe_number, category, instructions)
    VALUES (?, ?, ?, ?, ?, ?)
");
$stmtRecIngIns = $pdo->prepare("
    INSERT OR REPLACE INTO recipe_ingredients (recipe_id, ingredient_id, amount, unit, notes)
    VALUES (?, ?, ?, ?, ?)
");
$stmtRecTechIns = $pdo->prepare("
    INSERT OR REPLACE INTO recipe_techniques (recipe_id, technique_id)
    VALUES (?, ?)
");
$stmtRecUtensilIns = $pdo->prepare("
    INSERT OR REPLACE INTO recipe_utensils (recipe_id, utensil_id)
    VALUES (?, ?)
");

foreach ($sampleRecipes as $r) {
    // Rezept anlegen
    $stmtRecIns->execute([
        $r['title'],
        $r['page_num'],
        $r['slug_page'],
        $r['recipe_number'],
        $r['category'],
        $r['instructions']
    ]);
    $recipeId = $pdo->lastInsertId();

    // Zutaten verknüpfen
    foreach ($r['ingredients'] as $ing) {
        [$ingName, $amt, $unit, $notes] = $ing;
        $stmtIngIns->execute([$ingName, 'Allgemein']);
        $stmtIngGet->execute([$ingName]);
        $ingId = $stmtIngGet->fetchColumn();

        if ($ingId) {
            $stmtRecIngIns->execute([$recipeId, $ingId, $amt, $unit, $notes]);
        }
    }

    // Techniken verknüpfen
    foreach ($r['techniques'] as $techName) {
        $stmtTechGet->execute([$techName]);
        $techId = $stmtTechGet->fetchColumn();
        if ($techId) {
            $stmtRecTechIns->execute([$recipeId, $techId]);
        }
    }

    // Utensilien verknüpfen
    foreach ($r['utensils'] as $utName) {
        $stmtUtensilGet->execute([$utName]);
        $utId = $stmtUtensilGet->fetchColumn();
        if ($utId) {
            $stmtRecUtensilIns->execute([$recipeId, $utId]);
        }
    }

    echo "Rezept angelegt: {$r['title']} (ID: $recipeId)\n";
}

echo "Seeding erfolgreich beendet!\n";
