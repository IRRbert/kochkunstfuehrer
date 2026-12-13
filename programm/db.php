<?php
/**
 * db.php - Datenbankverbindung und Hilfsfunktionen für das Escoffier-Kochbuch
 * Nutzt SQLite (PDO) für maximale Portabilität und Performance ohne Konfigurationsaufwand.
 */

// Fehlerberichterstattung aktivieren
error_reporting(E_ALL);
ini_set('display_errors', '0');

define('DB_FILE', __DIR__ . '/escoffier.db');

// Mögliche OCR-Verzeichnisse auflisten (automatische Erkennung)
function get_ocr_directory() {
    $candidates = [
        __DIR__ . '/buch_escoffier_ocr',
        __DIR__ . '/00_Koch_online/buch_escoffier_ocr',
        __DIR__ . '/buch_ocr',
        dirname(__DIR__) . '/Buch_prog/buch_ocr',
    ];
    foreach ($candidates as $cand) {
        if (is_dir($cand)) {
            return realpath($cand);
        }
    }
    return realpath(__DIR__ . '/buch_escoffier_ocr') ?: (__DIR__ . '/buch_escoffier_ocr');
}

/**
 * Gibt eine PDO-Verbindung zur SQLite-Datenbank zurück und initialisiert Tabellen falls nötig.
 */
function get_db() {
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }

    $isNew = !file_exists(DB_FILE);
    $pdo = new PDO('sqlite:' . DB_FILE);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

    // SQLite Performance-Optimierungen
    $pdo->exec('PRAGMA journal_mode = WAL;');
    $pdo->exec('PRAGMA synchronous = NORMAL;');
    $pdo->exec('PRAGMA foreign_keys = ON;');

    // Tabellen anlegen
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS pages (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            page_num INTEGER NULL,
            slug TEXT UNIQUE NOT NULL,
            title TEXT NOT NULL,
            content_html TEXT NOT NULL,
            content_text TEXT NOT NULL,
            image_count INTEGER DEFAULT 0,
            is_special INTEGER DEFAULT 0,
            is_edited INTEGER DEFAULT 0,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
        );

        CREATE INDEX IF NOT EXISTS idx_page_num ON pages(page_num);
        CREATE INDEX IF NOT EXISTS idx_slug ON pages(slug);
        CREATE INDEX IF NOT EXISTS idx_is_special ON pages(is_special);
    ");

    // FTS5 Volltextsuche-Tabelle anlegen (External Content Table - extrem platzsparend)
    try {
        $pdo->exec("
            CREATE VIRTUAL TABLE IF NOT EXISTS pages_fts USING fts5(
                title,
                content_text,
                content='pages',
                content_rowid='id'
            );

            -- Trigger für automatische Synchronisation der Volltextsuche
            CREATE TRIGGER IF NOT EXISTS pages_ai AFTER INSERT ON pages BEGIN
                INSERT INTO pages_fts(rowid, title, content_text)
                VALUES (new.id, new.title, new.content_text);
            END;

            CREATE TRIGGER IF NOT EXISTS pages_ad AFTER DELETE ON pages BEGIN
                INSERT INTO pages_fts(pages_fts, rowid, title, content_text)
                VALUES('delete', old.id, old.title, old.content_text);
            END;

            CREATE TRIGGER IF NOT EXISTS pages_au AFTER UPDATE ON pages BEGIN
                INSERT INTO pages_fts(pages_fts, rowid, title, content_text)
                VALUES('delete', old.id, old.title, old.content_text);
                INSERT INTO pages_fts(rowid, title, content_text)
                VALUES (new.id, new.title, new.content_text);
            END;
        ");
    } catch (Exception $e) {
        // Fallback
    }

    // Tabellen für Rezepte, Zutaten, Techniken, Utensilien und Verknüpfungen
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS recipes (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            page_num INTEGER NULL,
            slug_page TEXT NULL,
            recipe_number INTEGER NULL,
            title TEXT NOT NULL,
            category TEXT NULL,
            instructions TEXT NULL,
            notes TEXT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        );
        CREATE INDEX IF NOT EXISTS idx_recipes_page_num ON recipes(page_num);
        CREATE INDEX IF NOT EXISTS idx_recipes_slug_page ON recipes(slug_page);
        CREATE INDEX IF NOT EXISTS idx_recipes_title ON recipes(title);

        CREATE TABLE IF NOT EXISTS ingredients (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT UNIQUE NOT NULL,
            category TEXT NULL,
            description TEXT NULL
        );
        CREATE INDEX IF NOT EXISTS idx_ingredients_name ON ingredients(name);

        CREATE TABLE IF NOT EXISTS techniques (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT UNIQUE NOT NULL,
            category TEXT NULL,
            description TEXT NULL
        );
        CREATE INDEX IF NOT EXISTS idx_techniques_name ON techniques(name);

        CREATE TABLE IF NOT EXISTS utensils (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT UNIQUE NOT NULL,
            category TEXT NULL,
            description TEXT NULL
        );
        CREATE INDEX IF NOT EXISTS idx_utensils_name ON utensils(name);

        CREATE TABLE IF NOT EXISTS recipe_ingredients (
            recipe_id INTEGER NOT NULL,
            ingredient_id INTEGER NOT NULL,
            amount REAL NULL,
            unit TEXT NULL,
            notes TEXT NULL,
            PRIMARY KEY (recipe_id, ingredient_id),
            FOREIGN KEY (recipe_id) REFERENCES recipes(id) ON DELETE CASCADE,
            FOREIGN KEY (ingredient_id) REFERENCES ingredients(id) ON DELETE CASCADE
        );
        CREATE INDEX IF NOT EXISTS idx_ri_recipe ON recipe_ingredients(recipe_id);
        CREATE INDEX IF NOT EXISTS idx_ri_ingredient ON recipe_ingredients(ingredient_id);

        CREATE TABLE IF NOT EXISTS recipe_techniques (
            recipe_id INTEGER NOT NULL,
            technique_id INTEGER NOT NULL,
            notes TEXT NULL,
            PRIMARY KEY (recipe_id, technique_id),
            FOREIGN KEY (recipe_id) REFERENCES recipes(id) ON DELETE CASCADE,
            FOREIGN KEY (technique_id) REFERENCES techniques(id) ON DELETE CASCADE
        );
        CREATE INDEX IF NOT EXISTS idx_rt_recipe ON recipe_techniques(recipe_id);
        CREATE INDEX IF NOT EXISTS idx_rt_technique ON recipe_techniques(technique_id);

        CREATE TABLE IF NOT EXISTS recipe_utensils (
            recipe_id INTEGER NOT NULL,
            utensil_id INTEGER NOT NULL,
            notes TEXT NULL,
            PRIMARY KEY (recipe_id, utensil_id),
            FOREIGN KEY (recipe_id) REFERENCES recipes(id) ON DELETE CASCADE,
            FOREIGN KEY (utensil_id) REFERENCES utensils(id) ON DELETE CASCADE
        );
        CREATE INDEX IF NOT EXISTS idx_ru_recipe ON recipe_utensils(recipe_id);
        CREATE INDEX IF NOT EXISTS idx_ru_utensil ON recipe_utensils(utensil_id);
    ");

    return $pdo;
}

