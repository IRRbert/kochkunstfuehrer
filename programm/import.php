<?php
/**
 * import.php - Auguste Escoffier: Buch in Datenbank einlesen
 */
require_once __DIR__ . '/db.php';
$ocrDir = get_ocr_directory();
$ocrCount = is_dir($ocrDir) ? count(glob($ocrDir . '/*.html')) : 0;
$dbExists = file_exists(DB_FILE);
$dbCount = 0;
$editedCount = 0;
if ($dbExists) {
    $db = get_db();
    $dbCount = (int)$db->query("SELECT COUNT(*) FROM pages")->fetchColumn();
    $editedCount = (int)$db->query("SELECT COUNT(*) FROM pages WHERE is_edited = 1")->fetchColumn();
}
?>
<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Auguste Escoffier – Buch in Datenbank einlesen</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #8b2635;
            --primary-hover: #701e2a;
            --secondary: #d4af37;
            --bg: #f8f6f0;
            --card-bg: #ffffff;
            --text: #2d3142;
            --text-muted: #6c757d;
            --border: #e2dcd2;
            --success: #28a745;
            --info: #17a2b8;
            --warning: #ffc107;
            --radius: 10px;
            --shadow: 0 4px 15px rgba(0,0,0,0.06);
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
            background: var(--bg);
            color: var(--text);
            line-height: 1.6;
            padding: 30px 20px;
        }
        .container {
            max-width: 900px;
            margin: 0 auto;
        }
        .header {
            text-align: center;
            margin-bottom: 30px;
        }
        .header h1 {
            font-family: "Georgia", serif;
            color: var(--primary);
            font-size: 2.2rem;
            margin-bottom: 8px;
        }
        .header p {
            color: var(--text-muted);
            font-size: 1.05rem;
        }
        .nav-bar {
            display: flex;
            justify-content: center;
            gap: 12px;
            margin-bottom: 25px;
            flex-wrap: wrap;
        }
        .nav-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 9px 18px;
            background: white;
            color: var(--text);
            border: 1px solid var(--border);
            border-radius: 30px;
            text-decoration: none;
            font-weight: 500;
            font-size: 0.95rem;
            transition: all 0.2s;
            box-shadow: 0 2px 5px rgba(0,0,0,0.04);
        }
        .nav-btn:hover {
            border-color: var(--primary);
            color: var(--primary);
            transform: translateY(-1px);
        }
        .nav-btn.active {
            background: var(--primary);
            color: white;
            border-color: var(--primary);
        }
        .card {
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 26px;
            box-shadow: var(--shadow);
            margin-bottom: 24px;
        }
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 16px;
            margin-bottom: 20px;
        }
        .stat-box {
            background: #faf8f5;
            border: 1px solid var(--border);
            border-radius: 8px;
            padding: 16px;
            text-align: center;
        }
        .stat-value {
            font-size: 1.8rem;
            font-weight: 700;
            color: var(--primary);
            margin-bottom: 4px;
        }
        .stat-label {
            font-size: 0.85rem;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .source-info {
            background: #f1f3f5;
            border-radius: 8px;
            padding: 12px 16px;
            font-size: 0.9rem;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .source-info code {
            background: #e9ecef;
            padding: 2px 6px;
            border-radius: 4px;
            font-family: Consolas, monospace;
        }
        .btn-group {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
            margin-top: 15px;
        }
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 12px 22px;
            border-radius: 8px;
            border: none;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s;
        }
        .btn-primary {
            background: var(--primary);
            color: white;
        }
        .btn-primary:hover {
            background: var(--primary-hover);
        }
        .btn-secondary {
            background: #6c757d;
            color: white;
        }
        .btn-secondary:hover {
            background: #5a6268;
        }
        .btn-success {
            background: var(--success);
            color: white;
        }
        .btn-success:hover {
            background: #218838;
        }
        .options {
            margin: 15px 0;
            display: flex;
            flex-direction: column;
            gap: 8px;
        }
        .checkbox-label {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 0.95rem;
            cursor: pointer;
        }
        .progress-container {
            display: none;
            margin-top: 25px;
        }
        .progress-bar-bg {
            height: 16px;
            background: #e9ecef;
            border-radius: 8px;
            overflow: hidden;
            margin-bottom: 8px;
        }
        .progress-bar-fill {
            height: 100%;
            width: 0%;
            background: linear-gradient(90deg, var(--primary), var(--secondary));
            transition: width 0.15s ease-in-out;
        }
        .progress-text {
            display: flex;
            justify-content: space-between;
            font-size: 0.9rem;
            color: var(--text-muted);
            margin-bottom: 12px;
        }
        .log-box {
            background: #1e1e24;
            color: #d4d4d4;
            font-family: Consolas, "Courier New", monospace;
            font-size: 0.85rem;
            height: 220px;
            overflow-y: auto;
            padding: 12px 16px;
            border-radius: 8px;
            margin-top: 15px;
            line-height: 1.5;
        }
        .log-entry { margin-bottom: 3px; }
        .log-entry.success { color: #51cf66; }
        .log-entry.info { color: #4dabf7; }
        .log-entry.warn { color: #ffd43b; }
        .log-entry.error { color: #ff6b6b; }
        .alert-box {
            padding: 14px 18px;
            border-radius: 8px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 0.95rem;
        }
        .alert-success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .alert-info { background: #d1ecf1; color: #0c5460; border: 1px solid #bee5eb; }
    </style>
</head>
<body>

<div class="container">
    <div class="header">
        <h1>Auguste Escoffier – Kochkunstführer</h1>
        <p>Datenbank-Import & Verwaltung der digitalisierten Buchseiten</p>
    </div>

    <div class="nav-bar">
        <a href="index.php" class="nav-btn"><i class="fa-solid fa-house"></i> Übersicht</a>
        <a href="import.php" class="nav-btn active"><i class="fa-solid fa-file-import"></i> Datenbank-Import</a>
        <a href="buch.php" class="nav-btn"><i class="fa-solid fa-book-open"></i> Buch lesen</a>
        <a href="editor.php" class="nav-btn"><i class="fa-solid fa-pen-to-square"></i> OCR-Editor</a>
    </div>

    <div class="card">
        <h2 style="font-size: 1.3rem; margin-bottom: 16px; color: var(--primary);">
            <i class="fa-solid fa-database"></i> Status & Übersicht
        </h2>

        <div class="source-info">
            <i class="fa-solid fa-folder-open" style="color: var(--primary);"></i>
            <div>
                <strong>OCR-Quellverzeichnis:</strong> <code><?= htmlspecialchars($ocrDir) ?></code>
            </div>
        </div>

        <div class="stats-grid">
            <div class="stat-box">
                <div class="stat-value" id="stat-ocr-count"><?= $ocrCount ?></div>
                <div class="stat-label">HTML-Seiten gefunden</div>
            </div>
            <div class="stat-box">
                <div class="stat-value" id="stat-db-count"><?= $dbCount ?></div>
                <div class="stat-label">In Datenbank gespeichert</div>
            </div>
            <div class="stat-box">
                <div class="stat-value" id="stat-edited-count"><?= $editedCount ?></div>
                <div class="stat-label">Manuell überarbeitet</div>
            </div>
        </div>

        <?php if ($dbCount > 0): ?>
            <div class="alert-box alert-success" id="status-alert">
                <i class="fa-solid fa-circle-check fa-lg"></i>
                <div>
                    <strong>Datenbank ist bereit!</strong> Es befinden sich bereits <?= $dbCount ?> Seiten in der SQLite-Datenbank (<code>escoffier.db</code>).
                </div>
            </div>
        <?php else: ?>
            <div class="alert-box alert-info" id="status-alert">
                <i class="fa-solid fa-circle-info fa-lg"></i>
                <div>
                    <strong>Die Datenbank ist noch leer.</strong> Klicke auf <em>"Import starten"</em>, um die <?= $ocrCount ?> HTML-Dateien aus <code>buch_escoffier_ocr</code> einzulesen.
                </div>
            </div>
        <?php endif; ?>

        <div class="options">
            <label class="checkbox-label">
                <input type="checkbox" id="opt-preserve-edits" checked>
                <span>Bereits manuell im Editor bearbeitete Seiten <strong>nicht</strong> überschreiben</span>
            </label>
        </div>

        <div class="btn-group">
            <button class="btn btn-primary" id="btn-start-import" onclick="startBatchImport()">
                <i class="fa-solid fa-play"></i> Import starten (mit Live-Fortschritt)
            </button>
            <button class="btn btn-secondary" id="btn-fast-import" onclick="startFastImport()">
                <i class="fa-solid fa-bolt"></i> Schnell-Import (Server-Direkt)
            </button>
            <a href="buch.php" class="btn btn-success" style="text-decoration:none;">
                <i class="fa-solid fa-book-open"></i> Zum Buch
            </a>
            <a href="editor.php" class="btn btn-secondary" style="text-decoration:none;">
                <i class="fa-solid fa-pen-to-square"></i> Zum Editor
            </a>
        </div>

        <div class="progress-container" id="progress-container">
            <div class="progress-bar-bg">
                <div class="progress-bar-fill" id="progress-bar"></div>
            </div>
            <div class="progress-text">
                <span id="progress-status">Bereite Import vor...</span>
                <span id="progress-percent">0%</span>
            </div>
            <div class="log-box" id="log-box"></div>
        </div>
    </div>
</div>

<script>
    let isImporting = false;

    function log(message, type = 'info') {
        const box = document.getElementById('log-box');
        const entry = document.createElement('div');
        entry.className = 'log-entry ' + type;
        const time = new Date().toLocaleTimeString();
        entry.innerHTML = `[${time}] ${message}`;
        box.appendChild(entry);
        box.scrollTop = box.scrollHeight;
    }

    async function startBatchImport() {
        if (isImporting) return;
        isImporting = true;

        const btnStart = document.getElementById('btn-start-import');
        const btnFast = document.getElementById('btn-fast-import');
        const progContainer = document.getElementById('progress-container');
        const progBar = document.getElementById('progress-bar');
        const progStatus = document.getElementById('progress-status');
        const progPercent = document.getElementById('progress-percent');
        const preserveEdits = document.getElementById('opt-preserve-edits').checked;

        btnStart.disabled = true;
        btnFast.disabled = true;
        progContainer.style.display = 'block';
        progBar.style.width = '0%';
        progStatus.textContent = 'Ermittle Dateiliste...';
        progPercent.textContent = '0%';
        document.getElementById('log-box').innerHTML = '';

        log('Lade Liste aller HTML-Dateien aus dem OCR-Ordner...', 'info');

        try {
            const listRes = await fetch('api.php?action=import_list');
            const listData = await listRes.json();

            if (!listData.success) {
                throw new Error(listData.error || 'Fehler beim Laden der Dateiliste');
            }

            const files = listData.files;
            const total = files.length;
            log(`${total} HTML-Seiten gefunden. Starte Import in Batches von 30 Seiten...`, 'success');

            const batchSize = 30;
            let importedCount = 0;

            for (let i = 0; i < total; i += batchSize) {
                const batch = files.slice(i, i + batchSize).map(f => f.filename);
                const currentFrom = i + 1;
                const currentTo = Math.min(i + batchSize, total);

                progStatus.textContent = `Verarbeite Seiten ${currentFrom} bis ${currentTo} von ${total}...`;

                const res = await fetch('api.php?action=import_batch', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        files: batch,
                        overwrite: !preserveEdits
                    })
                });

                const data = await res.json();
                if (!data.success) {
                    throw new Error(data.error || 'Fehler beim Batch-Import');
                }

                importedCount += data.imported;
                const pct = Math.round((currentTo / total) * 100);
                progBar.style.width = pct + '%';
                progPercent.textContent = pct + '%';

                log(`Batch ${currentFrom}–${currentTo} importiert (${data.imported} Seiten)`, 'info');
            }

            progStatus.textContent = 'Import erfolgreich abgeschlossen!';
            progBar.style.width = '100%';
            progPercent.textContent = '100%';
            log(`✅ Fertig! Insgesamt wurden ${importedCount} Seiten in die SQLite-Datenbank übertragen.`, 'success');

            // Status neu laden
            refreshStatus();

        } catch (err) {
            log(`❌ FEHLER: ${err.message}`, 'error');
            progStatus.textContent = 'Fehler beim Import';
        } finally {
            isImporting = false;
            btnStart.disabled = false;
            btnFast.disabled = false;
        }
    }

    async function startFastImport() {
        if (isImporting) return;
        if (!confirm('Schnell-Import starten? Dieser liest alle Seiten direkt in einem Rutsch auf dem Server ein.')) return;

        isImporting = true;
        const btnStart = document.getElementById('btn-start-import');
        const btnFast = document.getElementById('btn-fast-import');
        const progContainer = document.getElementById('progress-container');
        const progBar = document.getElementById('progress-bar');
        const progStatus = document.getElementById('progress-status');
        const preserveEdits = document.getElementById('opt-preserve-edits').checked;

        btnStart.disabled = true;
        btnFast.disabled = true;
        progContainer.style.display = 'block';
        progBar.style.width = '50%';
        progStatus.textContent = 'Server führt Direktimport aus... Bitte kurz warten.';
        document.getElementById('log-box').innerHTML = '';

        log('Sende Server-Direktimport-Anfrage...', 'info');

        try {
            const formData = new FormData();
            formData.append('action', 'import_all');
            formData.append('overwrite', preserveEdits ? '0' : '1');

            const res = await fetch('api.php', {
                method: 'POST',
                body: formData
            });

            const data = await res.json();
            if (!data.success) {
                throw new Error(data.error || 'Fehler beim Schnell-Import');
            }

            progBar.style.width = '100%';
            document.getElementById('progress-percent').textContent = '100%';
            progStatus.textContent = data.message;
            log(`✅ ${data.message}`, 'success');

            refreshStatus();
        } catch (err) {
            log(`❌ FEHLER: ${err.message}`, 'error');
            progStatus.textContent = 'Fehler beim Direktimport';
        } finally {
            isImporting = false;
            btnStart.disabled = false;
            btnFast.disabled = false;
        }
    }

    async function refreshStatus() {
        try {
            const res = await fetch('api.php?action=status');
            const data = await res.json();
            if (data.success) {
                document.getElementById('stat-db-count').textContent = data.total_pages;
                document.getElementById('stat-edited-count').textContent = data.edited_pages;
                document.getElementById('stat-ocr-count').textContent = data.ocr_files_count;
            }
        } catch(e) {}
    }
</script>

</body>
</html>
