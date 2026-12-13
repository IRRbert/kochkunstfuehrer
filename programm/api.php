<?php
/**
 * api.php - REST API für das Auguste Escoffier Kochbuch
 */

require_once __DIR__ . '/db.php';

if (!headers_sent()) {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-cache, no-store, must-revalidate');
}

$action = $_GET['action'] ?? $_POST['action'] ?? '';

try {
    switch ($action) {
        case 'status':
            handle_status();
            break;

        case 'import_list':
            handle_import_list();
            break;

        case 'import_batch':
            handle_import_batch();
            break;

        case 'import_all':
            handle_import_all();
            break;

        case 'get_page':
            handle_get_page();
            break;

        case 'save_page':
            handle_save_page();
            break;

        case 'reset_page':
            handle_reset_page();
            break;

        case 'search':
            handle_search();
            break;

        case 'toc':
            handle_toc();
            break;

        case 'get_recipes':
            handle_get_recipes();
            break;

        case 'get_recipe_detail':
            handle_get_recipe_detail();
            break;

        case 'get_ingredients':
            handle_get_ingredients();
            break;

        case 'get_ingredient_detail':
            handle_get_ingredient_detail();
            break;

        case 'get_techniques':
            handle_get_techniques();
            break;

        case 'get_technique_detail':
            handle_get_technique_detail();
            break;

        case 'get_utensils':
            handle_get_utensils();
            break;

        case 'get_utensil_detail':
            handle_get_utensil_detail();
            break;

        case 'get_page_recipes':
            handle_get_page_recipes();
            break;

        default:
        
    echo json_encode([
                'success' => false,
                'error' => 'Unbekannte Aktion: ' . htmlspecialchars($action)
            ]);
            break;
    }
} catch (Throwable $e) {
    http_response_code(500);

    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}

/**
 * Liefert Status der Datenbank und des OCR-Verzeichnisses
 */
function handle_status() {
    $ocrDir = get_ocr_directory();
    $dbFile = DB_FILE;
    $dbExists = file_exists($dbFile);

    $totalPages = 0;
    $editedPages = 0;
    $dbSize = 0;

    if ($dbExists) {
        $db = get_db();
        $totalPages = (int)$db->query("SELECT COUNT(*) FROM pages")->fetchColumn();
        $editedPages = (int)$db->query("SELECT COUNT(*) FROM pages WHERE is_edited = 1")->fetchColumn();
        $dbSize = filesize($dbFile);
    }

    $ocrFilesCount = 0;
    if (is_dir($ocrDir)) {
        $files = glob($ocrDir . '/*.html');
        $ocrFilesCount = count($files);
    }


    echo json_encode([
        'success' => true,
        'db_exists' => $dbExists,
        'db_file' => $dbFile,
        'db_size' => $dbSize,
        'db_size_human' => format_bytes($dbSize),
        'total_pages' => $totalPages,
        'edited_pages' => $editedPages,
        'ocr_dir' => $ocrDir,
        'ocr_files_count' => $ocrFilesCount
    ]);
}

/**
 * Gibt eine Liste aller zu importierenden HTML-Dateien zurück
 */
function handle_import_list() {
    $ocrDir = get_ocr_directory();
    if (!is_dir($ocrDir)) {
        throw new Exception("OCR-Verzeichnis nicht gefunden: " . $ocrDir);
    }

    $files = glob($ocrDir . '/*.html');
    usort($files, function($a, $b) {
        $baseA = basename($a);
        $baseB = basename($b);
        $numA = (int)preg_replace('/\D/', '', $baseA);
        $numB = (int)preg_replace('/\D/', '', $baseB);
        if ($numA > 0 && $numB > 0) {
            return $numA <=> $numB;
        }
        return strnatcasecmp($baseA, $baseB);
    });

    $result = [];
    foreach ($files as $file) {
        $base = basename($file);
        $slug = strtolower(pathinfo($base, PATHINFO_FILENAME));
        $pageNum = preg_match('/^\d+$/', $slug) ? (int)$slug : null;
        $result[] = [
            'filename' => $base,
            'slug' => $slug,
            'page_num' => $pageNum
        ];
    }


    echo json_encode([
        'success' => true,
        'count' => count($result),
        'files' => $result
    ]);
}

/**
 * Importiert einen Stapel (Batch) von Dateien
 */