/**
 * Zieht den sauberen Body-Inhalt aus einer HTML-Datei, normalisiert Bildpfade
 * und bereinigt OCR-Worttrennungen sowie Zeilenumbrüche für ein erstklassiges Leseerlebnis.
 */
function clean_html_content($html) {
    // UTF-8 sicherstellen
    if (!mb_check_encoding($html, 'UTF-8')) {
        $html = mb_convert_encoding($html, 'UTF-8', 'ISO-8859-1, Windows-1252');
    }

    // Body-Inhalt extrahieren
    if (preg_match('/<body[^>]*>(.*?)<\/body>/si', $html, $matches)) {
        $content = $matches[1];
    } else {
        $content = $html;
    }

    // 1. Numerische HTML-Entities zu echten UTF-8-Zeichen decodieren (z. B. &#252; -> ü, &#8212; -> —)
    $content = html_entity_decode($content, ENT_QUOTES | ENT_HTML5, 'UTF-8');

    // 2. Unerwünschte Scripte entfernen
    $content = preg_replace('/<script\b[^>]*>(.*?)<\/script>/is', '', $content);

    // 3. Bild-URLs vereinheitlichen: immer auf buch_escoffier_ocr/... verweisen
    $content = preg_replace_callback('/<img\s+([^>]*?)src=["\']([^"\']+)["\']([^>]*)>/i', function($m) {
        $before = $m[1];
        $src = $m[2];
        $after = $m[3];

        $filename = basename($src);
        $newSrc = 'buch_escoffier_ocr/' . $filename;
        return '<img ' . $before . 'src="' . htmlspecialchars($newSrc) . '"' . $after . ' class="book-image" loading="lazy">';
    }, $content);

    // 4. Worttrennungen am Zeilenumbruch über </p><p> hinweg zusammenfügen
    // z. B. zusam-<br/></p><p>mengesetzten -> zusammengesetzten
    $content = preg_replace('/([\p{L}]+)\s*-\s*(?:<br\s*\/?>)?\s*<\/p>\s*<p[^>]*>\s*([\p{L}]+)/u', '$1$2', $content);

    // 5. Worttrennungen am Zeilenumbruch über <br/> zusammenfügen
    // z. B. Gebrauchs-<br/>fonds -> Gebrauchsfonds, Bei-<br/>fügen -> Beifügen
    $content = preg_replace('/([\p{L}]+)\s*-\s*<br\s*\/?>\s*([\p{L}]+)/u', '$1$2', $content);

    // 6. Worttrennungen am reinen Zeilenumbruch (\n) zusammenfügen
    $content = preg_replace('/([\p{L}]+)\s*-\s*\r?\n\s*([\p{L}]+)/u', '$1$2', $content);

    // 7. OCR-Fehlformatierungen bei Bindestrichen korrigieren (z. B. "Fasten -Sauce" -> "Fasten-Sauce", "be -stehen" -> "bestehen")
    $content = preg_replace('/([\p{L}]+)\s+-\s*([\p{L}]+)/u', '$1-$2', $content);

    // 8. Weiche Druckzeilenumbrüche (<br/>) mitten im Fließtext durch Leerzeichen ersetzen
    // Beibehalten nach Doppelpunkten, Aufzählungspunkten (•) oder vor/nach Überschriften (</b>, </i>, </h3>)
    $content = preg_replace('/(?<![:•>])\s*<br\s*\/?>\s*(?!<(?:b|i|strong|em|h[1-6])|<\/(?:b|strong|h[1-6]))/iu', ' ', $content);

    // 9. Leere Tags und überflüssige Umbrüche am Absatzende entfernen
    $content = preg_replace('/<(b|i|em|strong)>\s*<\/\1>/u', '', $content);
    $content = preg_replace('/<br\s*\/?>\s*<\/p>/u', '</p>', $content);

    // 10. Mehrfache Leerzeichen normalisieren
    $content = preg_replace('/[ \t]{2,}/u', ' ', $content);

    return trim($content);
}

