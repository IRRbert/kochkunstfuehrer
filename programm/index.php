<?php
/**
 * index.php - Auguste Escoffier: Kochkunstführer
 * Startseite & Navigations-Hub
 */
require_once __DIR__ . '/db.php';

$dbFile = DB_FILE;
$dbExists = file_exists($dbFile);
$totalCount = 0;
$editedCount = 0;
$dbSizeHuman = '0 B';

if ($dbExists) {
    $db = get_db();
    $totalCount = (int)$db->query("SELECT COUNT(*) FROM pages")->fetchColumn();
    $editedCount = (int)$db->query("SELECT COUNT(*) FROM pages WHERE is_edited = 1")->fetchColumn();
    $dbSizeHuman = format_bytes(filesize($dbFile));
}

$ocrDir = get_ocr_directory();
$ocrFilesCount = is_dir($ocrDir) ? count(glob($ocrDir . '/*.html')) : 0;
?>
<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Auguste Escoffier – Kochkunstführer Portal</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@600;700;800&family=EB+Garamond:ital,wght@0,400;0,600;1,400&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #8b2635;
            --primary-dark: #681c27;
            --accent: #d4af37;
            --accent-hover: #b89728;
            --bg: #f5f1ea;
            --card-bg: #ffffff;
            --text: #2c2725;
            --text-muted: #706863;
            --border: #e0d8cc;
            --radius: 12px;
            --shadow: 0 10px 30px rgba(0,0,0,0.06);
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            background: var(--bg);
            color: var(--text);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 40px 20px;
        }
        .portal-wrapper {
            width: 100%;
            max-width: 980px;
        }
        .hero {
            text-align: center;
            margin-bottom: 40px;
        }
        .hero-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: #e8dfd1;
            color: var(--primary);
            padding: 6px 14px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
            margin-bottom: 15px;
            letter-spacing: 0.5px;
        }
        .hero h1 {
            font-family: 'Cinzel', Georgia, serif;
            font-size: 2.8rem;
            color: var(--primary);
            letter-spacing: 1px;
            margin-bottom: 10px;
        }
        .hero p {
            font-family: 'EB Garamond', Georgia, serif;
            font-size: 1.35rem;
            color: var(--text-muted);
            font-style: italic;
        }

        .cards-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(290px, 1fr));
            gap: 24px;
            margin-bottom: 35px;
        }
        .portal-card {
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 30px;
            box-shadow: var(--shadow);
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            text-decoration: none;
            color: inherit;
            transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
            overflow: hidden;
        }
        .portal-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: transparent;
            transition: background 0.25s;
        }
        .portal-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 16px 36px rgba(0,0,0,0.1);
            border-color: var(--accent);
        }
        .portal-card.card-reader:hover::before { background: var(--primary); }
        .portal-card.card-editor:hover::before { background: var(--accent); }
        .portal-card.card-import:hover::before { background: #28a745; }

        .card-icon {
            width: 58px;
            height: 58px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.6rem;
            margin-bottom: 20px;
        }
        .card-reader .card-icon { background: #faeaec; color: var(--primary); }
        .card-editor .card-icon { background: #fdf6e2; color: #b8860b; }
        .card-import .card-icon { background: #eaf6ed; color: #28a745; }

        .card-title {
            font-size: 1.35rem;
            font-weight: 700;
            margin-bottom: 10px;
            color: var(--text);
        }
        .card-desc {
            font-size: 0.95rem;
            color: var(--text-muted);
            line-height: 1.55;
            margin-bottom: 25px;
            flex: 1;
        }
        .card-action {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-weight: 600;
            font-size: 0.95rem;
            color: var(--primary);
            transition: gap 0.2s;
        }
        .portal-card:hover .card-action {
            gap: 12px;
        }

        .status-strip {
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 18px 24px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 16px;
            font-size: 0.9rem;
            box-shadow: 0 2px 8px rgba(0,0,0,0.03);
        }
        .status-items {
            display: flex;
            gap: 24px;
            flex-wrap: wrap;
        }
        .status-item {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .status-item strong { color: var(--primary); font-size: 1.05rem; }

        @media (max-width: 640px) {
            body {
                padding: 24px 14px;
                justify-content: flex-start;
            }
            .hero {
                margin-bottom: 24px;
            }
            .hero h1 {
                font-size: 2.1rem;
            }
            .hero p {
                font-size: 1.15rem;
            }
            .cards-grid {
                grid-template-columns: 1fr;
                gap: 16px;
                margin-bottom: 24px;
            }
            .portal-card {
                padding: 20px;
            }
            .card-icon {
                width: 48px;
                height: 48px;
                font-size: 1.35rem;
                margin-bottom: 14px;
            }
            .card-title {
                font-size: 1.2rem;
            }
            .card-desc {
                font-size: 0.88rem;
                margin-bottom: 18px;
            }
            .status-strip {
                padding: 14px 16px;
            }
            .status-items {
                gap: 12px;
            }
        }
    </style>
</head>
<body>

<div class="portal-wrapper">
    <div class="hero">
        <div class="hero-badge">
            <i class="fa-solid fa-utensils"></i> Le Guide Culinaire
        </div>
        <h1>Auguste Escoffier</h1>
        <p>A. Escoffier – Kochkunstführer • Digitales Portal</p>
    </div>

    <div class="cards-grid">
        <!-- 1. BUCH LESEN -->
        <a href="buch.php" class="portal-card card-reader">
            <div>
                <div class="card-icon"><i class="fa-solid fa-book-open"></i></div>
                <h2 class="card-title">Buch lesen</h2>
                <p class="card-desc">
                    Interaktive Buch-Präsentation aus der Datenbank mit Inhaltsverzeichnis, Volltextsuche, Schriftgrößen-Anpassung, Themen (Hell, Pergament, Sepia, Dunkel) und Schnellnavigation.
                </p>
            </div>
            <div class="card-action">
                Buch öffnen <i class="fa-solid fa-arrow-right"></i>
            </div>
        </a>

        <!-- 2. OCR-EDITOR -->
        <a href="editor.php" class="portal-card card-editor">
            <div>
                <div class="card-icon"><i class="fa-solid fa-pen-to-square"></i></div>
                <h2 class="card-title">OCR-Editor</h2>
                <p class="card-desc">
                    Seiten korrigieren und bearbeiten. Mit visuellem WYSIWYG-Editor, Quellcode-Ansicht, Split-Screen Live-Vorschau und automatischen OCR-Reparaturwerkzeugen.
                </p>
            </div>
            <div class="card-action">
                Editor starten <i class="fa-solid fa-arrow-right"></i>
            </div>
        </a>

        <!-- 
	3. DATENBANK-IMPORT temporär entfernt , nur bei bedarf aktivieren!
        <a href="import.php" class="portal-card card-import">
            <div>
                <div class="card-icon"><i class="fa-solid fa-database"></i></div>
                <h2 class="card-title">Datenbank-Import</h2>
                <p class="card-desc">
                    Liest alle > 765 gescannten HTML-Seiten aus <code>buch_escoffier_ocr</code> in die SQLite-Datenbank ein. Mit Live-Fortschrittsanzeige und Protokoll.
                </p>
            </div>
            <div class="card-action">
                Import-Tool öffnen <i class="fa-solid fa-arrow-right"></i>
            </div>
        </a>
	-->



    </div>

    <!-- DATENBANK STATUS LEISTE -->
    <div class="status-strip">
        <div class="status-items">
            <div class="status-item">
                <i class="fa-solid fa-database" style="color:var(--primary);"></i>
                <span>Datenbank: <strong><?= $dbExists ? 'Aktiv (SQLite)' : 'Nicht initialisiert' ?></strong></span>
            </div>
            <div class="status-item">
                <i class="fa-solid fa-file-lines" style="color:#28a745;"></i>
                <span>Seiten in DB: <strong><?= $totalCount ?></strong> von <?= $ocrFilesCount ?></span>
            </div>
            <div class="status-item">
                <i class="fa-solid fa-check-double" style="color:#b8860b;"></i>
                <span>Manuell korrigiert: <strong><?= $editedCount ?></strong></span>
            </div>
            <div class="status-item">
                <i class="fa-solid fa-hard-drive" style="color:#6c757d;"></i>
                <span>Größe: <strong><?= $dbSizeHuman ?></strong></span>
            </div>
        </div>

        <div>
            <?php if ($totalCount > 0): ?>
                <span style="color:#28a745; font-weight:600;"><i class="fa-solid fa-circle-check"></i> Einsatzbereit</span>
            <?php else: ?>
                <span style="color:#e67e22; font-weight:600;"><i class="fa-solid fa-triangle-exclamation"></i> Bitte zuerst importieren</span>
            <?php endif; ?>
        </div>
    </div>
</div>

</body>
</html>
