<?php
/**
 * editor.php - Auguste Escoffier: OCR-Editor & Datenbank-Korrektur
 * Ermöglicht das Bearbeiten, Korrigieren und Bereinigen von fehlerhaften OCR-Seiten in der Datenbank.
 */
require_once __DIR__ . '/db.php';

$requestedPage = $_GET['page'] ?? null;
$requestedSlug = $_GET['slug'] ?? '001';
if ($requestedPage !== null && is_numeric($requestedPage)) {
    $requestedSlug = str_pad($requestedPage, 3, '0', STR_PAD_LEFT);
}
?>
<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Auguste Escoffier – OCR-Editor & Datenbank-Korrektur</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=EB+Garamond:ital,wght@0,400;0,600;1,400&family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #8b2635;
            --primary-hover: #701e2a;
            --primary-light: #fbebee;
            --accent: #d4af37;
            --bg: #f4efe6;
            --card-bg: #ffffff;
            --text: #272320;
            --text-muted: #706862;
            --border: #dcd3c5;
            --success: #28a745;
            --warning: #e67e22;
            --info: #007bff;
            --radius: 8px;
        }

        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            background: var(--bg);
            color: var(--text);
            height: 100vh;
            display: flex;
            flex-direction: column;
            overflow: hidden;
        }

        /* HEADER TOOLBAR */
        .editor-header {
            background: #231f1e;
            color: #fff;
            padding: 10px 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            border-bottom: 2px solid var(--accent);
            gap: 15px;
            flex-shrink: 0;
        }
        .header-left {
            display: flex;
            align-items: center;
            gap: 16px;
        }
        .logo-area {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 1.1rem;
            font-weight: 700;
            color: var(--accent);
            text-decoration: none;
        }
        .logo-area span { color: #fff; font-weight: 400; font-size: 0.85rem; opacity: 0.8; }

        .page-selector-bar {
            display: flex;
            align-items: center;
            gap: 8px;
            background: rgba(255,255,255,0.08);
            padding: 4px 10px;
            border-radius: 6px;
        }
        .page-nav-btn {
            background: transparent;
            border: 1px solid rgba(255,255,255,0.2);
            color: #fff;
            width: 32px;
            height: 30px;
            border-radius: 4px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.15s;
        }
        .page-nav-btn:hover:not(:disabled) {
            background: var(--accent);
            color: #000;
            border-color: var(--accent);
        }
        .page-nav-btn:disabled {
            opacity: 0.3;
            cursor: not-allowed;
        }
        .page-dropdown {
            background: #332d2b;
            color: #fff;
            border: 1px solid rgba(255,255,255,0.2);
            border-radius: 4px;
            padding: 4px 8px;
            font-size: 0.9rem;
            outline: none;
            max-width: 220px;
        }

        .header-actions {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .btn-header {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 7px 15px;
            border-radius: 6px;
            border: none;
            font-size: 0.88rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.15s;
            text-decoration: none;
        }
        .btn-save {
            background: var(--success);
            color: #fff;
        }
        .btn-save:hover { background: #218838; }
        .btn-view {
            background: #3c3533;
            color: #fff;
            border: 1px solid rgba(255,255,255,0.2);
        }
        .btn-view:hover { background: #504845; }
        .btn-reset {
            background: transparent;
            color: #ff9999;
            border: 1px solid rgba(255,100,100,0.3);
        }
        .btn-reset:hover { background: rgba(255,100,100,0.15); }

        /* STATUS SUB-BAR */
        .status-bar {
            background: #fff;
            border-bottom: 1px solid var(--border);
            padding: 8px 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-size: 0.85rem;
            flex-shrink: 0;
        }
        .title-input-wrap {
            display: flex;
            align-items: center;
            gap: 10px;
            flex: 1;
            max-width: 600px;
        }
        .title-input-wrap label {
            font-weight: 600;
            color: var(--text-muted);
            white-space: nowrap;
        }
        .title-input {
            width: 100%;
            padding: 5px 10px;
            border: 1px solid var(--border);
            border-radius: 4px;
            font-size: 0.9rem;
            outline: none;
        }
        .title-input:focus { border-color: var(--primary); }

        .page-badge {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 3px 10px;
            border-radius: 12px;
            font-size: 0.78rem;
            font-weight: 600;
        }
        .badge-original { background: #e9ecef; color: #495057; }
        .badge-edited { background: #d4edda; color: #155724; }

        /* SUB-TOOLBAR FOR OCR TOOLS & MODES */
        .tools-bar {
            background: #faf7f2;
            border-bottom: 1px solid var(--border);
            padding: 6px 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 15px;
            flex-wrap: wrap;
            flex-shrink: 0;
        }
        .mode-tabs {
            display: flex;
            gap: 4px;
            background: #ede6dc;
            padding: 3px;
            border-radius: 6px;
        }
        .mode-tab {
            padding: 5px 12px;
            border: none;
            background: transparent;
            color: var(--text-muted);
            font-size: 0.85rem;
            font-weight: 600;
            border-radius: 4px;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: all 0.15s;
        }
        .mode-tab.active {
            background: #fff;
            color: var(--primary);
            box-shadow: 0 1px 4px rgba(0,0,0,0.08);
        }

        .ocr-assist-group {
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .ocr-tool-btn {
            background: #fff;
            border: 1px solid var(--border);
            color: var(--text);
            padding: 4px 10px;
            border-radius: 4px;
            font-size: 0.8rem;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            transition: all 0.15s;
        }
        .ocr-tool-btn:hover {
            border-color: var(--primary);
            color: var(--primary);
            background: var(--primary-light);
        }

        /* FORMATTING TOOLBAR FOR WYSIWYG */
        .format-bar {
            background: #fff;
            border-bottom: 1px solid var(--border);
            padding: 6px 20px;
            display: flex;
            align-items: center;
            gap: 4px;
            flex-wrap: wrap;
            flex-shrink: 0;
        }
        .fmt-btn {
            background: transparent;
            border: 1px solid transparent;
            color: #444;
            width: 32px;
            height: 30px;
            border-radius: 4px;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 0.88rem;
            transition: all 0.15s;
        }
        .fmt-btn:hover {
            background: #f0ebe4;
            color: var(--primary);
        }
        .fmt-sep {
            width: 1px;
            height: 20px;
            background: var(--border);
            margin: 0 4px;
        }

        /* MAIN EDITING WORKSPACE */
        .workspace {
            flex: 1;
            display: flex;
            overflow: hidden;
            position: relative;
        }

        /* EDITOR PANE */
        .editor-pane {
            flex: 1;
            display: flex;
            flex-direction: column;
            overflow: hidden;
            background: #fff;
            border-right: 1px solid var(--border);
        }

        /* VISUAL WYSIWYG EDITOR */
        .wysiwyg-content {
            flex: 1;
            overflow-y: auto;
            padding: 35px 50px;
            outline: none;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            font-size: 17px;
            line-height: 1.68;
            color: #272320;
        }
        .wysiwyg-content:focus {
            background: #fffdf9;
        }
        .wysiwyg-content h1 {
            font-size: 1.6rem;
            color: var(--primary);
            margin: 18px 0 10px;
        }
        .wysiwyg-content h2 {
            font-size: 1.3rem;
            color: var(--primary);
            margin: 14px 0 8px;
            border-bottom: 1px solid #eee;
            padding-bottom: 4px;
        }
        .wysiwyg-content p {
            margin-bottom: 12px;
        }
        .wysiwyg-content img {
            max-width: 100%;
            height: auto;
            display: block;
            margin: 15px auto;
            border-radius: 4px;
            border: 1px solid #ccc;
        }

        /* RAW HTML CODE EDITOR */
        .html-textarea {
            flex: 1;
            width: 100%;
            padding: 20px;
            font-family: 'JetBrains Mono', Consolas, monospace;
            font-size: 13.5px;
            line-height: 1.6;
            border: none;
            outline: none;
            background: #1e1e24;
            color: #dcdcdc;
            resize: none;
            overflow-y: auto;
            display: none;
        }

        /* PREVIEW PANE (SPLIT SCREEN) */
        .preview-pane {
            flex: 1;
            overflow-y: auto;
            background: var(--bg);
            padding: 30px 40px;
            display: block;
        }
        .preview-card {
            background: #fff;
            border: 1px solid var(--border);
            border-radius: 4px;
            padding: 40px 50px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            font-size: 16px;
            line-height: 1.68;
            min-height: 100%;
            height: auto;
            box-sizing: border-box;
            margin-bottom: 40px;
        }
        .preview-card img {
            max-width: 100%;
            display: block;
            margin: 15px auto;
            border-radius: 4px;
        }

        /* TOAST NOTIFICATION */
        .toast {
            position: fixed;
            bottom: 24px;
            right: 24px;
            background: #231f1e;
            color: #fff;
            padding: 12px 20px;
            border-radius: 8px;
            box-shadow: 0 6px 20px rgba(0,0,0,0.2);
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 0.9rem;
            z-index: 1000;
            transform: translateY(100px);
            opacity: 0;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }
        .toast.show {
            transform: translateY(0);
            opacity: 1;
        }
        .toast.success { border-left: 4px solid var(--success); }
        .toast.error { border-left: 4px solid #dc3545; }
        .toast.info { border-left: 4px solid var(--accent); }

        @media (max-width: 768px) {
            .editor-header {
                flex-direction: column;
                align-items: stretch;
                padding: 10px 12px;
                gap: 10px;
            }
            .header-left {
                justify-content: space-between;
                width: 100%;
            }
            .page-dropdown {
                max-width: 150px;
                font-size: 0.82rem;
            }
            .header-actions {
                justify-content: space-between;
                width: 100%;
                gap: 6px;
            }
            .btn-header {
                padding: 7px 10px;
                font-size: 0.8rem;
                flex: 1;
                justify-content: center;
            }
            .status-bar {
                flex-direction: column;
                align-items: stretch;
                padding: 8px 12px;
                gap: 8px;
            }
            .tools-bar {
                padding: 6px 12px;
                gap: 8px;
                overflow-x: auto;
            }
            .format-bar {
                padding: 5px 12px;
                overflow-x: auto;
                flex-wrap: nowrap;
            }
            .workspace {
                flex-direction: column;
            }
            .wysiwyg-content {
                padding: 18px 14px;
                font-size: 16px;
            }
            .html-textarea {
                padding: 14px 10px;
                font-size: 12.5px;
            }
            .preview-pane {
                padding: 16px 10px;
            }
            .preview-card {
                padding: 20px 14px;
                font-size: 16px;
            }
        }
    </style>
</head>
<body>

    <!-- TOP BAR -->
    <header class="editor-header">
        <div class="header-left">
            <a href="index.php" class="logo-area" title="Zur Startseite">
                <i class="fa-solid fa-pen-nib"></i> Escoffier <span>| OCR-Editor</span>
            </a>

            <div class="page-selector-bar">
                <button class="page-nav-btn" id="btn-prev" onclick="navPage(-1)" title="Vorherige Seite (Strg + Pfeil Links)">
                    <i class="fa-solid fa-chevron-left"></i>
                </button>
                <select id="select-page" class="page-dropdown" onchange="onPageSelect(this.value)">
                    <option value="">Lade Seitenliste...</option>
                </select>
                <button class="page-nav-btn" id="btn-next" onclick="navPage(1)" title="Nächste Seite (Strg + Pfeil Rechts)">
                    <i class="fa-solid fa-chevron-right"></i>
                </button>
            </div>
        </div>

        <div class="header-actions">
            <button class="btn-header btn-reset" onclick="resetToOriginal()" title="Auf ursprünglichen OCR-Stand zurücksetzen">
                <i class="fa-solid fa-rotate-left"></i> Auf Original zurücksetzen
            </button>
            <a href="#" id="btn-view-reader" target="_blank" class="btn-header btn-view" title="Diese Seite im Buch-Viewer öffnen">
                <i class="fa-solid fa-book-open"></i> Im Buch ansehen
            </a>
            <button class="btn-header btn-save" onclick="savePage()" title="Speichern (Strg + S)">
                <i class="fa-solid fa-floppy-disk"></i> Speichern
            </button>
        </div>
    </header>

    <!-- STATUS BAR -->
    <div class="status-bar">
        <div class="title-input-wrap">
            <label for="page-title-input">Seitentitel:</label>
            <input type="text" id="page-title-input" class="title-input" placeholder="Titel des Rezepts oder Kapitels..." oninput="onTitleChanged()">
        </div>
        <div style="display:flex; align-items:center; gap: 12px;">
            <span id="badge-status" class="page-badge badge-original">
                <i class="fa-solid fa-file"></i> Original-OCR
            </span>
            <span id="last-updated-text" style="color:var(--text-muted); font-size:0.8rem;"></span>
        </div>
    </div>

    <!-- OCR ASSIST & MODES -->
    <div class="tools-bar">
        <div class="mode-tabs">
            <button class="mode-tab" id="tab-visual" onclick="switchMode('visual')">
                <i class="fa-solid fa-font"></i> Visueller Editor
            </button>
            <button class="mode-tab" id="tab-html" onclick="switchMode('html')">
                <i class="fa-solid fa-code"></i> HTML-Quellcode
            </button>
            <button class="mode-tab active" id="tab-split" onclick="switchMode('split')">
                <i class="fa-solid fa-table-columns"></i> Split-Screen (Live-Vorschau)
            </button>
        </div>

        <div class="ocr-assist-group">
            <span style="font-size:0.8rem; font-weight:600; color:var(--text-muted); margin-right:4px;">
                <i class="fa-solid fa-wand-magic-sparkles"></i> OCR-Korrektur:
            </span>
            <button class="ocr-tool-btn" onclick="toolFixHyphens()" title="Entfernt Trennstriche am Zeilenende (z.B. ge- bundenen -> gebundenen)">
                <i class="fa-solid fa-link-slash"></i> Silbentrennung reparieren
            </button>
            <button class="ocr-tool-btn" onclick="toolFixSpaces()" title="Entfernt überflüssige Mehrfach-Leerzeichen">
                <i class="fa-solid fa-arrows-left-right-to-line"></i> Leerzeichen glätten
            </button>
            <button class="ocr-tool-btn" onclick="toolFixLinebreaks()" title="Verwandelt harte <br>-Zeilenumbrüche in Fließtext">
                <i class="fa-solid fa-paragraph"></i> Umbrüche glätten
            </button>
        </div>
    </div>

    <!-- FORMAT TOOLBAR FOR WYSIWYG -->
    <div class="format-bar" id="format-bar">
        <button class="fmt-btn" onclick="formatDoc('bold')" title="Fett (Strg + B)"><b>B</b></button>
        <button class="fmt-btn" onclick="formatDoc('italic')" title="Kursiv (Strg + I)"><i>I</i></button>
        <button class="fmt-btn" onclick="formatDoc('underline')" title="Unterstrichen"><u>U</u></button>
        <div class="fmt-sep"></div>
        <button class="fmt-btn" onclick="formatBlock('h1')" title="Überschrift 1">H1</button>
        <button class="fmt-btn" onclick="formatBlock('h2')" title="Überschrift 2">H2</button>
        <button class="fmt-btn" onclick="formatBlock('p')" title="Normaler Absatz">P</button>
        <div class="fmt-sep"></div>
        <button class="fmt-btn" onclick="formatDoc('insertUnorderedList')" title="Aufzählung"><i class="fa-solid fa-list-ul"></i></button>
        <button class="fmt-btn" onclick="formatDoc('insertOrderedList')" title="Nummerierte Liste"><i class="fa-solid fa-list-ol"></i></button>
        <div class="fmt-sep"></div>
        <button class="fmt-btn" onclick="formatDoc('removeFormat')" title="Formatierung entfernen"><i class="fa-solid fa-eraser"></i></button>
    </div>

    <!-- WORKSPACE -->
    <div class="workspace">
        <!-- EDITOR CONTAINER -->
        <div class="editor-pane" id="editor-pane">
            <div id="wysiwyg-editor" class="wysiwyg-content" contenteditable="true" spellcheck="false" oninput="onVisualInput()"></div>
            <textarea id="html-editor" class="html-textarea" spellcheck="false" oninput="onHtmlInput()"></textarea>
        </div>

        <!-- PREVIEW PANE (FOR SPLIT MODE) -->
        <div class="preview-pane" id="preview-pane" style="display:block;">
            <div style="font-size:0.8rem; font-weight:700; text-transform:uppercase; color:var(--text-muted); margin-bottom:12px; letter-spacing:1px;">
                <i class="fa-solid fa-eye"></i> Live-Vorschau der Seite
            </div>
            <div class="preview-card" id="preview-card"></div>
        </div>
    </div>

    <!-- TOAST -->
    <div class="toast" id="toast">
        <i class="fa-solid fa-circle-check" id="toast-icon"></i>
        <span id="toast-msg">Erfolgreich gespeichert</span>
    </div>

<script>
    let currentSlug = '<?= htmlspecialchars($requestedSlug) ?>';
    let currentPage = null;
    let allPages = [];
    let currentMode = 'split'; // 'visual', 'html', 'split'
    let isDirty = false;

    document.addEventListener('DOMContentLoaded', async () => {
        switchMode('split');
        await loadPageList();
        await loadPage(currentSlug);

        // Keyboard Shortcuts
        document.addEventListener('keydown', (e) => {
            if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 's') {
                e.preventDefault();
                savePage();
            }
            if ((e.ctrlKey || e.metaKey) && e.key === 'ArrowLeft') {
                e.preventDefault();
                navPage(-1);
            }
            if ((e.ctrlKey || e.metaKey) && e.key === 'ArrowRight') {
                e.preventDefault();
                navPage(1);
            }
        });

        // Warnung vor ungesichertem Verlassen
        window.addEventListener('beforeunload', (e) => {
            if (isDirty) {
                e.preventDefault();
                e.returnValue = '';
            }
        });
    });

    // Lade Dropdown mit allen Seiten
    async function loadPageList() {
        try {
            const res = await fetch('api.php?action=toc');
            const data = await res.json();
            if (data.success) {
                allPages = data.pages;
                const select = document.getElementById('select-page');
                select.innerHTML = '';

                allPages.forEach(p => {
                    const opt = document.createElement('option');
                    opt.value = p.slug;
                    const num = p.page_num !== null ? `Seite ${p.page_num}` : 'Register';
                    const editMark = p.is_edited == 1 ? ' ✓' : '';
                    opt.textContent = `${num}: ${p.title}${editMark}`;
                    select.appendChild(opt);
                });
            }
        } catch (e) {
            console.error('Fehler beim Laden der Seitenliste:', e);
        }
    }

    // Lade Seitendaten
    async function loadPage(slug) {
        if (isDirty) {
            if (!confirm('Du hast ungespeicherte Änderungen auf dieser Seite. Trotzdem wechseln?')) {
                document.getElementById('select-page').value = currentSlug;
                return;
            }
        }

        try {
            const res = await fetch(`api.php?action=get_page&slug=${encodeURIComponent(slug)}`);
            const data = await res.json();

            if (!data.success) {
                showToast(data.error || 'Fehler beim Laden', 'error');
                return;
            }

            currentPage = data.page;
            currentSlug = currentPage.slug;

            // UI Aktualisieren
            document.getElementById('select-page').value = currentSlug;
            document.getElementById('page-title-input').value = currentPage.title;
            document.getElementById('wysiwyg-editor').innerHTML = currentPage.content_html;
            document.getElementById('html-editor').value = currentPage.content_html;
            document.getElementById('preview-card').innerHTML = currentPage.content_html;

            // Reader-Link aktualisieren
            const readerUrl = currentPage.page_num !== null 
                ? `buch.php?page=${currentPage.page_num}` 
                : `buch.php?slug=${currentPage.slug}`;
            document.getElementById('btn-view-reader').href = readerUrl;

            // Status-Badge
            updateStatusBadge(currentPage.is_edited, currentPage.updated_at);

            // History State
            window.history.replaceState({ slug: currentSlug }, '', `editor.php?slug=${encodeURIComponent(currentSlug)}`);

            isDirty = false;
        } catch (e) {
            console.error(e);
            showToast('Netzwerkfehler beim Laden', 'error');
        }
    }

    function updateStatusBadge(isEdited, updatedAt) {
        const badge = document.getElementById('badge-status');
        const updateText = document.getElementById('last-updated-text');

        if (isEdited == 1) {
            badge.className = 'page-badge badge-edited';
            badge.innerHTML = '<i class="fa-solid fa-check"></i> Manuell korrigiert';
            updateText.textContent = updatedAt ? `Zuletzt gespeichert: ${updatedAt}` : '';
        } else {
            badge.className = 'page-badge badge-original';
            badge.innerHTML = '<i class="fa-solid fa-file"></i> Original-OCR';
            updateText.textContent = '';
        }
    }

    function onPageSelect(slug) {
        if (slug) loadPage(slug);
    }

    function navPage(direction) {
        const idx = allPages.findIndex(p => p.slug === currentSlug);
        if (idx !== -1) {
            const nextIdx = idx + direction;
            if (nextIdx >= 0 && nextIdx < allPages.length) {
                loadPage(allPages[nextIdx].slug);
            }
        }
    }

    function onVisualInput() {
        isDirty = true;
        const html = document.getElementById('wysiwyg-editor').innerHTML;
        document.getElementById('html-editor').value = html;
        document.getElementById('preview-card').innerHTML = html;
    }

    function onHtmlInput() {
        isDirty = true;
        const html = document.getElementById('html-editor').value;
        document.getElementById('wysiwyg-editor').innerHTML = html;
        document.getElementById('preview-card').innerHTML = html;
    }

    function onTitleChanged() {
        isDirty = true;
    }

    // Speichern
    async function savePage() {
        const title = document.getElementById('page-title-input').value.trim();
        let contentHtml = '';

        if (currentMode === 'html') {
            contentHtml = document.getElementById('html-editor').value;
        } else {
            contentHtml = document.getElementById('wysiwyg-editor').innerHTML;
        }

        try {
            const res = await fetch('api.php?action=save_page', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    slug: currentSlug,
                    title: title,
                    content_html: contentHtml
                })
            });

            const data = await res.json();
            if (data.success) {
                isDirty = false;
                showToast('Erfolgreich in Datenbank gespeichert!', 'success');
                updateStatusBadge(1, new Date().toLocaleString());

                // Update select title
                const opt = document.querySelector(`#select-page option[value="${currentSlug}"]`);
                if (opt) {
                    const num = currentPage.page_num !== null ? `Seite ${currentPage.page_num}` : 'Register';
                    opt.textContent = `${num}: ${title} ✓`;
                }
            } else {
                showToast(data.error || 'Fehler beim Speichern', 'error');
            }
        } catch (e) {
            console.error(e);
            showToast('Netzwerkfehler beim Speichern', 'error');
        }
    }

    // Auf Original zurücksetzen
    async function resetToOriginal() {
        if (!confirm('Möchtest du diese Seite wirklich auf den ursprünglichen OCR-Stand zurücksetzen? Alle manuellen Änderungen gehen verloren.')) {
            return;
        }

        try {
            const res = await fetch('api.php?action=reset_page', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ slug: currentSlug })
            });

            const data = await res.json();
            if (data.success) {
                document.getElementById('wysiwyg-editor').innerHTML = data.content_html;
                document.getElementById('html-editor').value = data.content_html;
                document.getElementById('preview-card').innerHTML = data.content_html;
                document.getElementById('page-title-input').value = data.title;
                updateStatusBadge(0, '');
                isDirty = false;
                showToast('Seite auf Original-OCR zurückgesetzt.', 'info');
            } else {
                showToast(data.error || 'Fehler beim Zurücksetzen', 'error');
            }
        } catch (e) {
            console.error(e);
            showToast('Netzwerkfehler', 'error');
        }
    }

    // Modus umschalten
    function switchMode(mode) {
        currentMode = mode;
        document.getElementById('tab-visual').classList.toggle('active', mode === 'visual');
        document.getElementById('tab-html').classList.toggle('active', mode === 'html');
        document.getElementById('tab-split').classList.toggle('active', mode === 'split');

        const wysiwyg = document.getElementById('wysiwyg-editor');
        const html = document.getElementById('html-editor');
        const formatBar = document.getElementById('format-bar');
        const preview = document.getElementById('preview-pane');

        if (mode === 'visual') {
            wysiwyg.style.display = 'block';
            html.style.display = 'none';
            formatBar.style.display = 'flex';
            preview.style.display = 'none';
        } else if (mode === 'html') {
            wysiwyg.style.display = 'none';
            html.style.display = 'block';
            formatBar.style.display = 'none';
            preview.style.display = 'none';
        } else if (mode === 'split') {
            wysiwyg.style.display = 'block';
            html.style.display = 'none';
            formatBar.style.display = 'flex';
            preview.style.display = 'block';
        }
    }

    // WYSIWYG Formatierungsbefehle
    function formatDoc(cmd, val = null) {
        document.execCommand(cmd, false, val);
        onVisualInput();
    }
    function formatBlock(tag) {
        document.execCommand('formatBlock', false, tag);
        onVisualInput();
    }

    // ==========================================
    // INTELLIGENTE OCR-REPARATUR WERKZEUGE
    // ==========================================

    // 1. Silbentrennung reparieren: 'ge-<br/>bundenen' -> 'gebundenen'
    function toolFixHyphens() {
        let content = getCurrentContent();
        let count = 0;

        // Ersetze Bindestriche gefolgt von Zeilenumbruch und Kleinbuchstaben
        const cleaned = content.replace(/([a-zA-ZäöüÄÖÜß])-(\s*<br\s*\/?>\s*|\s*\n\s*)([a-zäöüß])/gi, (m, p1, p2, p3) => {
            count++;
            return p1 + p3;
        });

        applyCleanedContent(cleaned);
        showToast(`${count} getrennte Wörter zusammengefügt.`, 'success');
    }

    // 2. Doppelte Leerzeichen glätten
    function toolFixSpaces() {
        let content = getCurrentContent();
        const cleaned = content.replace(/([^\s>])\s{2,}([^\s<])/g, '$1 $2');
        applyCleanedContent(cleaned);
        showToast('Mehrfache Leerzeichen bereinigt.', 'success');
    }

    // 3. Zeilenumbrüche glätten
    function toolFixLinebreaks() {
        let content = getCurrentContent();
        // Entfernt harte Umbrüche innerhalb von Fließtext-Absätzen, bewahrt Absätze
        const cleaned = content.replace(/([^\.\:\!\?])\s*<br\s*\/?>\s*([a-zäöü])/gi, '$1 $2');
        applyCleanedContent(cleaned);
        showToast('Zeilenumbrüche geglättet.', 'success');
    }

    function getCurrentContent() {
        return currentMode === 'html' 
            ? document.getElementById('html-editor').value 
            : document.getElementById('wysiwyg-editor').innerHTML;
    }

    function applyCleanedContent(html) {
        document.getElementById('wysiwyg-editor').innerHTML = html;
        document.getElementById('html-editor').value = html;
        document.getElementById('preview-card').innerHTML = html;
        isDirty = true;
    }

    function showToast(msg, type = 'success') {
        const toast = document.getElementById('toast');
        const icon = document.getElementById('toast-icon');
        document.getElementById('toast-msg').textContent = msg;

        toast.className = 'toast ' + type;
        if (type === 'success') icon.className = 'fa-solid fa-circle-check';
        else if (type === 'error') icon.className = 'fa-solid fa-circle-exclamation';
        else icon.className = 'fa-solid fa-circle-info';

        toast.classList.add('show');
        setTimeout(() => toast.classList.remove('show'), 3500);
    }
</script>

</body>
</html>