/**
 * Ermittelt einen passenden Titel für die Seite.
 */
function extract_title_from_content($content, $slug, $pageNum) {
    if ($slug === 'inhalt') return 'Inhaltsverzeichnis';
    if ($slug === 'erklaerung') return 'Erklärung der Fachausdrücke';
    if ($slug === 'alphabetisches_sachregister') return 'Alphabetisches Sachregister';

    $cleanText = function($raw) {
        $withSpaces = preg_replace('/<br\s*\/?>/i', ' – ', $raw);
        $stripped = trim(strip_tags($withSpaces));
        $decoded = html_entity_decode($stripped, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $normalized = preg_replace('/\s+/', ' ', $decoded);
        $clean = trim($normalized);
        return preg_replace('/^[\s–—\-]+|[\s–—\-]+$/u', '', $clean);
    };

    // Suche nach <h1> oder <h2>
    if (preg_match('/<h[12][^>]*>(.*?)<\/h[12]>/si', $content, $m)) {
        $clean = $cleanText($m[1]);
        if (!empty($clean)) return $clean;
    }

    // Suche nach passendem fettem Text (<b>...</b>), generische Schlagwörter wie "Anmerkung" überspringen
    if (preg_match_all('/<b>(.*?)<\/b>/si', $content, $allB)) {
        foreach ($allB[1] as $bMatch) {
            $clean = $cleanText($bMatch);
            if (preg_match('/^(?:Anmerkung|Proportionen|Zubereitung|Zutaten|Hinweis|N\.B\.|NB|Nota)/i', $clean)) {
                continue;
            }
            if (mb_strlen($clean) > 3 && mb_strlen($clean) < 90) {
                return $clean;
            }
        }
    }

    // Suche nach erstem Absatz (<p>...</p>)
    if (preg_match('/<p[^>]*>(.*?)<\/p>/si', $content, $m)) {
        $clean = $cleanText($m[1]);
        if (mb_strlen($clean) > 3 && mb_strlen($clean) < 70) {
            return $clean;
        }
    }

    return $pageNum ? "Seite $pageNum" : ucfirst(str_replace('_', ' ', $slug));
}

/**
 * Extrahiert reinen Text für Suchindizierung
 */
function extract_search_text($html) {
    $text = strip_tags($html);
    $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $text = preg_replace('/\s+/', ' ', $text);
    return trim($text);
}

/**
 * Zählt enthaltene Bilder
 */
function count_images($html) {
    return preg_match_all('/<img\s+[^>]*src=/i', $html);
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