function handle_import_batch() {
    $db = get_db();
    $ocrDir = get_ocr_directory();

    $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
    $filenames = $input['files'] ?? [];
    $overwrite = !empty($input['overwrite']);

    if (empty($filenames)) {
    
    echo json_encode(['success' => true, 'imported' => 0]);
        return;
    }

    $stmtInsert = $db->prepare("
        INSERT INTO pages (page_num, slug, title, content_html, content_text, image_count, is_special, is_edited, updated_at)
        VALUES (:page_num, :slug, :title, :content_html, :content_text, :image_count, :is_special, 0, CURRENT_TIMESTAMP)
        ON CONFLICT(slug) DO UPDATE SET
            title = CASE WHEN :overwrite = 1 OR is_edited = 0 THEN :title ELSE title END,
            content_html = CASE WHEN :overwrite = 1 OR is_edited = 0 THEN :content_html ELSE content_html END,
            content_text = CASE WHEN :overwrite = 1 OR is_edited = 0 THEN :content_text ELSE content_text END,
            image_count = :image_count,
            page_num = :page_num,
            is_special = :is_special,
            updated_at = CURRENT_TIMESTAMP
    ");

    $imported = 0;
    $db->beginTransaction();

    foreach ($filenames as $fname) {
        $filepath = $ocrDir . '/' . basename($fname);
        if (!file_exists($filepath)) continue;

        $rawHtml = file_get_contents($filepath);
        $cleanHtml = clean_html_content($rawHtml);
        $base = basename($fname);
        $slug = strtolower(pathinfo($base, PATHINFO_FILENAME));
        $pageNum = preg_match('/^\d+$/', $slug) ? (int)$slug : null;
        $isSpecial = $pageNum === null ? 1 : 0;
        $title = extract_title_from_content($cleanHtml, $slug, $pageNum);
        $text = extract_search_text($cleanHtml);
        $imgCount = count_images($cleanHtml);

        $stmtInsert->execute([
            ':page_num' => $pageNum,
            ':slug' => $slug,
            ':title' => $title,
            ':content_html' => $cleanHtml,
            ':content_text' => $text,
            ':image_count' => $imgCount,
            ':is_special' => $isSpecial,
            ':overwrite' => $overwrite ? 1 : 0
        ]);
        $imported++;
    }

    $db->commit();


    echo json_encode([
        'success' => true,
        'imported' => $imported
    ]);
}

/**
 * Importiert alle Seiten direkt server-seitig
 */
function handle_import_all() {
    $db = get_db();
    $ocrDir = get_ocr_directory();
    if (!is_dir($ocrDir)) {
        throw new Exception("OCR-Verzeichnis nicht gefunden: " . $ocrDir);
    }

    $files = glob($ocrDir . '/*.html');
    $overwrite = isset($_POST['overwrite']) ? (bool)$_POST['overwrite'] : true;

    $stmtInsert = $db->prepare("
        INSERT INTO pages (page_num, slug, title, content_html, content_text, image_count, is_special, is_edited, updated_at)
        VALUES (:page_num, :slug, :title, :content_html, :content_text, :image_count, :is_special, 0, CURRENT_TIMESTAMP)
        ON CONFLICT(slug) DO UPDATE SET
            title = CASE WHEN :overwrite = 1 OR is_edited = 0 THEN :title ELSE title END,
            content_html = CASE WHEN :overwrite = 1 OR is_edited = 0 THEN :content_html ELSE content_html END,
            content_text = CASE WHEN :overwrite = 1 OR is_edited = 0 THEN :content_text ELSE content_text END,
            image_count = :image_count,
            page_num = :page_num,
            is_special = :is_special,
            updated_at = CURRENT_TIMESTAMP
    ");

    $count = 0;
    $db->beginTransaction();

    foreach ($files as $filepath) {
        $rawHtml = file_get_contents($filepath);
        $cleanHtml = clean_html_content($rawHtml);
        $base = basename($filepath);
        $slug = strtolower(pathinfo($base, PATHINFO_FILENAME));
        $pageNum = preg_match('/^\d+$/', $slug) ? (int)$slug : null;
        $isSpecial = $pageNum === null ? 1 : 0;
        $title = extract_title_from_content($cleanHtml, $slug, $pageNum);
        $text = extract_search_text($cleanHtml);
        $imgCount = count_images($cleanHtml);

        $stmtInsert->execute([
            ':page_num' => $pageNum,
            ':slug' => $slug,
            ':title' => $title,
            ':content_html' => $cleanHtml,
            ':content_text' => $text,
            ':image_count' => $imgCount,
            ':is_special' => $isSpecial,
            ':overwrite' => $overwrite ? 1 : 0
        ]);
        $count++;
    }

    $db->commit();


    echo json_encode([
        'success' => true,
        'count' => $count,
        'message' => "Erfolgreich $count Seiten in die Datenbank eingelesen."
    ]);
}

/**
 * Lädt eine einzelne Seite für Viewer oder Editor
 */
function handle_get_page() {
    $db = get_db();
    $page = $_GET['page'] ?? null;
    $slug = $_GET['slug'] ?? null;

    $row = null;
    if ($slug) {
        $stmt = $db->prepare("SELECT * FROM pages WHERE slug = :slug LIMIT 1");
        $stmt->execute([':slug' => strtolower($slug)]);
        $row = $stmt->fetch();
    } elseif ($page !== null) {
        if (is_numeric($page)) {
            $pNum = (int)$page;
            if ($pNum === 0) {
                $stmt = $db->prepare("SELECT * FROM pages WHERE slug = 'inhalt' LIMIT 1");
                $stmt->execute();
                $row = $stmt->fetch();
            } else {
                $stmt = $db->prepare("SELECT * FROM pages WHERE page_num = :p LIMIT 1");
                $stmt->execute([':p' => $pNum]);
                $row = $stmt->fetch();
            }
        } else {
            $stmt = $db->prepare("SELECT * FROM pages WHERE slug = :slug LIMIT 1");
            $stmt->execute([':slug' => strtolower($page)]);
            $row = $stmt->fetch();
        }
    } else {
        // Erste Seite als Default
        $row = $db->query("SELECT * FROM pages ORDER BY page_num ASC, id ASC LIMIT 1")->fetch();
    }

    if (!$row) {
    
    echo json_encode([
            'success' => false,
            'error' => 'Seite nicht gefunden.'
        ]);
        return;
    }

    // Inhaltsverzeichnis als "Seite 0" behandeln
    if ($row['slug'] === 'inhalt') {
        $row['page_num'] = 0;
    }

    // Vorherige und nächste Seite ermitteln
    $prev = null;
    $next = null;
    if ($row['slug'] === 'inhalt' || (isset($row['page_num']) && (int)$row['page_num'] === 0)) {
        // Inhaltsverzeichnis (Seite 0): kein Zurück, Weiter zu Seite 1
        $prev = null;
        $nextRow = $db->query("SELECT page_num, slug, title FROM pages WHERE page_num = 1 LIMIT 1")->fetch();
        $next = $nextRow ?: null;
    } elseif ($row['page_num'] !== null) {
        $p = (int)$row['page_num'];
        if ($p === 1) {
            // Seite 1: Zurück zum Inhaltsverzeichnis (Seite 0)
            $inhaltRow = $db->query("SELECT page_num, slug, title FROM pages WHERE slug = 'inhalt' LIMIT 1")->fetch();
            if ($inhaltRow) {
                $prev = [
                    'page_num' => 0,
                    'slug' => 'inhalt',
                    'title' => $inhaltRow['title'] ?? 'Inhaltsverzeichnis'
                ];
            } else {
                $prev = null;
            }
        } else {
            $prevRow = $db->query("SELECT page_num, slug, title FROM pages WHERE page_num < $p ORDER BY page_num DESC LIMIT 1")->fetch();
            $prev = $prevRow ?: null;
        }
        $nextRow = $db->query("SELECT page_num, slug, title FROM pages WHERE page_num > $p ORDER BY page_num ASC LIMIT 1")->fetch();
        $next = $nextRow ?: null;
    }

    $totalNumerical = (int)$db->query("SELECT COUNT(*) FROM pages WHERE page_num IS NOT NULL")->fetchColumn();


    echo json_encode([
        'success' => true,
        'page' => $row,
        'prev' => $prev,
        'next' => $next,
        'total_numerical' => $totalNumerical
    ]);
}

/**
 * Speichert eine bearbeitete Seite
 */
function handle_save_page() {
    $db = get_db();
    $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;

    $slug = $input['slug'] ?? '';
    $title = trim($input['title'] ?? '');
    $contentHtml = trim($input['content_html'] ?? '');

    if (empty($slug)) {
        throw new Exception("Kein Slug angegeben.");
    }

    // Clean text für Suche extrahieren
    $text = extract_search_text($contentHtml);
    $imgCount = count_images($contentHtml);

    $stmt = $db->prepare("
        UPDATE pages 
        SET title = :title,
            content_html = :content_html,
            content_text = :content_text,
            image_count = :image_count,
            is_edited = 1,
            updated_at = CURRENT_TIMESTAMP
        WHERE slug = :slug
    ");

    $stmt->execute([
        ':title' => $title,
        ':content_html' => $contentHtml,
        ':content_text' => $text,
        ':image_count' => $imgCount,
        ':slug' => strtolower($slug)
    ]);


    echo json_encode([
        'success' => true,
        'message' => 'Seite erfolgreich in der Datenbank gespeichert.'
    ]);
}

/**
 * Setzt eine Seite auf den ursprünglichen OCR-Stand zurück (direkt aus der Originaldatei)
 */
function handle_reset_page() {
    $db = get_db();
    $ocrDir = get_ocr_directory();
    $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
    $slug = strtolower($input['slug'] ?? '');

    if (empty($slug)) {
        throw new Exception("Kein Slug angegeben.");
    }

    // Originaldatei im OCR-Ordner suchen
    $candidates = [
        $ocrDir . '/' . $slug . '.html',
        $ocrDir . '/' . str_pad($slug, 3, '0', STR_PAD_LEFT) . '.html',
        $ocrDir . '/' . ucfirst($slug) . '.html',
        $ocrDir . '/inhalt.html',
        $ocrDir . '/Erklaerung.html',
        $ocrDir . '/Alphabetisches_Sachregister.html',
    ];

    $foundFile = null;
    foreach ($candidates as $cand) {
        if (file_exists($cand) && strtolower(pathinfo($cand, PATHINFO_FILENAME)) === $slug) {
            $foundFile = $cand;
            break;
        }
    }

    if (!$foundFile || !file_exists($foundFile)) {
        throw new Exception("Original-HTML-Datei für '$slug' nicht im OCR-Ordner gefunden.");
    }

    $rawHtml = file_get_contents($foundFile);
    $cleanHtml = clean_html_content($rawHtml);
    $pageNum = preg_match('/^\d+$/', $slug) ? (int)$slug : null;
    $title = extract_title_from_content($cleanHtml, $slug, $pageNum);
    $text = extract_search_text($cleanHtml);
    $imgCount = count_images($cleanHtml);

    $update = $db->prepare("
        UPDATE pages 
        SET title = :title,
            content_html = :content_html,
            content_text = :content_text,
            image_count = :image_count,
            is_edited = 0,
            updated_at = CURRENT_TIMESTAMP
        WHERE slug = :slug
    ");

    $update->execute([
        ':title' => $title,
        ':content_html' => $cleanHtml,
        ':content_text' => $text,
        ':image_count' => $imgCount,
        ':slug' => $slug
    ]);


    echo json_encode([
        'success' => true,
        'message' => 'Seite auf Original-OCR zurückgesetzt.',
        'content_html' => $cleanHtml,
        'title' => $title
    ]);
}

/**
 * Volltextsuche mit Ranking und Treffer-Ausschnitten
 */
function handle_search() {
    $db = get_db();
    $q = trim($_GET['q'] ?? '');

    if (mb_strlen($q) < 2) {
    
    echo json_encode(['success' => true, 'query' => $q, 'results' => []]);
        return;
    }

    $results = [];

    // Versuch mit FTS5
    $ftsSuccess = false;
    try {
        // Suchbegriffe für FTS5 präparieren
        $terms = preg_split('/\s+/', $q);
        $ftsQuery = '';
        foreach ($terms as $t) {
            $t = preg_replace('/[^\p{L}\p{N}]/u', '', $t);
            if (!empty($t)) {
                $ftsQuery .= '"' . $t . '"* ';
            }
        }
        $ftsQuery = trim($ftsQuery);

        if (!empty($ftsQuery)) {
            $stmt = $db->prepare("
                SELECT p.page_num, p.slug, p.title, p.is_special,
                       snippet(pages_fts, 1, '<mark>', '</mark>', '...', 20) as snippet,
                       bm25(pages_fts) as rank
                FROM pages_fts
                JOIN pages p ON p.id = pages_fts.rowid
                WHERE pages_fts MATCH :q
                ORDER BY rank ASC
                LIMIT 150
            ");
            $stmt->execute([':q' => $ftsQuery]);
            $results = $stmt->fetchAll();
            $ftsSuccess = true;
        }
    } catch (Exception $e) {
        $ftsSuccess = false;
    }

    // Fallback auf LIKE Suche
    if (!$ftsSuccess) {
        $stmt = $db->prepare("
            SELECT page_num, slug, title, is_special, content_text
            FROM pages
            WHERE title LIKE :like OR content_text LIKE :like
            ORDER BY CASE WHEN page_num IS NULL THEN 1 ELSE 0 END ASC, page_num ASC
            LIMIT 150
        ");
        $like = '%' . $q . '%';
        $stmt->execute([':like' => $like]);
        $rows = $stmt->fetchAll();
        foreach ($rows as $r) {
            $pos = mb_stripos($r['content_text'], $q);
            $start = max(0, $pos - 60);
            $snippetText = mb_substr($r['content_text'], $start, 160);
            $snippet = htmlspecialchars($snippetText);
            $snippet = preg_replace('/(' . preg_quote($q, '/') . ')/iu', '<mark>$1</mark>', $snippet);
            $results[] = [
                'page_num' => $r['page_num'],
                'slug' => $r['slug'],
                'title' => $r['title'],
                'is_special' => $r['is_special'],
                'snippet' => '...' . $snippet . '...'
            ];
        }
    }


    echo json_encode([
        'success' => true,
        'query' => $q,
        'count' => count($results),
        'results' => $results
    ]);
}

/**
 * Gibt das Inhaltsverzeichnis / Seitenverzeichnis zurück
 */
function handle_toc() {
    $db = get_db();
    $rows = $db->query("
        SELECT id, page_num, slug, title, is_special, is_edited, image_count
        FROM pages
        ORDER BY is_special ASC, page_num ASC, id ASC
    ")->fetchAll();


    echo json_encode([
        'success' => true,
        'total' => count($rows),
        'pages' => $rows
    ], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
}

if (!function_exists('format_bytes')) {
    function format_bytes($bytes, $precision = 2) {
        $units = ['B', 'KB', 'MB', 'GB'];
        $bytes = max($bytes, 0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min($pow, count($units) - 1);
        $bytes /= pow(1024, $pow);
        return round($bytes, $precision) . ' ' . $units[$pow];
    }
}

/**
 * =========================================================================
 * ENDPUNKTE FÜR REZEPTE, ZUTATEN, TECHNIKEN & UTENSILIEN
 * =========================================================================
 */

function handle_get_recipes() {
    $db = get_db();
    $q = trim($_GET['q'] ?? '');
    $ingId = isset($_GET['ingredient_id']) ? (int)$_GET['ingredient_id'] : null;
    $techId = isset($_GET['technique_id']) ? (int)$_GET['technique_id'] : null;
    $utId = isset($_GET['utensil_id']) ? (int)$_GET['utensil_id'] : null;
    $category = trim($_GET['category'] ?? '');

    $sql = "
        SELECT r.id, r.title, r.page_num, r.slug_page, r.recipe_number, r.category,
               (SELECT COUNT(*) FROM recipe_ingredients ri WHERE ri.recipe_id = r.id) as ingredient_count,
               (SELECT COUNT(*) FROM recipe_techniques rt WHERE rt.recipe_id = r.id) as technique_count,
               (SELECT COUNT(*) FROM recipe_utensils ru WHERE ru.recipe_id = r.id) as utensil_count
        FROM recipes r
        WHERE 1=1
    ";
    $params = [];

    if ($q !== '') {
        $sql .= " AND (r.title LIKE :q OR r.instructions LIKE :q)";
        $params[':q'] = '%' . $q . '%';
    }
    if ($category !== '') {
        $sql .= " AND r.category = :cat";
        $params[':cat'] = $category;
    }
    if ($ingId) {
        $sql .= " AND r.id IN (SELECT recipe_id FROM recipe_ingredients WHERE ingredient_id = :ingId)";
        $params[':ingId'] = $ingId;
    }
    if ($techId) {
        $sql .= " AND r.id IN (SELECT recipe_id FROM recipe_techniques WHERE technique_id = :techId)";
        $params[':techId'] = $techId;
    }
    if ($utId) {
        $sql .= " AND r.id IN (SELECT recipe_id FROM recipe_utensils WHERE utensil_id = :utId)";
        $params[':utId'] = $utId;
    }

    $sql .= " ORDER BY (r.page_num IS NULL) ASC, r.page_num ASC, r.title ASC";

    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

    echo json_encode([
        'success' => true,
        'count' => count($rows),
        'recipes' => $rows
    ], JSON_UNESCAPED_UNICODE);
}

function handle_get_recipe_detail() {
    $db = get_db();
    $id = (int)($_GET['id'] ?? 0);
    $stmt = $db->prepare("SELECT * FROM recipes WHERE id = :id LIMIT 1");
    $stmt->execute([':id' => $id]);
    $recipe = $stmt->fetch();

    if (!$recipe) {
        echo json_encode(['success' => false, 'error' => 'Rezept nicht gefunden']);
        return;
    }

    // Zutaten
    $stmtIng = $db->prepare("
        SELECT i.id, i.name, i.category, ri.amount, ri.unit, ri.notes
        FROM recipe_ingredients ri
        JOIN ingredients i ON i.id = ri.ingredient_id
        WHERE ri.recipe_id = :id
        ORDER BY ri.rowid ASC
    ");
    $stmtIng->execute([':id' => $id]);
    $ingredients = $stmtIng->fetchAll();

    // Techniken
    $stmtTech = $db->prepare("
        SELECT t.id, t.name, t.category, t.description, rt.notes
        FROM recipe_techniques rt
        JOIN techniques t ON t.id = rt.technique_id
        WHERE rt.recipe_id = :id
        ORDER BY t.name ASC
    ");
    $stmtTech->execute([':id' => $id]);
    $techniques = $stmtTech->fetchAll();

    // Utensilien
    $stmtUt = $db->prepare("
        SELECT u.id, u.name, u.category, u.description, ru.notes
        FROM recipe_utensils ru
        JOIN utensils u ON u.id = ru.utensil_id
        WHERE ru.recipe_id = :id
        ORDER BY u.name ASC
    ");
    $stmtUt->execute([':id' => $id]);
    $utensils = $stmtUt->fetchAll();

    echo json_encode([
        'success' => true,
        'recipe' => $recipe,
        'ingredients' => $ingredients,
        'techniques' => $techniques,
        'utensils' => $utensils
    ], JSON_UNESCAPED_UNICODE);
}

function handle_get_ingredients() {
    $db = get_db();
    $q = trim($_GET['q'] ?? '');
    $sql = "
        SELECT i.id, i.name, i.category, COUNT(DISTINCT ri.recipe_id) as recipe_count
        FROM ingredients i
        LEFT JOIN recipe_ingredients ri ON i.id = ri.ingredient_id
    ";
    $params = [];
    if ($q !== '') {
        $sql .= " WHERE i.name LIKE :q";
        $params[':q'] = '%' . $q . '%';
    }
    $sql .= " GROUP BY i.id ORDER BY recipe_count DESC, i.name ASC";
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();
    echo json_encode(['success' => true, 'count' => count($rows), 'ingredients' => $rows], JSON_UNESCAPED_UNICODE);
}

function handle_get_ingredient_detail() {
    $db = get_db();
    $id = (int)($_GET['id'] ?? 0);
    $stmt = $db->prepare("SELECT * FROM ingredients WHERE id = :id LIMIT 1");
    $stmt->execute([':id' => $id]);
    $ingredient = $stmt->fetch();
    if (!$ingredient) {
        echo json_encode(['success' => false, 'error' => 'Zutat nicht gefunden']);
        return;
    }

    // Rezepte mit dieser Zutat
    $stmtRec = $db->prepare("
        SELECT r.id, r.title, r.page_num, r.slug_page, r.category, ri.amount, ri.unit, ri.notes
        FROM recipe_ingredients ri
        JOIN recipes r ON r.id = ri.recipe_id
        WHERE ri.ingredient_id = :id
        ORDER BY (r.page_num IS NULL) ASC, r.page_num ASC, r.title ASC
    ");
    $stmtRec->execute([':id' => $id]);
    $recipes = $stmtRec->fetchAll();

    // Verknüpfte Techniken
    $stmtTech = $db->prepare("
        SELECT DISTINCT t.id, t.name, t.category, COUNT(DISTINCT r.id) as shared_recipes
        FROM techniques t
        JOIN recipe_techniques rt ON t.id = rt.technique_id
        JOIN recipes r ON r.id = rt.recipe_id
        JOIN recipe_ingredients ri ON r.id = ri.recipe_id
        WHERE ri.ingredient_id = :id
        GROUP BY t.id
        ORDER BY shared_recipes DESC, t.name ASC
    ");
    $stmtTech->execute([':id' => $id]);
    $techniques = $stmtTech->fetchAll();

    // Verknüpfte Utensilien
    $stmtUt = $db->prepare("
        SELECT DISTINCT u.id, u.name, u.category, COUNT(DISTINCT r.id) as shared_recipes
        FROM utensils u
        JOIN recipe_utensils ru ON u.id = ru.utensil_id
        JOIN recipes r ON r.id = ru.recipe_id
        JOIN recipe_ingredients ri ON r.id = ri.recipe_id
        WHERE ri.ingredient_id = :id
        GROUP BY u.id
        ORDER BY shared_recipes DESC, u.name ASC
    ");
    $stmtUt->execute([':id' => $id]);
    $utensils = $stmtUt->fetchAll();

    echo json_encode([
        'success' => true,
        'ingredient' => $ingredient,
        'recipes' => $recipes,
        'techniques' => $techniques,
        'utensils' => $utensils
    ], JSON_UNESCAPED_UNICODE);
}

function handle_get_techniques() {
    $db = get_db();
    $q = trim($_GET['q'] ?? '');
    $sql = "
        SELECT t.id, t.name, t.category, t.description, COUNT(DISTINCT rt.recipe_id) as recipe_count
        FROM techniques t
        LEFT JOIN recipe_techniques rt ON t.id = rt.technique_id
    ";
    $params = [];
    if ($q !== '') {
        $sql .= " WHERE t.name LIKE :q OR t.description LIKE :q";
        $params[':q'] = '%' . $q . '%';
    }
    $sql .= " GROUP BY t.id ORDER BY recipe_count DESC, t.name ASC";
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();
    echo json_encode(['success' => true, 'count' => count($rows), 'techniques' => $rows], JSON_UNESCAPED_UNICODE);
}

function handle_get_technique_detail() {
    $db = get_db();
    $id = (int)($_GET['id'] ?? 0);
    $stmt = $db->prepare("SELECT * FROM techniques WHERE id = :id LIMIT 1");
    $stmt->execute([':id' => $id]);
    $technique = $stmt->fetch();
    if (!$technique) {
        echo json_encode(['success' => false, 'error' => 'Technik nicht gefunden']);
        return;
    }

    // Rezepte mit dieser Technik
    $stmtRec = $db->prepare("
        SELECT r.id, r.title, r.page_num, r.slug_page, r.category
        FROM recipe_techniques rt
        JOIN recipes r ON r.id = rt.recipe_id
        WHERE rt.technique_id = :id
        ORDER BY (r.page_num IS NULL) ASC, r.page_num ASC, r.title ASC
    ");
    $stmtRec->execute([':id' => $id]);
    $recipes = $stmtRec->fetchAll();

    // Verknüpfte Zutaten
    $stmtIng = $db->prepare("
        SELECT DISTINCT i.id, i.name, i.category, COUNT(DISTINCT r.id) as shared_recipes
        FROM ingredients i
        JOIN recipe_ingredients ri ON i.id = ri.ingredient_id
        JOIN recipes r ON r.id = ri.recipe_id
        JOIN recipe_techniques rt ON r.id = rt.recipe_id
        WHERE rt.technique_id = :id
        GROUP BY i.id
        ORDER BY shared_recipes DESC, i.name ASC
    ");
    $stmtIng->execute([':id' => $id]);
    $ingredients = $stmtIng->fetchAll();

    // Verknüpfte Utensilien
    $stmtUt = $db->prepare("
        SELECT DISTINCT u.id, u.name, u.category, COUNT(DISTINCT r.id) as shared_recipes
        FROM utensils u
        JOIN recipe_utensils ru ON u.id = ru.utensil_id
        JOIN recipes r ON r.id = ru.recipe_id
        JOIN recipe_techniques rt ON r.id = rt.recipe_id
        WHERE rt.technique_id = :id
        GROUP BY u.id
        ORDER BY shared_recipes DESC, u.name ASC
    ");
    $stmtUt->execute([':id' => $id]);
    $utensils = $stmtUt->fetchAll();

    echo json_encode([
        'success' => true,
        'technique' => $technique,
        'recipes' => $recipes,
        'ingredients' => $ingredients,
        'utensils' => $utensils
    ], JSON_UNESCAPED_UNICODE);
}

function handle_get_utensils() {
    $db = get_db();
    $q = trim($_GET['q'] ?? '');
    $sql = "
        SELECT u.id, u.name, u.category, u.description, COUNT(DISTINCT ru.recipe_id) as recipe_count
        FROM utensils u
        LEFT JOIN recipe_utensils ru ON u.id = ru.utensil_id
    ";
    $params = [];
    if ($q !== '') {
        $sql .= " WHERE u.name LIKE :q OR u.description LIKE :q";
        $params[':q'] = '%' . $q . '%';
    }
    $sql .= " GROUP BY u.id ORDER BY recipe_count DESC, u.name ASC";
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();
    echo json_encode(['success' => true, 'count' => count($rows), 'utensils' => $rows], JSON_UNESCAPED_UNICODE);
}

function handle_get_utensil_detail() {
    $db = get_db();
    $id = (int)($_GET['id'] ?? 0);
    $stmt = $db->prepare("SELECT * FROM utensils WHERE id = :id LIMIT 1");
    $stmt->execute([':id' => $id]);
    $utensil = $stmt->fetch();
    if (!$utensil) {
        echo json_encode(['success' => false, 'error' => 'Utensil nicht gefunden']);
        return;
    }

    // Rezepte mit diesem Utensil
    $stmtRec = $db->prepare("
        SELECT r.id, r.title, r.page_num, r.slug_page, r.category
        FROM recipe_utensils ru
        JOIN recipes r ON r.id = ru.recipe_id
        WHERE ru.utensil_id = :id
        ORDER BY (r.page_num IS NULL) ASC, r.page_num ASC, r.title ASC
    ");
    $stmtRec->execute([':id' => $id]);
    $recipes = $stmtRec->fetchAll();

    // Verknüpfte Zutaten
    $stmtIng = $db->prepare("
        SELECT DISTINCT i.id, i.name, i.category, COUNT(DISTINCT r.id) as shared_recipes
        FROM ingredients i
        JOIN recipe_ingredients ri ON i.id = ri.ingredient_id
        JOIN recipes r ON r.id = ri.recipe_id
        JOIN recipe_utensils ru ON r.id = ru.recipe_id
        WHERE ru.utensil_id = :id
        GROUP BY i.id
        ORDER BY shared_recipes DESC, i.name ASC
    ");
    $stmtIng->execute([':id' => $id]);
    $ingredients = $stmtIng->fetchAll();

    // Verknüpfte Techniken
    $stmtTech = $db->prepare("
        SELECT DISTINCT t.id, t.name, t.category, COUNT(DISTINCT r.id) as shared_recipes
        FROM techniques t
        JOIN recipe_techniques rt ON t.id = rt.technique_id
        JOIN recipes r ON r.id = rt.recipe_id
        JOIN recipe_utensils ru ON r.id = ru.recipe_id
        WHERE ru.utensil_id = :id
        GROUP BY t.id
        ORDER BY shared_recipes DESC, t.name ASC
    ");
    $stmtTech->execute([':id' => $id]);
    $techniques = $stmtTech->fetchAll();

    echo json_encode([
        'success' => true,
        'utensil' => $utensil,
        'recipes' => $recipes,
        'ingredients' => $ingredients,
        'techniques' => $techniques
    ], JSON_UNESCAPED_UNICODE);
}

function handle_get_page_recipes() {
    $db = get_db();
    $pageNum = isset($_GET['page_num']) ? (int)$_GET['page_num'] : null;
    $slug = $_GET['slug'] ?? null;

    if ($pageNum !== null) {
        $stmt = $db->prepare("SELECT id, title, page_num, slug_page, category FROM recipes WHERE page_num = :p ORDER BY title ASC");
        $stmt->execute([':p' => $pageNum]);
    } else {
        $stmt = $db->prepare("SELECT id, title, page_num, slug_page, category FROM recipes WHERE slug_page = :s ORDER BY title ASC");
        $stmt->execute([':s' => $slug]);
    }
    $recipes = $stmt->fetchAll();
    echo json_encode(['success' => true, 'recipes' => $recipes], JSON_UNESCAPED_UNICODE);
}
