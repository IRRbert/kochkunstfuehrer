<?php
/**
 * buch.php - Auguste Escoffier: Kochkunstführer (Buch-Präsentation)
 * Perfekt optimiert für Desktop, Tablets und Smartphones (Mobile-First E-Reader).
 */
require_once __DIR__ . '/db.php';

$requestedPage = $_GET['page'] ?? null;
$requestedSlug = $_GET['slug'] ?? null;

// Falls DB noch nicht existiert oder leer ist, zum Importer umleiten
$db = get_db();
$totalCount = (int)$db->query("SELECT COUNT(*) FROM pages")->fetchColumn();
if ($totalCount === 0) {
    header("Location: import.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover, maximum-scale=1.0, user-scalable=no">
    <title>Auguste Escoffier – Kochkunstführer</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@600;700;800&family=EB+Garamond:ital,wght@0,400;0,500;0,600;0,700;1,400;1,600&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg-body: #f4efe6;
            --bg-page: #fdfbf7;
            --text-page: #272320;
            --text-muted: #756a63;
            --border: #e3dacd;
            --primary: #8b2635;
            --primary-light: #f7ebee;
            --accent: #b8860b;
            --sidebar-bg: #221f1e;
            --sidebar-text: #e6dfd8;
            --sidebar-text-muted: #999088;
            --sidebar-hover: #35302e;
            --sidebar-active: #8b2635;
            --font-reader: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            --font-ui: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            --font-title: var(--font-reader);
            --font-size: 14px;
            --line-height: 1.68;
            --shadow: 0 4px 25px rgba(45, 30, 20, 0.08);
            --safe-bottom: env(safe-area-inset-bottom, 0px);
        }

        /* Themes */
        body.theme-white {
            --bg-body: #f0f2f5;
            --bg-page: #ffffff;
            --text-page: #1f2328;
            --text-muted: #656d76;
            --border: #d0d7de;
        }
        body.theme-sepia {
            --bg-body: #e6dac6;
            --bg-page: #f9eed4;
            --text-page: #3d2f1f;
            --text-muted: #85705a;
            --border: #d9caa7;
        }
        body.theme-dark {
            --primary: #df6c7d;
            --primary-hover: #e88694;
            --primary-light: #2c1a1f;
            --bg-body: #141416;
            --bg-page: #1f1f23;
            --text-page: #e6e6e6;
            --text-muted: #a0a0a5;
            --border: #33333d;
            --sidebar-bg: #111114;
        }
        body.font-serif {
            --font-reader: 'EB Garamond', Georgia, serif;
            --font-title: 'EB Garamond', Georgia, serif;
            --line-height: 1.75;
        }

        * { box-sizing: border-box; margin: 0; padding: 0; -webkit-tap-highlight-color: transparent; }
        html, body {
            height: 100%;
            overflow: hidden;
            font-family: var(--font-ui);
            background: var(--bg-body);
            color: var(--text-page);
            transition: background 0.25s, color 0.25s;
        }
        body {
            display: flex;
            position: relative;
        }

        /* SIDEBAR / DRAWER */
        #sidebar {
            width: 330px;
            min-width: 330px;
            background: var(--sidebar-bg);
            color: var(--sidebar-text);
            display: flex;
            flex-direction: column;
            border-right: 1px solid rgba(255,255,255,0.08);
            transition: transform 0.28s cubic-bezier(0.4, 0, 0.2, 1);
            z-index: 200;
        }
        #sidebar.collapsed {
            transform: translateX(-100%);
            margin-right: -330px;
        }
        .sidebar-header {
            padding: 16px 18px;
            border-bottom: 1px solid rgba(255,255,255,0.08);
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .sidebar-header a {
            transition: opacity 0.15s;
        }
        .sidebar-header a:hover {
            opacity: 0.82;
        }
        .sidebar-title {
            font-family: var(--font-title);
            font-size: 1.15rem;
            letter-spacing: 0.5px;
            color: #d4af37;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .sidebar-subtitle {
            font-size: 0.75rem;
            color: var(--sidebar-text-muted);
            margin-top: 2px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        .sidebar-close-btn {
            display: none;
            background: rgba(255,255,255,0.1);
            border: none;
            color: #fff;
            width: 32px;
            height: 32px;
            border-radius: 50%;
            font-size: 0.9rem;
            cursor: pointer;
            align-items: center;
            justify-content: center;
        }

        .search-box {
            padding: 12px 14px;
            position: relative;
            border-bottom: 1px solid rgba(255,255,255,0.08);
        }
        .search-input-wrap {
            position: relative;
            display: flex;
            align-items: center;
        }
        .search-input-wrap i.fa-search {
            position: absolute;
            left: 12px;
            color: var(--sidebar-text-muted);
            font-size: 0.9rem;
        }
        .search-input {
            width: 100%;
            background: #2e2a28;
            border: 1px solid rgba(255,255,255,0.12);
            color: #fff;
            padding: 9px 34px 9px 34px;
            border-radius: 20px;
            font-size: 0.9rem;
            outline: none;
            transition: all 0.2s;
        }
        .search-input:focus {
            border-color: #d4af37;
            background: #383330;
        }
        .search-clear-btn {
            position: absolute;
            right: 10px;
            background: transparent;
            border: none;
            color: var(--sidebar-text-muted);
            cursor: pointer;
            font-size: 0.85rem;
            display: none;
            padding: 4px;
        }

        .sidebar-tabs {
            display: flex;
            border-bottom: 1px solid rgba(255,255,255,0.08);
            background: rgba(0,0,0,0.15);
        }
        .tab-btn {
            flex: 1;
            padding: 12px 6px;
            background: transparent;
            border: none;
            color: var(--sidebar-text-muted);
            font-size: 0.85rem;
            font-weight: 500;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            transition: all 0.2s;
            border-bottom: 2px solid transparent;
        }
        .tab-btn:hover { color: #fff; }
        .tab-btn.active {
            color: #d4af37;
            border-bottom-color: #d4af37;
            background: rgba(255,255,255,0.03);
        }

        .sidebar-content {
            flex: 1;
            overflow-y: auto;
            -webkit-overflow-scrolling: touch;
            padding: 6px 0;
        }
        .sidebar-content::-webkit-scrollbar { width: 5px; }
        .sidebar-content::-webkit-scrollbar-thumb {
            background: rgba(255,255,255,0.15);
            border-radius: 3px;
        }

        .page-item {
            display: flex;
            align-items: center;
            padding: 11px 16px;
            color: var(--sidebar-text);
            text-decoration: none;
            font-size: 0.9rem;
            cursor: pointer;
            border-left: 3px solid transparent;
            transition: background 0.15s;
            min-height: 44px; /* Touch-friendly */
        }
        .page-item:hover, .page-item:active {
            background: var(--sidebar-hover);
            color: #fff;
        }
        .page-item.active {
            background: rgba(139, 38, 53, 0.4);
            border-left-color: #d4af37;
            color: #fff;
            font-weight: 600;
        }
        .page-item .p-num {
            font-weight: 700;
            min-width: 44px;
            font-size: 0.82rem;
            color: #d4af37;
            font-family: monospace;
        }
        .page-item .p-title {
            flex: 1;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .page-item .badge-edited {
            font-size: 0.65rem;
            background: #28a745;
            color: white;
            padding: 1px 5px;
            border-radius: 4px;
            margin-left: 6px;
        }

        /* Search Results in Sidebar */
        .search-results-list { padding: 8px 12px; }
        .search-results-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 2px 2px 8px 2px;
            margin-bottom: 8px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
            gap: 6px;
        }
        .search-results-count {
            font-size: 0.8rem;
            color: #d4af37;
            font-weight: 600;
        }
        .search-sort-group {
            display: inline-flex;
            gap: 2px;
            background: rgba(0, 0, 0, 0.35);
            padding: 2px;
            border-radius: 6px;
            border: 1px solid rgba(255, 255, 255, 0.06);
        }
        .search-sort-btn {
            background: transparent;
            border: none;
            color: var(--sidebar-text-muted, #999088);
            font-size: 0.72rem;
            padding: 3px 7px;
            border-radius: 4px;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 4px;
            font-family: var(--font-ui);
            transition: all 0.15s;
        }
        .search-sort-btn:hover {
            color: #fff;
            background: rgba(255, 255, 255, 0.08);
        }
        .search-sort-btn.active {
            color: #ffd166;
            background: rgba(212, 175, 55, 0.22);
            font-weight: 600;
        }
        .search-res-item {
            background: #2a2624;
            border: 1px solid rgba(255,255,255,0.06);
            border-left: 4px solid transparent;
            border-radius: 6px;
            padding: 10px 12px;
            margin-bottom: 8px;
            cursor: pointer;
            transition: all 0.2s;
        }
        .search-res-item:hover, .search-res-item:active {
            background: #36312e;
            border-color: #d4af37;
        }
        .search-res-item.active {
            background: rgba(139, 38, 53, 0.4);
            border-color: rgba(212, 175, 55, 0.55);
            border-left-color: #d4af37;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.35);
        }
        .search-res-active-badge {
            display: none;
            font-size: 0.72rem;
            color: #ffd166;
            font-weight: 500;
        }
        .search-res-item.active .search-res-active-badge {
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }
        .search-res-item.active .search-res-header span:first-child {
            color: #ffd166;
            font-weight: 700;
        }
        .search-res-item.active .search-res-title {
            color: #ffffff;
            font-weight: 600;
        }
        .search-res-header {
            display: flex;
            justify-content: space-between;
            font-size: 0.82rem;
            color: #d4af37;
            font-weight: 600;
            margin-bottom: 4px;
        }
        .search-res-title {
            font-size: 0.9rem;
            color: #fff;
            font-weight: 500;
            margin-bottom: 4px;
        }
        .search-res-snippet {
            font-size: 0.78rem;
            color: #aaa;
            line-height: 1.4;
        }
        .search-res-snippet mark {
            background: #d4af37;
            color: #000;
            padding: 1px 3px;
            border-radius: 2px;
        }

        /* BACKDROP FOR MOBILE SIDEBAR */
        #sidebar-backdrop {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(0, 0, 0, 0.6);
            backdrop-filter: blur(2px);
            z-index: 190;
            opacity: 0;
            transition: opacity 0.25s ease-in-out;
        }
        #sidebar-backdrop.show {
            display: block;
            opacity: 1;
        }

        /* MAIN CONTENT AREA */
        #main {
            flex: 1;
            display: flex;
            flex-direction: column;
            overflow: hidden;
            position: relative;
            width: 100%;
        }

        /* TOP TOOLBAR (DESKTOP & TABLET) */
        .reader-toolbar {
            height: 56px;
            background: var(--bg-page);
            border-bottom: 1px solid var(--border);
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 16px;
            gap: 10px;
            z-index: 50;
            box-shadow: 0 2px 8px rgba(0,0,0,0.03);
            flex-shrink: 0;
        }
        .toolbar-group {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .tool-btn {
            background: transparent;
            border: 1px solid transparent;
            color: var(--text-page);
            width: 40px;
            height: 40px;
            border-radius: 8px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            font-size: 1rem;
            transition: all 0.15s;
        }
        .tool-btn:hover, .tool-btn:active {
            background: var(--primary-light);
            color: var(--primary);
            border-color: rgba(139, 38, 53, 0.2);
        }

        .page-navigation {
            display: flex;
            align-items: center;
            gap: 6px;
            background: rgba(0,0,0,0.03);
            padding: 3px 8px;
            border-radius: 20px;
            border: 1px solid var(--border);
        }
        .page-input-wrap {
            display: flex;
            align-items: center;
            gap: 4px;
            font-size: 0.88rem;
            font-weight: 500;
        }
        .page-input {
            width: 52px;
            text-align: center;
            padding: 4px 6px;
            border: 1px solid var(--border);
            background: var(--bg-page);
            color: var(--text-page);
            border-radius: 6px;
            font-size: 0.9rem;
            font-weight: 600;
            outline: none;
        }
        .page-input:focus { border-color: var(--primary); }

        .btn-edit-page {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 7px 14px;
            background: var(--primary);
            color: #fff;
            border-radius: 6px;
            text-decoration: none;
            font-size: 0.85rem;
            font-weight: 600;
            transition: all 0.2s;
            white-space: nowrap;
        }
        .btn-edit-page:hover { background: #701e2a; color: #fff; }

        /* MOBILE HEADER TITLE */
        .mobile-header-title {
            display: none;
            flex-direction: column;
            align-items: center;
            text-align: center;
            overflow: hidden;
            padding: 0 8px;
        }
        .mobile-header-main {
            font-family: var(--font-title);
            font-size: 0.95rem;
            font-weight: 700;
            color: var(--primary);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            max-width: 190px;
        }
        .mobile-header-sub {
            font-size: 0.72rem;
            color: var(--text-muted);
            white-space: nowrap;
        }

        /* SCROLL CONTAINER */
        .reader-scroll {
            flex: 1;
            overflow-y: auto;
            -webkit-overflow-scrolling: touch;
            padding: 30px 20px 80px;
            scroll-behavior: smooth;
            display: block;
        }
        .reader-scroll::-webkit-scrollbar { width: 6px; }
        .reader-scroll::-webkit-scrollbar-thumb {
            background: rgba(0,0,0,0.18);
            border-radius: 3px;
        }

        /* BOOK PAGE */
        .book-page {
            width: 100%;
            max-width: 860px;
            margin: 0 auto;
            background: var(--bg-page);
            border: 1px solid var(--border);
            border-radius: 6px;
            box-shadow: var(--shadow);
            padding: 50px 65px;
            min-height: 800px;
            box-sizing: border-box;
            position: relative;
            font-family: var(--font-reader);
            font-size: var(--font-size);
            line-height: var(--line-height);
            color: var(--text-page);
            transition: font-size 0.2s;
            touch-action: pan-y; /* Erlaubt vertikales Scrollen, fängt horizontales Swipen ab */
        }

        .page-content {
            width: 100%;
            box-sizing: border-box;
        }
        .page-content div {
            box-sizing: border-box;
            max-width: 100%;
        }

        .page-header-ribbon {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid var(--border);
            padding-bottom: 12px;
            margin-bottom: 24px;
            font-family: var(--font-ui);
            font-size: 0.82rem;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        .page-footer-ribbon {
            margin-top: 36px;
            border-top: 1px solid var(--border);
            padding-top: 16px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-family: var(--font-ui);
            font-size: 0.82rem;
            color: var(--text-muted);
        }

        /* Typografie & Inhalte */
        .page-content h1 {
            font-family: var(--font-reader);
            font-size: 1.65em;
            color: var(--primary);
            margin: 18px 0 12px;
            text-align: center;
            font-weight: 700;
            line-height: 1.3;
        }
        .page-content h2 {
            font-family: var(--font-reader);
            font-size: 1.28em;
            color: var(--primary);
            margin: 16px 0 10px;
            border-bottom: 1px solid var(--border);
            padding-bottom: 4px;
            font-weight: 600;
            line-height: 1.35;
        }
        .page-content h3 {
            font-family: var(--font-reader);
            font-size: 1.12em;
            color: var(--primary);
            margin: 14px 0 8px;
            font-weight: 600;
        }
        .page-content p {
            margin-bottom: 14px;
            text-align: justify;
            text-justify: inter-word;
            hyphens: auto;
            -webkit-hyphens: auto;
            word-break: break-word;
        }
        .page-content b, .page-content strong { font-weight: 700; color: var(--text-page); }
        .page-content i, .page-content em { font-style: italic; }

        /* Responsive Tabellen */
        .page-content table {
            width: 100%;
            border-collapse: collapse;
            margin: 18px 0;
            font-size: 0.92em;
            display: table;
        }
        .table-responsive-wrapper {
            width: 100%;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
            margin: 15px 0;
        }
        .page-content th, .page-content td {
            border: 1px solid var(--border);
            padding: 8px 10px;
            text-align: left;
        }
        .page-content th { background: rgba(0,0,0,0.03); font-weight: 600; }

        /* Bilder mobil-optimiert */
        .page-content .book-image, .page-content img {
            max-width: 100%;
            height: auto;
            display: block;
            margin: 18px auto;
            border-radius: 6px;
            box-shadow: 0 3px 12px rgba(0,0,0,0.08);
            border: 1px solid var(--border);
        }
        .page-content a {
            color: var(--primary);
            text-decoration: underline;
            text-decoration-thickness: 1px;
            text-underline-offset: 3px;
        }
        .page-content ul, .page-content ol { margin: 10px 0 14px 22px; }
        .page-content li { margin-bottom: 5px; }

        /* SUCHWORT-HERVORHEBUNG (HIGHLIGHT & JUMP) */
        mark.search-highlight {
            background-color: #ffd166;
            color: inherit;
            padding: 0;
            margin: 0;
            border: none;
            border-radius: 0;
            outline: none;
            box-shadow: none;
            font-weight: inherit;
            display: inline;
        }
        mark.search-highlight.pulse {
            animation: markPulse 1.6s ease-in-out 3 alternate;
        }
        @keyframes markPulse {
            0% { background-color: #ffd166; }
            50% { background-color: #ff9f1c; }
            100% { background-color: #ffd166; }
        }
        body.theme-dark mark.search-highlight {
            background-color: rgba(255, 209, 102, 0.4);
            color: inherit;
        }
        body.theme-dark mark.search-highlight.pulse {
            animation: markPulseDark 1.6s ease-in-out 3 alternate;
        }
        @keyframes markPulseDark {
            0% { background-color: rgba(255, 209, 102, 0.4); }
            50% { background-color: rgba(255, 159, 28, 0.7); }
            100% { background-color: rgba(255, 209, 102, 0.4); }
        }

        /* FLOATING WORD SEARCH POPUP / REITER */
        .word-search-tooltip {
            position: fixed;
            z-index: 1000;
            display: none;
            transform: translate(-50%, -100%);
            margin-top: -10px;
            background: var(--sidebar-bg, #221f1e);
            color: #ffffff;
            border-radius: 24px;
            box-shadow: 0 6px 22px rgba(0,0,0,0.35);
            padding: 4px 6px;
            border: 1px solid rgba(255,255,255,0.18);
            white-space: nowrap;
            pointer-events: auto;
            user-select: none;
            -webkit-user-select: none;
            animation: tooltipPop 0.16s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        }
        @keyframes tooltipPop {
            0% { opacity: 0; transform: translate(-50%, -85%) scale(0.9); }
            100% { opacity: 1; transform: translate(-50%, -100%) scale(1); }
        }
        .word-search-tooltip::after {
            content: '';
            position: absolute;
            bottom: -6px;
            left: 50%;
            transform: translateX(-50%);
            border-width: 6px 6px 0;
            border-style: solid;
            border-color: var(--sidebar-bg, #221f1e) transparent transparent;
        }
        .word-search-tooltip.below {
            transform: translate(-50%, 0);
            margin-top: 10px;
        }
        .word-search-tooltip.below::after {
            bottom: auto;
            top: -6px;
            border-width: 0 6px 6px;
            border-style: solid;
            border-color: transparent transparent var(--sidebar-bg, #221f1e);
        }
        .word-search-btn {
            background: transparent;
            border: none;
            color: #ffffff;
            padding: 6px 14px;
            border-radius: 20px;
            font-size: 0.84rem;
            font-weight: 600;
            font-family: var(--font-ui);
            display: inline-flex;
            align-items: center;
            gap: 7px;
            cursor: pointer;
            transition: background 0.15s, transform 0.1s;
        }
        .word-search-btn i {
            color: #ffd166;
            font-size: 0.95rem;
        }
        .word-search-btn:hover {
            background: rgba(255,255,255,0.18);
        }
        .word-search-btn:active {
            transform: scale(0.96);
        }
        mark.word-click-highlight {
            background-color: rgba(255, 209, 102, 0.45);
            color: inherit;
            outline: none;
            border: none;
            border-radius: 0;
            padding: 0;
            margin: 0;
            box-shadow: none;
        }
        body.theme-dark mark.word-click-highlight {
            background-color: rgba(255, 209, 102, 0.35);
            color: inherit;
        }

        /* DESKTOP FLOATING ARROWS */
        .nav-arrow {
            position: fixed;
            top: 50%;
            transform: translateY(-50%);
            width: 44px;
            height: 44px;
            border-radius: 50%;
            background: var(--bg-page);
            border: 1px solid var(--border);
            color: var(--text-page);
            box-shadow: 0 4px 15px rgba(0,0,0,0.12);
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            z-index: 60;
            font-size: 1.1rem;
            transition: all 0.2s;
            opacity: 0.65;
        }
        .nav-arrow:hover {
            opacity: 1;
            background: var(--primary);
            color: white;
            border-color: var(--primary);
            transform: translateY(-50%) scale(1.08);
        }
        .nav-arrow.prev { left: 350px; }
        .nav-arrow.next { right: 25px; }
        #sidebar.collapsed ~ #main .nav-arrow.prev { left: 25px; }

        /* CULINARY DATABASE EXPLORER */
        .culinary-explorer {
            max-width: 900px;
            margin: 0 auto;
            padding: 10px 0 40px;
        }
        .culinary-hero {
            border-bottom: 2px solid var(--border);
            padding-bottom: 16px;
            margin-bottom: 24px;
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            flex-wrap: wrap;
            gap: 12px;
        }
        .culinary-hero-title {
            font-family: var(--font-reader);
            font-size: 1.65em;
            color: var(--primary);
            margin: 0 0 6px 0;
            display: flex;
            align-items: center;
            gap: 12px;
            font-weight: 700;
        }
        .culinary-hero-sub {
            font-size: 0.95em;
            color: var(--text-muted);
            margin: 0;
        }
        .culinary-filter-bar {
            display: flex;
            gap: 12px;
            margin-bottom: 22px;
            flex-wrap: wrap;
            align-items: stretch;
        }
        .culinary-search-input {
            flex: 1;
            min-width: 220px;
            padding: 11px 16px;
            border-radius: 8px;
            border: 1px solid var(--border);
            background: var(--bg-page);
            color: var(--text-page);
            font-size: 0.95rem;
            font-family: var(--font-reader);
            outline: none;
            transition: border-color 0.15s, box-shadow 0.15s;
        }
        .culinary-search-input:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(139, 38, 53, 0.1);
        }
        .culinary-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 14px;
        }
        .culinary-card {
            background: var(--bg-page);
            border: 1px solid var(--border);
            border-radius: 10px;
            padding: 16px;
            cursor: pointer;
            transition: transform 0.15s, box-shadow 0.15s, border-color 0.15s;
            position: relative;
            display: flex;
            flex-direction: column;
        }
        .culinary-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 18px rgba(0,0,0,0.08);
            border-color: var(--primary);
        }
        .culinary-card-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 8px;
            margin-bottom: 8px;
        }
        .culinary-card-title {
            font-family: var(--font-reader);
            font-size: 1.15em;
            color: var(--text-page);
            font-weight: 600;
            line-height: 1.35;
        }
        .culinary-badge {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            font-size: 0.75rem;
            padding: 3px 8px;
            border-radius: 12px;
            background: rgba(212, 175, 55, 0.15);
            color: #b8860b;
            border: 1px solid rgba(212, 175, 55, 0.3);
            white-space: nowrap;
            font-weight: 600;
        }
        body.theme-dark .culinary-badge {
            color: #ffd166;
            border-color: rgba(255, 209, 102, 0.3);
        }
        .culinary-card-desc {
            font-size: 0.88rem;
            color: var(--text-muted);
            line-height: 1.45;
            margin-bottom: 12px;
            flex: 1;
        }
        .culinary-card-meta {
            display: flex;
            gap: 10px;
            font-size: 0.78rem;
            color: var(--text-muted);
            border-top: 1px solid var(--border);
            padding-top: 10px;
            margin-top: auto;
        }
        .culinary-detail-container {
            background: var(--bg-page);
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 24px;
            margin-bottom: 30px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.04);
        }
        .culinary-detail-back-btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 0.88rem;
            color: var(--primary);
            background: transparent;
            border: none;
            cursor: pointer;
            margin-bottom: 16px;
            font-weight: 600;
        }
        .culinary-detail-back-btn:hover {
            text-decoration: underline;
        }
        .culinary-section-heading {
            font-family: var(--font-reader);
            font-size: 1.15em;
            color: var(--primary);
            margin: 20px 0 10px 0;
            display: flex;
            align-items: center;
            gap: 8px;
            border-bottom: 1px solid var(--border);
            padding-bottom: 6px;
            font-weight: 700;
        }
        .culinary-ingredients-list {
            list-style: none;
            padding: 0;
            margin: 0;
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(240px, 1fr));
            gap: 8px;
        }
        .culinary-ingredient-item {
            padding: 8px 12px;
            background: rgba(0,0,0,0.02);
            border: 1px solid var(--border);
            border-radius: 6px;
            font-size: 0.9rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            cursor: pointer;
            transition: background 0.15s;
        }
        .culinary-ingredient-item:hover {
            background: rgba(212, 175, 55, 0.12);
        }
        .culinary-tag-list {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }
        .culinary-tag {
            padding: 6px 12px;
            border-radius: 16px;
            background: rgba(0,0,0,0.03);
            border: 1px solid var(--border);
            font-size: 0.85rem;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: all 0.15s;
        }
        .culinary-tag:hover {
            background: var(--primary);
            color: #fff;
            border-color: var(--primary);
        }
        /* INLINE REZEPT BUTTON IM TEXT */
        .inline-recipe-btn {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 2px 9px;
            margin-left: 8px;
            margin-right: 4px;
            border-radius: 12px;
            background: rgba(139, 38, 53, 0.08);
            color: var(--primary);
            border: 1px solid rgba(139, 38, 53, 0.35);
            font-size: 0.76rem;
            font-weight: 600;
            font-family: var(--font-ui);
            cursor: pointer;
            vertical-align: middle;
            transition: all 0.15s ease;
            text-decoration: none;
            line-height: 1.4;
            box-shadow: 0 1px 2px rgba(0,0,0,0.04);
            white-space: nowrap;
        }
        .inline-recipe-btn:hover {
            background: var(--primary);
            color: #fff;
            border-color: var(--primary);
            transform: translateY(-1px);
            box-shadow: 0 3px 8px rgba(139, 38, 53, 0.25);
        }
        .inline-recipe-btn i {
            font-size: 0.7rem;
        }
        body.theme-dark .inline-recipe-btn {
            background: rgba(255, 209, 102, 0.12);
            color: #ffd166;
            border-color: rgba(255, 209, 102, 0.35);
        }
        body.theme-dark .inline-recipe-btn:hover {
            background: #ffd166;
            color: #1a1a1a;
            border-color: #ffd166;
        }
        .fav-toggle-btn {
            background: transparent;
            border: none;
            cursor: pointer;
            font-size: 1.15rem;
            color: #ffd166;
            padding: 4px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            transition: transform 0.15s, color 0.15s;
        }
        .fav-toggle-btn:hover {
            transform: scale(1.15);
        }
        .fav-toggle-btn.is-fav i {
            color: #e67e22;
            filter: drop-shadow(0 1px 2px rgba(230, 126, 34, 0.4));
        }
        .fav-toggle-btn:not(.is-fav) i {
            color: var(--text-muted);
            opacity: 0.35;
        }
        .fav-toggle-btn:not(.is-fav):hover i {
            opacity: 0.8;
            color: #ffd166;
        }
        .culinary-dropdown-wrap {
            position: relative;
            min-width: 260px;
        }
        .culinary-dropdown-btn {
            width: 100%;
            height: 100%;
            min-height: 44px;
            padding: 10px 16px;
            border-radius: 8px;
            border: 1px solid var(--border);
            background: var(--bg-page);
            color: var(--text-page);
            font-size: 0.95rem;
            font-family: var(--font-reader);
            font-weight: 600;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            transition: all 0.15s ease;
            user-select: none;
            box-sizing: border-box;
        }
        .culinary-dropdown-btn:hover, .culinary-dropdown-wrap.open .culinary-dropdown-btn {
            border-color: var(--primary);
            background: rgba(139, 38, 53, 0.05);
        }
        .culinary-dropdown-btn .dropdown-label {
            display: flex;
            align-items: center;
            gap: 10px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        .culinary-dropdown-btn .dropdown-label i {
            color: var(--primary);
            font-size: 0.9rem;
            flex-shrink: 0;
        }
        .culinary-dropdown-btn .dropdown-arrow {
            font-size: 0.8rem;
            color: var(--text-muted);
            transition: transform 0.2s ease;
            flex-shrink: 0;
        }
        .culinary-dropdown-wrap.open .dropdown-arrow {
            transform: rotate(180deg);
        }
        .culinary-dropdown-menu {
            display: none;
            position: absolute;
            top: calc(100% + 6px);
            left: 0;
            right: 0;
            min-width: 280px;
            max-height: 400px;
            overflow-y: auto;
            background: var(--bg-page);
            border: 1px solid var(--border);
            border-radius: 10px;
            box-shadow: 0 12px 32px rgba(0,0,0,0.18);
            z-index: 120;
            padding: 6px;
            box-sizing: border-box;
        }
        .culinary-dropdown-wrap.open .culinary-dropdown-menu {
            display: block;
        }
        .culinary-dropdown-item {
            padding: 9px 12px;
            border-radius: 6px;
            font-size: 0.9rem;
            font-family: var(--font-reader);
            color: var(--text-page);
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            transition: background 0.12s ease;
            user-select: none;
        }
        .culinary-dropdown-item:hover {
            background: rgba(139, 38, 53, 0.08);
            color: var(--primary);
        }
        .culinary-dropdown-item.active {
            background: var(--primary);
            color: #fff;
            font-weight: 600;
        }
        .culinary-dropdown-item.active i {
            color: #fff;
        }
        body.theme-dark .culinary-dropdown-item:hover {
            background: rgba(223, 108, 125, 0.18);
            color: #ffd166;
        }
        body.theme-dark .culinary-dropdown-btn:hover,
        body.theme-dark .culinary-dropdown-wrap.open .culinary-dropdown-btn {
            background: rgba(223, 108, 125, 0.12);
        }
        .culinary-entity-chip {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 12px;
            border-radius: 16px;
            background: rgba(0,0,0,0.03);
            border: 1px solid var(--border);
            font-size: 0.85rem;
            cursor: pointer;
            transition: all 0.15s;
            color: var(--text-page);
            text-decoration: none;
        }
        .culinary-entity-chip:hover {
            background: var(--primary);
            color: #fff;
            border-color: var(--primary);
            transform: translateY(-1px);
        }
        .culinary-entity-chip i {
            font-size: 0.8rem;
            opacity: 0.8;
        }
        .culinary-book-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 8px 16px;
            border-radius: 8px;
            background: var(--primary-light);
            color: var(--primary);
            border: 1px solid var(--primary);
            font-weight: 600;
            font-size: 0.9rem;
            cursor: pointer;
            transition: all 0.15s;
        }
        .culinary-book-btn:hover {
            background: var(--primary);
            color: #fff;
        }
        .culinary-instructions-box {
            background: rgba(0,0,0,0.015);
            border-left: 3px solid var(--primary);
            padding: 16px 20px;
            border-radius: 0 8px 8px 0;
            font-size: 1em;
            line-height: 1.7;
            font-family: var(--font-reader);
            white-space: pre-line;
            margin-top: 14px;
        }
        .culinary-empty-state {
            text-align: center;
            padding: 60px 20px;
            color: var(--text-muted);
        }
        .culinary-empty-state i {
            font-size: 3rem;
            opacity: 0.3;
            margin-bottom: 16px;
        }

        /* MOBILE BOTTOM NAVIGATION BAR */
        .mobile-bottom-bar {
            display: none;
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            height: calc(56px + var(--safe-bottom));
            padding-bottom: var(--safe-bottom);
            background: var(--bg-page);
            border-top: 1px solid var(--border);
            z-index: 150;
            box-shadow: 0 -3px 15px rgba(0,0,0,0.08);
            align-items: center;
            justify-content: space-around;
        }
        .mobile-nav-btn {
            flex: 1;
            height: 100%;
            background: transparent;
            border: none;
            color: var(--text-page);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 2px;
            font-size: 0.72rem;
            font-weight: 500;
            cursor: pointer;
            transition: color 0.15s;
        }
        .mobile-nav-btn i { font-size: 1.15rem; }
        .mobile-nav-btn:active { color: var(--primary); background: rgba(0,0,0,0.02); }
        .mobile-nav-btn.primary-btn { color: var(--primary); font-weight: 600; }
        .mobile-page-pill {
            background: rgba(139, 38, 53, 0.08);
            color: var(--primary);
            padding: 4px 10px;
            border-radius: 14px;
            font-weight: 700;
            font-size: 0.82rem;
            display: flex;
            align-items: center;
            gap: 4px;
        }

        /* MOBILE SETTINGS MODAL / BOTTOM SHEET */
        .bottom-sheet {
            display: none;
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            background: var(--bg-page);
            border-radius: 16px 16px 0 0;
            box-shadow: 0 -10px 30px rgba(0,0,0,0.25);
            z-index: 250;
            padding: 20px 20px calc(24px + var(--safe-bottom));
            transform: translateY(100%);
            transition: transform 0.28s cubic-bezier(0.4, 0, 0.2, 1);
        }
        .bottom-sheet.open {
            display: block;
            transform: translateY(0);
        }
        .sheet-handle {
            width: 40px;
            height: 4px;
            background: var(--border);
            border-radius: 2px;
            margin: 0 auto 18px;
        }
        .sheet-title {
            font-size: 1.05rem;
            font-weight: 700;
            color: var(--primary);
            margin-bottom: 16px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .sheet-close-btn {
            background: transparent;
            border: none;
            color: var(--text-muted);
            font-size: 1.1rem;
            cursor: pointer;
            padding: 4px;
        }
        .sheet-section {
            margin-bottom: 18px;
        }
        .sheet-section-title {
            font-size: 0.8rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: var(--text-muted);
            margin-bottom: 8px;
            font-weight: 600;
        }
        .theme-buttons-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 8px;
        }
        .theme-btn {
            padding: 10px 4px;
            border-radius: 8px;
            border: 1px solid var(--border);
            background: transparent;
            color: var(--text-page);
            font-size: 0.8rem;
            cursor: pointer;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 5px;
        }
        .theme-btn.active {
            border-color: var(--primary);
            background: var(--primary-light);
            color: var(--primary);
            font-weight: 600;
        }
        .font-size-control {
            display: flex;
            align-items: center;
            justify-content: space-between;
            background: rgba(0,0,0,0.03);
            border-radius: 8px;
            padding: 6px 12px;
            border: 1px solid var(--border);
        }
        .fs-btn {
            width: 38px;
            height: 38px;
            border-radius: 50%;
            border: 1px solid var(--border);
            background: var(--bg-page);
            color: var(--text-page);
            font-weight: 700;
            font-size: 1rem;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        /* PAGE JUMP MODAL */
        .modal-overlay {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(0,0,0,0.6);
            backdrop-filter: blur(2px);
            z-index: 300;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .modal-overlay.open { display: flex; }
        .modal-card {
            background: var(--bg-page);
            border: 1px solid var(--border);
            border-radius: 14px;
            padding: 24px;
            width: 100%;
            max-width: 360px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.25);
            text-align: center;
        }
        .modal-title {
            font-size: 1.1rem;
            font-weight: 700;
            color: var(--primary);
            margin-bottom: 12px;
        }
        .jump-slider-wrap {
            margin: 20px 0;
        }
        .jump-slider {
            width: 100%;
            height: 8px;
            accent-color: var(--primary);
            cursor: pointer;
        }
        .modal-btn-row {
            display: flex;
            gap: 10px;
            margin-top: 18px;
        }
        .modal-btn {
            flex: 1;
            padding: 10px;
            border-radius: 8px;
            border: none;
            font-weight: 600;
            font-size: 0.95rem;
            cursor: pointer;
        }
        .modal-btn.primary { background: var(--primary); color: white; }
        .modal-btn.secondary { background: rgba(0,0,0,0.06); color: var(--text-page); }

        /* LOADING SPINNER */
        .spinner {
            display: inline-block;
            width: 32px;
            height: 32px;
            border: 3px solid rgba(139, 38, 53, 0.2);
            border-radius: 50%;
            border-top-color: var(--primary);
            animation: spin 0.8s linear infinite;
        }
        @keyframes spin { to { transform: rotate(360deg); } }

        .loading-overlay {
            display: none;
            position: absolute;
            inset: 0;
            background: rgba(255,255,255,0.6);
            align-items: center;
            justify-content: center;
            z-index: 90;
        }
        body.theme-dark .loading-overlay { background: rgba(0,0,0,0.6); }

        /* ======================================================== */
        /* RESPONSIVE BREAKPOINTS (TABLETS & SMARTPHONES)          */
        /* ======================================================== */
        @media (max-width: 899px) {
            #sidebar {
                position: fixed;
                top: 0;
                bottom: 0;
                left: 0;
                width: 85vw;
                max-width: 340px;
                min-width: 0;
                box-shadow: 10px 0 35px rgba(0,0,0,0.5);
                transform: translateX(-100%) !important;
                margin-right: 0 !important;
                z-index: 250 !important;
                transition: transform 0.28s cubic-bezier(0.4, 0, 0.2, 1);
            }
            #sidebar.open {
                transform: translateX(0) !important;
            }
            .sidebar-close-btn { display: flex; }

            .nav-arrow { display: none !important; }

            /* Desktop Navigation im Header auf mobilen Geräten verkleinern */
            .page-navigation { display: none; }
            .btn-edit-page { display: none; }
            .desktop-only-tool { display: none; }

            /* Header kompakter */
            .reader-toolbar {
                height: 50px;
                padding: 0 12px;
            }
            .mobile-header-title { display: flex; }

            /* Buch-Container mobil */
            .reader-scroll {
                padding: 12px 8px calc(70px + var(--safe-bottom)) 8px;
            }
            .book-page {
                padding: 22px 16px;
                border: none;
                border-radius: 8px;
                box-shadow: 0 2px 10px rgba(0,0,0,0.04);
                min-height: calc(100vh - 140px);
            }
            .page-header-ribbon {
                margin-bottom: 16px;
                padding-bottom: 8px;
                font-size: 0.75rem;
            }
            .page-footer-ribbon {
                margin-top: 24px;
                padding-top: 10px;
                font-size: 0.75rem;
            }

            .page-content p {
                text-align: left; /* Auf kleinen Bildschirmen kein Blocksatz mit Lücken */
                text-justify: auto;
                font-size: 0.98em;
                line-height: 1.65;
            }
            .page-content h1 {
                font-size: 1.35rem;
                margin: 14px 0 8px;
            }
            .page-content h2 {
                font-size: 1.15rem;
                margin: 12px 0 6px;
            }

            /* Mobile Bottom Navigation Bar aktivieren */
            .mobile-bottom-bar { display: flex; }
        }

        @media (max-width: 480px) {
            .book-page {
                padding: 18px 14px 28px;
                border-radius: 0;
                min-height: calc(100vh - 110px);
                height: auto;
            }
            .reader-scroll {
                padding: 0 0 calc(70px + var(--safe-bottom)) 0;
                background: var(--bg-page);
            }
        }
    </style>
</head>
<body class="theme-warm">

    <!-- BACKDROP FÜR MOBILES MENÜ -->
    <div id="sidebar-backdrop" onclick="toggleSidebar(false)"></div>

    <!-- SIDEBAR (DRAWER) -->
    <aside id="sidebar">
        <div class="sidebar-header">
            <a href="index.html" style="text-decoration:none; display:block;" title="Zur Startseite">
                <div class="sidebar-title">
                    <i class="fa-solid fa-utensils"></i> Escoffier
                </div>
                <div class="sidebar-subtitle">Der Kochkunstführer</div>
            </a>
            <button class="sidebar-close-btn" onclick="toggleSidebar(false)" title="Schließen">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <!-- SUCHE -->
        <div class="search-box">
            <div class="search-input-wrap">
                <i class="fa-solid fa-search"></i>
                <input type="text" id="search-input" class="search-input" placeholder="Rezept, Zutat, Begriff suchen..." autocomplete="off">
                <button id="search-clear" class="search-clear-btn" onclick="clearSearch()"><i class="fa-solid fa-xmark"></i></button>
            </div>
        </div>

        <!-- MENÜ-EINTRÄGE (Standardansicht) -->
        <div class="sidebar-content" id="sidebar-menu-default">
            <div class="page-item" id="toc-item-inhalt" onclick="loadPageAndCloseSidebar('inhalt')">
                <span class="p-num"><i class="fa-solid fa-list"></i></span>
                <span class="p-title">Inhaltsverzeichnis</span>
            </div>
            <div class="page-item" id="menu-item-rezepte" onclick="openRecipesExplorer()">
                <span class="p-num"><i class="fa-solid fa-utensils"></i></span>
                <span class="p-title">Rezepte</span>
            </div>
            <div class="page-item" id="menu-item-favoriten" onclick="openFavoritesExplorer()">
                <span class="p-num"><i class="fa-solid fa-star"></i></span>
                <span class="p-title">Favoriten</span>
            </div>
            <div class="page-item" id="menu-item-zutaten" onclick="openIngredientsExplorer()">
                <span class="p-num"><i class="fa-solid fa-carrot"></i></span>
                <span class="p-title">Zutaten</span>
            </div>
            <div class="page-item" id="menu-item-techniken" onclick="openTechniquesExplorer()">
                <span class="p-num"><i class="fa-solid fa-fire-burner"></i></span>
                <span class="p-title">Techniken</span>
            </div>
            <div class="page-item" id="menu-item-utensilien" onclick="openUtensilsExplorer()">
                <span class="p-num"><i class="fa-solid fa-kitchen-set"></i></span>
                <span class="p-title">Utensilien</span>
            </div>
        </div>

        <!-- SUCHERGEBNISSE (bei aktiver Suche) -->
        <div class="sidebar-content" id="sidebar-content-search" style="display:none;">
            <div class="search-results-list" id="search-results-list"></div>
        </div>
    </aside>

    <!-- HAUPTBEREICH (READER) -->
    <main id="main">
        <!-- TOP TOOLBAR -->
        <div class="reader-toolbar">
            <div class="toolbar-group">
                <button class="tool-btn" id="btn-toggle-sidebar" onclick="toggleSidebar()" title="Inhaltsverzeichnis">
                    <i class="fa-solid fa-bars"></i>
                </button>

                <!-- Desktop Page Navigation -->
                <div class="page-navigation">
                    <button class="tool-btn" id="btn-prev-page" onclick="goToPrevPage()" title="Vorherige Seite (←)">
                        <i class="fa-solid fa-chevron-left"></i>
                    </button>
                    <div class="page-input-wrap">
                        <span>Seite</span>
                        <input type="text" id="input-page-num" class="page-input" value="1" onkeydown="if(event.key==='Enter') jumpToEnteredPage()">
                        <span>von <span id="label-total-pages">765</span></span>
                    </div>
                    <button class="tool-btn" id="btn-next-page" onclick="goToNextPage()" title="Nächste Seite (→)">
                        <i class="fa-solid fa-chevron-right"></i>
                    </button>
                </div>
            </div>

            <!-- Mobile Center Header -->
            <div class="mobile-header-title">
                <span class="mobile-header-main" id="mobile-header-title">Auguste Escoffier</span>
                <span class="mobile-header-sub" id="mobile-header-subtitle">Seite 1 von 765</span>
            </div>

            <div class="toolbar-group">
                <!-- Desktop Edit Button (auskommentiert)
                <a href="#" id="btn-edit-current" class="btn-edit-page" title="Diese Seite im OCR-Editor korrigieren">
                    <i class="fa-solid fa-pen-to-square"></i> Bearbeiten
                </a>
                -->

                <!-- Desktop Tools -->
                <button class="tool-btn desktop-only-tool" onclick="changeFontSize(-1)" title="Schrift kleiner">A-</button>
                <button class="tool-btn desktop-only-tool" onclick="changeFontSize(1)" title="Schrift größer">A+</button>
                <button class="tool-btn desktop-only-tool" onclick="toggleFontFamily()" title="Schriftart wechseln">
                    <i class="fa-solid fa-font"></i>
                </button>

                <!-- Mobile & Desktop Settings Trigger -->
                <button class="tool-btn" onclick="openBottomSheet()" title="Ansicht & Schrift">
                    <i class="fa-solid fa-sliders"></i>
                </button>
            </div>
        </div>

        <!-- FLOATING ARROWS (NUR DESKTOP) -->
        <button class="nav-arrow prev" id="float-prev-btn" onclick="goToPrevPage()" title="Vorherige Seite">
            <i class="fa-solid fa-chevron-left"></i>
        </button>
        <button class="nav-arrow next" id="float-next-btn" onclick="goToNextPage()" title="Nächste Seite">
            <i class="fa-solid fa-chevron-right"></i>
        </button>

        <!-- SCROLL CONTAINER & BOOK PAGE -->
        <div class="reader-scroll" id="reader-scroll">
            <article class="book-page" id="book-page">
                <header class="page-header-ribbon">
                    <span id="ribbon-chapter">Auguste Escoffier</span>
                    <span id="ribbon-page-indicator">Seite 1</span>
                </header>

                <div class="page-content" id="page-content">
                    <div style="text-align:center; padding: 80px 0;">
                        <div class="spinner"></div>
                        <p style="margin-top: 15px; color: var(--text-muted); font-size: 0.95rem;">Lade Buchseite...</p>
                    </div>
                </div>

                <footer class="page-footer-ribbon">
                    <span id="ribbon-footer-title">Le Guide Culinaire</span>
                    <span id="ribbon-edit-indicator" style="font-size:0.75rem; color:#28a745; display:none;">
                        <i class="fa-solid fa-check-circle"></i> Redigiert
                    </span>
                    <span id="ribbon-footer-page">1</span>
                </footer>
            </article>
        </div>

        <!-- MOBILE BOTTOM NAVIGATION BAR -->
        <nav class="mobile-bottom-bar" id="mobile-bottom-bar">
            <button class="mobile-nav-btn" onclick="goToPrevPage()" id="mob-btn-prev" title="Vorherige Seite">
                <i class="fa-solid fa-chevron-left"></i>
                <span>Zurück</span>
            </button>

            <button class="mobile-nav-btn primary-btn" onclick="openPageJumpModal()" title="Schnell zu Seite springen">
                <div class="mobile-page-pill" id="mob-page-pill">
                    <i class="fa-solid fa-book-open"></i>
                    <span id="mob-pill-text">S. 1</span>
                </div>
            </button>

            <button class="mobile-nav-btn" onclick="goToNextPage()" id="mob-btn-next" title="Nächste Seite">
                <i class="fa-solid fa-chevron-right"></i>
                <span>Weiter</span>
            </button>

            <button class="mobile-nav-btn" onclick="toggleSidebar(true)" title="Inhalt & Suche">
                <i class="fa-solid fa-list"></i>
                <span>Inhalt</span>
            </button>

            <button class="mobile-nav-btn" onclick="openBottomSheet()" title="Einstellungen">
                <i class="fa-solid fa-font"></i>
                <span>Ansicht</span>
            </button>
        </nav>

        <div class="loading-overlay" id="loading-overlay">
            <div class="spinner"></div>
        </div>
    </main>

    <!-- MOBILE SETTINGS BOTTOM SHEET -->
    <div class="bottom-sheet" id="bottom-sheet">
        <div class="sheet-handle" onclick="closeBottomSheet()"></div>
        <div class="sheet-title">
            <span><i class="fa-solid fa-sliders"></i> Lese-Einstellungen</span>
            <button class="sheet-close-btn" onclick="closeBottomSheet()"><i class="fa-solid fa-xmark"></i></button>
        </div>

        <div class="sheet-section">
            <div class="sheet-section-title">Farbschema</div>
            <div class="theme-buttons-grid">
                <button class="theme-btn active" id="theme-btn-warm" onclick="setTheme('theme-warm')">
                    <i class="fa-solid fa-scroll"></i>
                    <span>Pergament</span>
                </button>
                <button class="theme-btn" id="theme-btn-white" onclick="setTheme('theme-white')">
                    <i class="fa-solid fa-sun"></i>
                    <span>Hell</span>
                </button>
                <button class="theme-btn" id="theme-btn-sepia" onclick="setTheme('theme-sepia')">
                    <i class="fa-solid fa-mug-saucer"></i>
                    <span>Sepia</span>
                </button>
                <button class="theme-btn" id="theme-btn-dark" onclick="setTheme('theme-dark')">
                    <i class="fa-solid fa-moon"></i>
                    <span>Dunkel</span>
                </button>
            </div>
        </div>

        <div class="sheet-section">
            <div class="sheet-section-title">Schriftgröße</div>
            <div class="font-size-control">
                <button class="fs-btn" onclick="changeFontSize(-1)">A-</button>
                <span id="sheet-font-size-label" style="font-weight:600; font-size:0.95rem;">14 px</span>
                <button class="fs-btn" onclick="changeFontSize(1)">A+</button>
            </div>
        </div>

        <div class="sheet-section">
            <div class="sheet-section-title">Schriftart</div>
            <div style="display:flex; gap:10px;">
                <button class="theme-btn" style="flex:1;" onclick="setFontFamily(true)" id="font-serif-btn">
                    <span style="font-family:'EB Garamond', serif; font-size:1.05rem;">Buchschrift (Serif)</span>
                </button>
                <button class="theme-btn active" style="flex:1;" onclick="setFontFamily(false)" id="font-sans-btn">
                    <span style="font-family:'Inter', sans-serif; font-size:0.95rem;">Modern (Sans)</span>
                </button>
            </div>
        </div>

        <!-- Mobile Edit Button (auskommentiert)
        <div class="sheet-section" style="margin-bottom:0;">
            <a href="#" id="sheet-edit-btn" class="btn-edit-page" style="display:flex; justify-content:center; padding:12px; font-size:0.95rem;">
                <i class="fa-solid fa-pen-to-square"></i> Diese Seite im Editor korrigieren
            </a>
        </div>
        -->
    </div>

    <!-- MOBILE PAGE JUMP MODAL -->
    <div class="modal-overlay" id="page-jump-modal" onclick="if(event.target===this) closePageJumpModal()">
        <div class="modal-card">
            <div class="modal-title">Zu Seite springen</div>
            <div style="font-size:2.2rem; font-weight:700; color:var(--primary); margin-bottom:6px;" id="jump-page-preview">1</div>
            <div style="font-size:0.85rem; color:var(--text-muted);">von <span id="jump-modal-max">765</span></div>

            <div class="jump-slider-wrap">
                <input type="range" id="jump-slider" class="jump-slider" min="0" max="765" value="1" oninput="updateJumpSlider(this.value)">
            </div>

            <div style="display:flex; align-items:center; justify-content:center; gap:8px; margin-bottom:15px;">
                <span style="font-size:0.88rem;">Direkteingabe:</span>
                <input type="number" id="jump-number-input" min="0" max="765" value="1" style="width:70px; padding:6px; text-align:center; border:1px solid var(--border); border-radius:6px; font-size:1rem; font-weight:600;" oninput="document.getElementById('jump-slider').value=this.value; document.getElementById('jump-page-preview').textContent=this.value;">
            </div>

            <div class="modal-btn-row">
                <button class="modal-btn secondary" onclick="closePageJumpModal()">Abbrechen</button>
                <button class="modal-btn primary" onclick="confirmPageJump()">Öffnen</button>
            </div>
        </div>
    </div>

    <!-- FLOATING WORD SEARCH POPUP / REITER -->
    <div id="word-search-tooltip" class="word-search-tooltip">
        <button class="word-search-btn" id="word-search-btn" title="Dieses Wort im gesamten Buch suchen">
            <i class="fa-solid fa-magnifying-glass"></i>
            <span id="word-search-label">Suchen</span>
        </button>
    </div>

<script>
    let currentPageData = null;
    let allTocPages = [];
    let currentFontSize = 14;
    let searchDebounce = null;
    let currentTheme = 'theme-warm';

    document.addEventListener('DOMContentLoaded', () => {
        // Schriftgröße initial anwenden
        document.documentElement.style.setProperty('--font-size', currentFontSize + 'px');
        document.getElementById('sheet-font-size-label').textContent = currentFontSize + ' px';

        // Schriftart initial anwenden (Standard: Modern / Sans)
        try {
            const savedFont = localStorage.getItem('escoffier_font');
            if (savedFont === 'serif') {
                setFontFamily(true);
            } else {
                setFontFamily(false);
            }
        } catch(e) {
            setFontFamily(false);
        }

        // Theme initial anwenden
        try {
            const savedTheme = localStorage.getItem('escoffier_theme');
            if (savedTheme) {
                setTheme(savedTheme);
            }
        } catch(e) {}


        const urlParams = new URLSearchParams(window.location.search);
        const page = urlParams.get('page') || '1';
        const slug = urlParams.get('slug');
        const highlight = urlParams.get('highlight');

        if (slug) {
            loadPage(slug, highlight);
        } else {
            loadPage(page, highlight);
        }

        // Tastaturnavigation (Desktop)
        document.addEventListener('keydown', (e) => {
            if (e.target.tagName === 'INPUT' || e.target.tagName === 'TEXTAREA') return;
            if (e.key === 'ArrowLeft') goToPrevPage();
            if (e.key === 'ArrowRight') goToNextPage();
        });

        // Touch Swipe Gesten (Mobile E-Reader Feel)
        setupSwipeNavigation();

        // Klick auf Wort im Text -> Suchen-Tooltip & Hervorhebung
        setupWordClickSearch();

        // Sucheingabe
        const searchInput = document.getElementById('search-input');
        searchInput.addEventListener('input', (e) => {
            clearTimeout(searchDebounce);
            const q = e.target.value.trim();
            document.getElementById('search-clear').style.display = q ? 'block' : 'none';
            if (q.length >= 2) {
                searchDebounce = setTimeout(() => performSearch(q), 260);
            } else {
                switchSidebarTab('default');
            }
        });
    });

    // Hilfsfunktion zur Dekodierung von HTML-Entities
    function decodeHtmlEntities(str) {
        if (!str) return '';
        const txt = document.createElement('textarea');
        txt.innerHTML = str;
        return txt.value;
    }

    // Touch Swipe Erkennung
    function setupSwipeNavigation() {
        const bookPageEl = document.getElementById('main');
        let touchStartX = 0;
        let touchStartY = 0;
        let touchEndX = 0;
        let touchEndY = 0;

        bookPageEl.addEventListener('touchstart', (e) => {
            touchStartX = e.changedTouches[0].screenX;
            touchStartY = e.changedTouches[0].screenY;
        }, { passive: true });

        bookPageEl.addEventListener('touchend', (e) => {
            touchEndX = e.changedTouches[0].screenX;
            touchEndY = e.changedTouches[0].screenY;
            handleSwipeGesture();
        }, { passive: true });

        function handleSwipeGesture() {
            const deltaX = touchEndX - touchStartX;
            const deltaY = touchEndY - touchStartY;

            // Nur wenn horizontale Bewegung deutlich größer als vertikale (kein Scrollen)
            if (Math.abs(deltaX) > 65 && Math.abs(deltaX) > Math.abs(deltaY) * 1.6) {
                if (deltaX < 0) {
                    // Wisch nach Links -> Nächste Seite
                    goToNextPage();
                } else {
                    // Wisch nach Rechts -> Vorherige Seite
                    goToPrevPage();
                }
            }
        }
    }

    // ==========================================
    // WORT-KLICK SUCHE (CLICK TO SEARCH)
    // ==========================================
    let currentWordHighlightEl = null;
    let currentSelectedWord = '';

    function removeWordHighlight() {
        if (currentWordHighlightEl && currentWordHighlightEl.parentNode) {
            const parent = currentWordHighlightEl.parentNode;
            while (currentWordHighlightEl.firstChild) {
                parent.insertBefore(currentWordHighlightEl.firstChild, currentWordHighlightEl);
            }
            parent.removeChild(currentWordHighlightEl);
            parent.normalize();
        }
        currentWordHighlightEl = null;
        currentSelectedWord = '';
    }

    function highlightClickedWordRange(range) {
        removeWordHighlight();
        const mark = document.createElement('mark');
        mark.className = 'word-click-highlight';
        try {
            range.surroundContents(mark);
            currentWordHighlightEl = mark;
        } catch (err) {
            const span = document.createElement('span');
            span.appendChild(range.extractContents());
            mark.appendChild(span);
            range.insertNode(mark);
            currentWordHighlightEl = mark;
        }
    }

    function isValidSearchWord(word) {
        if (!word || typeof word !== 'string') return false;
        // Mindestens 4 Buchstaben, nur reine Buchstaben (keine Sonderzeichen oder Zahlen)
        return /^\p{L}{4,}$/u.test(word.trim());
    }

    function getClickedWord(event) {
        // 1. Text-Auswahl prüfen (z. B. Doppelklick oder Ziehen)
        const selection = window.getSelection();
        let selText = selection ? selection.toString().trim() : '';
        selText = selText.replace(/^[^\p{L}]+|[^\p{L}]+$/gu, '');
        if (isValidSearchWord(selText) && selection.rangeCount > 0) {
            const range = selection.getRangeAt(0);
            return {
                word: selText,
                rect: range.getBoundingClientRect(),
                range: range
            };
        }

        // 2. Klickposition im Text ermitteln
        let range = null;
        if (document.caretRangeFromPoint) {
            range = document.caretRangeFromPoint(event.clientX, event.clientY);
        } else if (document.caretPositionFromPoint) {
            const pos = document.caretPositionFromPoint(event.clientX, event.clientY);
            if (pos) {
                range = document.createRange();
                range.setStart(pos.offsetNode, pos.offset);
                range.collapse(true);
            }
        }

        if (!range || !range.startContainer || range.startContainer.nodeType !== Node.TEXT_NODE) {
            return null;
        }

        const textNode = range.startContainer;
        const text = textNode.nodeValue;
        const offset = range.startOffset;

        // Nur reine Buchstaben als Wortbestandteil werten
        const isWordChar = (ch) => /[\p{L}]/u.test(ch);

        if (offset >= text.length || !isWordChar(text[offset])) {
            if (offset > 0 && isWordChar(text[offset - 1])) {
                // Klick direkt am Wortende
            } else {
                return null;
            }
        }

        let start = (offset > 0 && !isWordChar(text[offset]) && isWordChar(text[offset - 1])) ? offset - 1 : offset;
        while (start > 0 && isWordChar(text[start - 1])) {
            start--;
        }
        let end = start;
        while (end < text.length && isWordChar(text[end])) {
            end++;
        }

        const rawWord = text.substring(start, end).trim();
        if (!isValidSearchWord(rawWord)) return null;

        const wordRange = document.createRange();
        wordRange.setStart(textNode, start);
        wordRange.setEnd(textNode, end);
        const rect = wordRange.getBoundingClientRect();

        return {
            word: rawWord,
            rect: rect,
            range: wordRange
        };
    }

    function showWordTooltip(word, rect) {
        const tooltip = document.getElementById('word-search-tooltip');
        const label = document.getElementById('word-search-label');
        currentSelectedWord = word;

        const displayWord = word.length > 16 ? word.substring(0, 15) + '…' : word;
        label.textContent = `"${displayWord}" suchen`;

        let top = rect.top;
        let left = rect.left + rect.width / 2;

        const minLeft = 85;
        const maxLeft = window.innerWidth - 85;
        left = Math.max(minLeft, Math.min(maxLeft, left));

        if (top < 65) {
            top = rect.bottom;
            tooltip.classList.add('below');
        } else {
            tooltip.classList.remove('below');
        }

        tooltip.style.left = left + 'px';
        tooltip.style.top = top + 'px';
        tooltip.style.display = 'block';
    }

    function closeWordTooltip() {
        const tooltip = document.getElementById('word-search-tooltip');
        if (tooltip) tooltip.style.display = 'none';
        removeWordHighlight();
    }

    function triggerWordSearch(word) {
        if (!isValidSearchWord(word)) return;
        closeWordTooltip();
        toggleSidebar(true);
        switchSidebarTab('search');
        const input = document.getElementById('search-input');
        input.value = word;
        document.getElementById('search-clear').style.display = 'block';
        performSearch(word);
    }

    function setupWordClickSearch() {
        const pageContent = document.getElementById('page-content');
        const tooltipBtn = document.getElementById('word-search-btn');

        tooltipBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            if (currentSelectedWord) {
                triggerWordSearch(currentSelectedWord);
            }
        });

        pageContent.addEventListener('click', (e) => {
            if (e.target.closest('a, button, input, .word-search-tooltip')) return;

            const res = getClickedWord(e);
            if (res && res.word) {
                if (res.range) {
                    highlightClickedWordRange(res.range);
                }
                showWordTooltip(res.word, res.rect);
            } else {
                closeWordTooltip();
            }
        });

        document.addEventListener('click', (e) => {
            if (!e.target.closest('#page-content, #word-search-tooltip')) {
                closeWordTooltip();
            }
        });

        document.getElementById('reader-scroll').addEventListener('scroll', () => {
            if (document.getElementById('word-search-tooltip').style.display !== 'none') {
                closeWordTooltip();
            }
        }, { passive: true });
    }

    // Sidebar öffnen / schließen
    function toggleSidebar(forceState = null) {
        const sidebar = document.getElementById('sidebar');
        const backdrop = document.getElementById('sidebar-backdrop');
        const isMobile = window.innerWidth < 900;

        let shouldOpen;
        if (forceState !== null) {
            shouldOpen = forceState;
        } else {
            shouldOpen = isMobile ? !sidebar.classList.contains('open') : sidebar.classList.contains('collapsed');
        }

        if (isMobile) {
            if (shouldOpen) {
                sidebar.classList.remove('collapsed');
                sidebar.classList.add('open');
                backdrop.classList.add('show');
            } else {
                sidebar.classList.remove('open');
                sidebar.classList.add('collapsed');
                backdrop.classList.remove('show');
            }
        } else {
            backdrop.classList.remove('show');
            sidebar.classList.remove('open');
            sidebar.classList.toggle('collapsed', !shouldOpen);
        }
    }

    function loadPageAndCloseSidebar(slug, highlightTerm = null) {
        loadPage(slug, highlightTerm);
        if (window.innerWidth < 900) {
            toggleSidebar(false);
        }
    }


    // Suchwort im Fließtext hervorheben und dorthin scrollen
    function highlightSearchTerm(rootEl, term) {
        if (!term || !rootEl) return;
        const words = term.trim().split(/\s+/).filter(w => w.length >= 2);
        if (!words.length) return;

        const patternStr = '(' + words.map(w => w.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')).join('|') + ')';
        const pattern = new RegExp(patternStr, 'gi');

        const walker = document.createTreeWalker(rootEl, NodeFilter.SHOW_TEXT, null, false);
        const textNodes = [];
        let node;
        while (node = walker.nextNode()) {
            if (node.parentNode && ['SCRIPT', 'STYLE', 'MARK', 'BUTTON', 'INPUT'].includes(node.parentNode.tagName)) continue;
            if (pattern.test(node.nodeValue)) {
                textNodes.push(node);
            }
        }

        textNodes.forEach(textNode => {
            const val = textNode.nodeValue;
            const parent = textNode.parentNode;
            if (!parent) return;

            const span = document.createElement('span');
            span.innerHTML = val.replace(pattern, '<mark class="search-highlight">$1</mark>');
            parent.replaceChild(span, textNode);
        });

        // Zum ersten Treffer scrollen & Puls-Effekt starten
        const first = rootEl.querySelector('.search-highlight');
        if (first) {
            first.classList.add('pulse');
            setTimeout(() => {
                first.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }, 120);
        }
    }

    async function loadPage(pageOrSlug, highlightTerm = null) {
        showLoading(true);
        try {
            let url = 'api.php?action=get_page';
            if (isNumeric(pageOrSlug)) {
                url += '&page=' + encodeURIComponent(pageOrSlug);
            } else {
                url += '&slug=' + encodeURIComponent(pageOrSlug);
            }

            const res = await fetch(url);
            const data = await res.json();

            if (!data.success) {
                alert(data.error || 'Seite konnte nicht geladen werden.');
                return;
            }

            currentPageData = data;
            renderPage(data.page, data.prev, data.next, data.total_numerical, highlightTerm);

            let newUrl = data.page.page_num !== null 
                ? `buch.php?page=${data.page.page_num}` 
                : `buch.php?slug=${data.page.slug}`;
            if (highlightTerm) {
                newUrl += '&highlight=' + encodeURIComponent(highlightTerm);
            }
            window.history.replaceState({ slug: data.page.slug }, '', newUrl);

            // Aktive Markierung im TOC
            document.querySelectorAll('.page-item').forEach(el => el.classList.remove('active'));
            const activeToc = document.getElementById('toc-item-' + data.page.slug);
            if (activeToc) {
                activeToc.classList.add('active');
                activeToc.scrollIntoView({ block: 'nearest' });
            }

            // Aktive Markierung in den Suchergebnissen
            currentActiveSearchSlug = data.page.slug;
            document.querySelectorAll('.search-res-item').forEach(el => {
                el.classList.toggle('active', el.dataset.slug === data.page.slug);
            });

            // Scroll nach oben, außer wenn zu einem Suchbegriff gescrollt wird
            if (!highlightTerm) {
                document.getElementById('reader-scroll').scrollTop = 0;
            }

        } catch (e) {
            console.error(e);
            alert('Netzwerkfehler beim Laden der Seite.');
        } finally {
            showLoading(false);
        }
    }

    function renderPage(page, prev, next, totalNumerical, highlightTerm = null) {
        const pageContent = document.getElementById('page-content');
        pageContent.innerHTML = page.content_html;

        // Tabellen automatisch mobil-freundlich wrappen
        const tables = pageContent.querySelectorAll('table');
        tables.forEach(tbl => {
            if (!tbl.parentElement.classList.contains('table-responsive-wrapper')) {
                const wrap = document.createElement('div');
                wrap.className = 'table-responsive-wrapper';
                tbl.parentNode.insertBefore(wrap, tbl);
                wrap.appendChild(tbl);
            }
        });

        // Buchtitel / Kapitel im Kopf
        const rawTitle = page.title || 'Auguste Escoffier';
        const pageTitle = decodeHtmlEntities(rawTitle);
        document.getElementById('ribbon-chapter').textContent = pageTitle;

        const isNum = page.page_num !== null;
        const pageText = isNum ? `Seite ${page.page_num}` : page.title;
        document.getElementById('ribbon-page-indicator').textContent = pageText;
        document.getElementById('ribbon-footer-page').textContent = isNum ? page.page_num : '–';
        document.getElementById('input-page-num').value = isNum ? page.page_num : page.slug;
        document.getElementById('label-total-pages').textContent = totalNumerical || 765;

        // Mobile Top Header Texte
        document.getElementById('mobile-header-title').textContent = pageTitle;
        document.getElementById('mobile-header-subtitle').textContent = isNum ? `Seite ${page.page_num} von ${totalNumerical || 765}` : page.title;

        // Mobile Bottom Bar Pill
        document.getElementById('mob-pill-text').textContent = isNum ? `S. ${page.page_num}` : 'Register';

        // Slider Max & Value
        if (totalNumerical) {
            document.getElementById('jump-modal-max').textContent = totalNumerical;
            document.getElementById('jump-slider').max = totalNumerical;
            document.getElementById('jump-number-input').max = totalNumerical;
        }
        if (isNum) {
            document.getElementById('jump-slider').value = page.page_num;
            document.getElementById('jump-number-input').value = page.page_num;
            document.getElementById('jump-page-preview').textContent = page.page_num == 0 ? '0 (Inhalt)' : page.page_num;
        }

        // Edit Indicator
        document.getElementById('ribbon-edit-indicator').style.display = page.is_edited == 1 ? 'inline-flex' : 'none';

        // Editor Links (falls Buttons im HTML aktiv)
        const editUrl = `editor.php?slug=${encodeURIComponent(page.slug)}`;
        const btnEditCurrent = document.getElementById('btn-edit-current');
        if (btnEditCurrent) btnEditCurrent.href = editUrl;
        const sheetEditBtn = document.getElementById('sheet-edit-btn');
        if (sheetEditBtn) sheetEditBtn.href = editUrl;

        // Buttons Aktivierungs-Zustand
        document.getElementById('btn-prev-page').disabled = !prev;
        document.getElementById('btn-next-page').disabled = !next;
        document.getElementById('mob-btn-prev').disabled = !prev;
        document.getElementById('mob-btn-next').disabled = !next;
        document.getElementById('mob-btn-prev').style.opacity = prev ? '1' : '0.35';
        document.getElementById('mob-btn-next').style.opacity = next ? '1' : '0.35';

        document.getElementById('float-prev-btn').style.display = prev ? 'flex' : 'none';
        document.getElementById('float-next-btn').style.display = next ? 'flex' : 'none';

        // Interne Links abfangen
        const contentLinks = pageContent.querySelectorAll('a');
        contentLinks.forEach(a => {
            const href = a.getAttribute('href');
            if (href && (href.endsWith('.html') || isNumeric(href))) {
                a.onclick = (ev) => {
                    ev.preventDefault();
                    const targetSlug = href.replace(/\.html$/i, '').toLowerCase();
                    loadPage(targetSlug);
                };
            }
        });
        // Suchbegriff hervorheben & anspringen falls übergeben
        if (highlightTerm) {
            highlightSearchTerm(pageContent, highlightTerm);
        }

        // Inline-Rezeptbuttons hinter Rezeptnamen im Text einfügen
        attachInlineRecipeButtons(page);
    }

    function goToPrevPage() {
        if (currentPageData && currentPageData.prev) {
            loadPage(currentPageData.prev.slug);
        }
    }

    function goToNextPage() {
        if (currentPageData && currentPageData.next) {
            loadPage(currentPageData.next.slug);
        }
    }

    function jumpToEnteredPage() {
        const val = document.getElementById('input-page-num').value.trim();
        if (val) loadPage(val);
    }

    let currentSearchResults = [];
    let currentSearchSort = 'page';
    let currentSearchQuery = '';
    let currentActiveSearchSlug = '';

    function setSearchSort(sortMode) {
        currentSearchSort = sortMode;
        renderSearchResults();
    }

    function renderSearchResults() {
        const list = document.getElementById('search-results-list');
        list.innerHTML = '';

        if (!currentSearchResults || currentSearchResults.length === 0) return;

        // Sortieren
        const sorted = [...currentSearchResults].sort((a, b) => {
            if (currentSearchSort === 'page') {
                const pA = (a.page_num !== null && a.page_num !== undefined) ? Number(a.page_num) : 999999;
                const pB = (b.page_num !== null && b.page_num !== undefined) ? Number(b.page_num) : 999999;
                if (pA !== pB) return pA - pB;
                return (a.title || '').localeCompare(b.title || '', 'de');
            } else if (currentSearchSort === 'relevance') {
                const rA = a.rank !== undefined ? Number(a.rank) : 0;
                const rB = b.rank !== undefined ? Number(b.rank) : 0;
                return rA - rB;
            } else if (currentSearchSort === 'title') {
                return (a.title || '').localeCompare(b.title || '', 'de');
            }
            return 0;
        });

        // Header mit Anzahl und Sortier-Buttons
        const header = document.createElement('div');
        header.className = 'search-results-header';
        header.innerHTML = `
            <span class="search-results-count">${sorted.length} Treffer:</span>
            <div class="search-sort-group">
                <button class="search-sort-btn ${currentSearchSort === 'page' ? 'active' : ''}" onclick="setSearchSort('page')" title="Nach Buchseite sortieren">
                    <i class="fa-solid fa-arrow-down-1-9"></i> Seite
                </button>
                <button class="search-sort-btn ${currentSearchSort === 'relevance' ? 'active' : ''}" onclick="setSearchSort('relevance')" title="Nach Relevanz sortieren">
                    <i class="fa-solid fa-bullseye"></i> Relevanz
                </button>
                <button class="search-sort-btn ${currentSearchSort === 'title' ? 'active' : ''}" onclick="setSearchSort('title')" title="Alphabetisch sortieren">
                    <i class="fa-solid fa-arrow-down-a-z"></i> A–Z
                </button>
            </div>
        `;
        list.appendChild(header);

        sorted.forEach(item => {
            const div = document.createElement('div');
            const isActive = (currentActiveSearchSlug && currentActiveSearchSlug === item.slug) || 
                             (!currentActiveSearchSlug && currentPageData && currentPageData.page && currentPageData.page.slug === item.slug);
            div.className = 'search-res-item' + (isActive ? ' active' : '');
            div.dataset.slug = item.slug;
            div.id = 'search-res-' + item.slug;
            div.onclick = () => {
                currentActiveSearchSlug = item.slug;
                document.querySelectorAll('.search-res-item').forEach(el => el.classList.remove('active'));
                div.classList.add('active');
                loadPageAndCloseSidebar(item.slug, currentSearchQuery);
            };

            div.innerHTML = `
                <div class="search-res-header">
                    <span>${item.page_num !== null && item.page_num !== undefined ? 'Seite ' + item.page_num : 'Register'}</span>
                    <span class="search-res-active-badge"><i class="fa-solid fa-check"></i> Ausgewählt</span>
                </div>
                <div class="search-res-title">${escapeHtml(decodeHtmlEntities(item.title))}</div>
                <div class="search-res-snippet">${item.snippet}</div>
            `;
            list.appendChild(div);
        });
    }

    async function performSearch(query) {
        showLoading(true);
        switchSidebarTab('search');
        try {
            currentSearchQuery = query;
            const res = await fetch('api.php?action=search&q=' + encodeURIComponent(query));
            const data = await res.json();
            const list = document.getElementById('search-results-list');
            list.innerHTML = '';

            if (!data.success || !data.results || data.results.length === 0) {
                currentSearchResults = [];
                list.innerHTML = `<div style="padding: 20px 10px; color: #888; text-align: center;">Keine Treffer für "<strong>${escapeHtml(query)}</strong>"</div>`;
                return;
            }

            currentSearchResults = data.results;
            renderSearchResults();
        } catch (e) {
            console.error(e);
        } finally {
            showLoading(false);
        }
    }

    function clearSearch() {
        document.getElementById('search-input').value = '';
        document.getElementById('search-clear').style.display = 'none';
        switchSidebarTab('default');
    }

    function switchSidebarTab(tab) {
        const showSearch = (tab === 'search');
        const defaultMenu = document.getElementById('sidebar-menu-default');
        const searchContent = document.getElementById('sidebar-content-search');
        if (defaultMenu) defaultMenu.style.display = showSearch ? 'none' : 'block';
        if (searchContent) searchContent.style.display = showSearch ? 'block' : 'none';
    }

    // ========================================================
    // KULINARISCHE DATENBANK (REZEPTE, ZUTATEN, TECHNIKEN, UTENSILIEN)
    // ========================================================

    let currentCulinarySection = null;
    let allRecipesCache = null;
    let recipeSearchTimer = null;
    let ingSearchTimer = null;
    let techSearchTimer = null;
    let utSearchTimer = null;

    // Favoriten im LocalStorage verwalten
    function getFavorites() {
        try {
            const favs = localStorage.getItem('escoffier_fav_recipes');
            return favs ? JSON.parse(favs) : [];
        } catch(e) {
            return [];
        }
    }

    function isFavorite(id) {
        const favs = getFavorites();
        return favs.includes(Number(id));
    }

    function toggleFavoriteRecipe(id, event) {
        if (event) {
            event.stopPropagation();
        }
        id = Number(id);
        let favs = getFavorites();
        const idx = favs.indexOf(id);
        let isNowFav = false;
        if (idx > -1) {
            favs.splice(idx, 1);
        } else {
            favs.push(id);
            isNowFav = true;
        }
        try {
            localStorage.setItem('escoffier_fav_recipes', JSON.stringify(favs));
        } catch(e) {}

        // Sichtbare Sterne auf der Seite aktualisieren
        document.querySelectorAll(`.fav-toggle-${id}`).forEach(btn => {
            btn.classList.toggle('is-fav', isNowFav);
            btn.title = isNowFav ? 'Aus Favoriten entfernen' : 'Zu Favoriten hinzufügen';
            const icon = btn.querySelector('i');
            if (icon) {
                icon.className = isNowFav ? 'fa-solid fa-star' : 'fa-regular fa-star';
            }
        });

        if (currentCulinarySection === 'favoriten') {
            openFavoritesExplorer();
        }
    }

    // Vorbereitung für Explorer-Ansichten (Header, Navigation etc.)
    function prepareExplorerView(title, iconClass, activeMenuId) {
        if (window.innerWidth < 900) toggleSidebar(false);
        document.querySelectorAll('.page-item').forEach(el => el.classList.remove('active'));
        if (activeMenuId) {
            document.getElementById(activeMenuId)?.classList.add('active');
        }
        currentCulinarySection = activeMenuId ? activeMenuId.replace('menu-item-', '') : null;

        document.getElementById('ribbon-chapter').textContent = 'Escoffier Datenbank';
        document.getElementById('ribbon-page-indicator').textContent = title;
        document.getElementById('ribbon-footer-page').textContent = '–';
        document.getElementById('input-page-num').value = '';
        document.getElementById('mobile-header-title').textContent = title;
        document.getElementById('mobile-header-subtitle').textContent = 'Kulinarische Datenbank';
        document.getElementById('mob-pill-text').textContent = title;

        document.getElementById('btn-prev-page').disabled = true;
        document.getElementById('btn-next-page').disabled = true;
        document.getElementById('mob-btn-prev').disabled = true;
        document.getElementById('mob-btn-next').disabled = true;
        document.getElementById('mob-btn-prev').style.opacity = '0.35';
        document.getElementById('mob-btn-next').style.opacity = '0.35';
        document.getElementById('float-prev-btn').style.display = 'none';
        document.getElementById('float-next-btn').style.display = 'none';
        document.getElementById('reader-scroll').scrollTop = 0;
    }

    // Rezepte auf der aktuellen Buchseite erkennen & Inline-Button "Rezept" direkt hinter den Namen einfügen
    async function attachInlineRecipeButtons(page) {
        if (!page || (page.page_num === null && !page.slug)) return;
        const pageParam = page.page_num !== null ? page.page_num : page.slug;
        try {
            const res = await fetch('api.php?action=get_page_recipes&page_num=' + encodeURIComponent(pageParam));
            const data = await res.json();
            if (data.success && data.recipes && data.recipes.length > 0) {
                const pageContent = document.getElementById('page-content');
                if (!pageContent) return;

                // Vorherige Inline-Buttons entfernen
                pageContent.querySelectorAll('.inline-recipe-btn').forEach(b => b.remove());

                data.recipes.forEach(recipe => {
                    insertRecipeButton(pageContent, recipe);
                });
            }
        } catch(err) {
            console.error('Fehler beim Laden der Seitenrezepte:', err);
        }
    }

    function getRecipeCandidateTerms(title) {
        const list = [title];
        // Klammern abspalten: z. B. "Braune Grundsauce (Espagnole)" -> "Braune Grundsauce", "Espagnole"
        const mParen = title.match(/^([^(]+)\s*\(([^)]+)\)/);
        if (mParen) {
            list.push(mParen[1].trim());
            list.push(mParen[2].trim());
        }
        // Gedankenstriche abspalten
        if (title.includes('—') || title.includes('-')) {
            title.split(/[—\-]/).forEach(p => { if (p.trim().length > 3) list.push(p.trim()); });
        }
        // "oder" abspalten
        if (title.toLowerCase().includes(' oder ')) {
            title.split(/\s+oder\s+/i).forEach(p => { if (p.trim().length > 3) list.push(p.trim()); });
        }
        // Bekannte Bezeichnungen im Escoffier-Text
        if (title.includes('Béarnaise')) list.push('Sauce Béarnaise — Béarner Sauce', 'Sauce Béarnaise', 'Béarner Sauce', 'Béarnaise');
        if (title.includes('Hollandaise')) list.push('Sauce Hollandaise — Holländische Sauce', 'Sauce Hollandaise', 'Holländische Sauce', 'Hollandaise');
        if (title.includes('Béchamel')) list.push('Sauce Béchamel — Béchamelsauce', 'Sauce Béchamel', 'Béchamelsauce', 'Béchamel');
        if (title.includes('Espagnole') || title.includes('Braune Grundsauce')) list.push('Sauce Espagnole — Braune Grundsauce', 'Sauce Espagnole', 'Braune Grundsauce');
        if (title.includes('Kalbsfond')) list.push('Brauner Kalbsfond oder Kalbsjus', 'Brauner Kalbsfond', 'Kalbsjus', 'Brauner Fond');

        return [...new Set(list.filter(t => t && t.length >= 3))].sort((a, b) => b.length - a.length);
    }

    function insertRecipeButton(container, recipe) {
        if (container.querySelector(`.inline-recipe-btn[data-recipe-id="${recipe.id}"]`)) return;

        const btn = document.createElement('button');
        btn.className = 'inline-recipe-btn';
        btn.type = 'button';
        btn.dataset.recipeId = recipe.id;
        btn.title = `Rezept "${recipe.title}" ansehen`;
        btn.innerHTML = `<i class="fa-solid fa-utensils"></i> Rezept`;
        btn.onclick = function(e) {
            e.preventDefault();
            e.stopPropagation();
            openRecipeDetail(recipe.id);
        };

        const candidateTerms = getRecipeCandidateTerms(recipe.title);

        // Strategie 1: Zuerst in Überschriften und Fett-Tags (b, strong, h1..h4) suchen
        const headingElements = container.querySelectorAll('b, strong, h1, h2, h3, h4');
        for (const el of headingElements) {
            if (el.textContent.length > 250) continue;
            for (const term of candidateTerms) {
                const node = findTextNodeWithTerm(el, term);
                if (node) {
                    insertButtonAfterTermInTextNode(node, term, btn);
                    return;
                }
            }
        }

        // Strategie 2: Allgemeiner Text-Node Suchlauf im Container
        for (const term of candidateTerms) {
            const node = findTextNodeWithTerm(container, term);
            if (node) {
                insertButtonAfterTermInTextNode(node, term, btn);
                return;
            }
        }
    }

    function findTextNodeWithTerm(root, term) {
        const walker = document.createTreeWalker(root, NodeFilter.SHOW_TEXT, null, false);
        let node;
        const termLower = term.toLowerCase();
        while ((node = walker.nextNode())) {
            if (node.parentElement && node.parentElement.closest('.inline-recipe-btn, button, script, style')) {
                continue;
            }
            if (node.nodeValue.toLowerCase().includes(termLower)) {
                return node;
            }
        }
        return null;
    }

    function insertButtonAfterTermInTextNode(textNode, term, btn) {
        const val = textNode.nodeValue;
        const idx = val.toLowerCase().indexOf(term.toLowerCase());
        if (idx === -1) return;

        const afterNode = textNode.splitText(idx + term.length);
        afterNode.parentNode.insertBefore(btn, afterNode);
    }

    // 1. REZEPTE EXPLORER
    const CULINARY_CATEGORIES = [
        'Alle',
        'Saucen & Fonds',
        'Suppen & Kraftbrühen',
        'Vorgerichte (Hors-d\'oeuvre)',
        'Eierspeisen',
        'Fisch & Meeresfrüchte',
        'Fleischgerichte (Relevés & Entrées)',
        'Geflügelgerichte',
        'Wild & Federwild',
        'Braten & Rotisserie',
        'Salate',
        'Gemüse & Pilze',
        'Süßspeisen & Desserts',
        'Eisspeisen & Gefrorenes',
        'Savouries & Würzbissen',
        'Kompotte & Früchte'
    ];

    let currentRecipeRenderLimit = 60;
    let currentFilteredRecipes = [];
    let currentRecipeActiveCategory = 'Alle';

    async function openRecipesExplorer(params = {}) {
        prepareExplorerView('Rezepte', 'fa-solid fa-utensils', 'menu-item-rezepte');
        showLoading(true);
        currentRecipeRenderLimit = 60;
        try {
            const activeCat = params.category || 'Alle';
            currentRecipeActiveCategory = activeCat;

            let url = 'api.php?action=get_recipes';
            if (activeCat !== 'Alle') url += '&category=' + encodeURIComponent(activeCat);
            if (params.q) url += '&q=' + encodeURIComponent(params.q);
            if (params.ingredient_id) url += '&ingredient_id=' + encodeURIComponent(params.ingredient_id);
            if (params.technique_id) url += '&technique_id=' + encodeURIComponent(params.technique_id);
            if (params.utensil_id) url += '&utensil_id=' + encodeURIComponent(params.utensil_id);

            const res = await fetch(url);
            const data = await res.json();
            showLoading(false);

            const pageContent = document.getElementById('page-content');
            if (!pageContent) return;

            const recipes = (data.success && data.recipes) ? data.recipes : [];
            allRecipesCache = recipes;
            currentFilteredRecipes = recipes;

            const visibleRecipes = recipes.slice(0, currentRecipeRenderLimit);

            let html = `
                <div class="culinary-explorer">
                    <div class="culinary-hero">
                        <div>
                            <h1 class="culinary-hero-title">
                                <i class="fa-solid fa-utensils"></i> Auguste Escoffier Rezepte (${recipes.length.toLocaleString('de-DE')})
                            </h1>
                            <p class="culinary-hero-sub">Originale Rezepturen, Zutaten, Techniken und Utensilien aus dem Guide Culinaire</p>
                        </div>
                    </div>

                    <div class="culinary-filter-bar">
                        <input type="text" id="recipe-search-filter" class="culinary-search-input" placeholder="Rezept oder Zutat filtern..." value="${escapeHtml(params.q || '')}" oninput="debounceRecipeSearch(this.value)">

                        <div class="culinary-dropdown-wrap" id="recipe-cat-dropdown-wrap">
                            <button class="culinary-dropdown-btn" type="button" onclick="toggleCategoryDropdown(event)">
                                <span class="dropdown-label">
                                    <i class="fa-solid fa-layer-group"></i>
                                    <span id="dropdown-selected-text">${escapeHtml(activeCat)}</span>
                                </span>
                                <i class="fa-solid fa-chevron-down dropdown-arrow"></i>
                            </button>
                            <div class="culinary-dropdown-menu" id="recipe-category-dropdown">
                                ${CULINARY_CATEGORIES.map(c => `
                                    <div class="culinary-dropdown-item ${c === activeCat ? 'active' : ''}" data-cat="${escapeHtml(c)}" onclick="selectCategory(this.dataset.cat, event)">
                                        <span>${escapeHtml(c)}</span>
                                        ${c === activeCat ? '<i class="fa-solid fa-check"></i>' : ''}
                                    </div>
                                `).join('')}
                            </div>
                        </div>
                    </div>

                    ${recipes.length === 0 ? `
                        <div class="culinary-empty-state">
                            <i class="fa-solid fa-utensils"></i>
                            <h3>Keine Rezepte gefunden</h3>
                            <p>Es wurden keine Rezepte gefunden, die diesen Kriterien entsprechen.</p>
                        </div>
                    ` : `
                        <div class="culinary-grid" id="culinary-recipes-grid">
                            ${visibleRecipes.map(r => renderRecipeCardHtml(r)).join('')}
                        </div>
                        ${recipes.length > currentRecipeRenderLimit ? `
                            <div id="recipe-load-more-wrap" style="text-align:center; margin-top:28px;">
                                <button class="culinary-book-btn" onclick="loadMoreRecipes()">
                                    <i class="fa-solid fa-chevron-down"></i> Weitere Rezepte laden (${(recipes.length - currentRecipeRenderLimit).toLocaleString('de-DE')} übrig)
                                </button>
                            </div>
                        ` : ''}
                    `}
                </div>
            `;
            pageContent.innerHTML = html;
        } catch(err) {
            showLoading(false);
            console.error(err);
        }
    }

    function toggleCategoryDropdown(e) {
        if (e) e.stopPropagation();
        const wrap = document.getElementById('recipe-cat-dropdown-wrap');
        if (wrap) wrap.classList.toggle('open');
    }

    function selectCategory(cat, e) {
        if (e) e.stopPropagation();
        const wrap = document.getElementById('recipe-cat-dropdown-wrap');
        if (wrap) wrap.classList.remove('open');
        currentRecipeActiveCategory = cat;
        const qVal = document.getElementById('recipe-search-filter')?.value || '';
        openRecipesExplorer({ category: cat, q: qVal });
    }

    // Close category dropdown on outside click
    document.addEventListener('click', (e) => {
        const wrap = document.getElementById('recipe-cat-dropdown-wrap');
        if (wrap && !wrap.contains(e.target)) {
            wrap.classList.remove('open');
        }
    });

    function renderRecipeCardHtml(r) {
        const isFav = isFavorite(r.id);
        return `
            <div class="culinary-card" onclick="openRecipeDetail(${r.id})">
                <div class="culinary-card-header">
                    <div class="culinary-card-title">${escapeHtml(r.title)}</div>
                    <button class="fav-toggle-btn fav-toggle-${r.id} ${isFav ? 'is-fav' : ''}" onclick="toggleFavoriteRecipe(${r.id}, event)" title="${isFav ? 'Aus Favoriten entfernen' : 'Zu Favoriten hinzufügen'}">
                        <i class="${isFav ? 'fa-solid' : 'fa-regular'} fa-star"></i>
                    </button>
                </div>
                <div style="margin-bottom:8px; display:flex; gap:6px; flex-wrap:wrap;">
                    ${r.category ? `<span class="culinary-badge"><i class="fa-solid fa-tag"></i> ${escapeHtml(r.category)}</span>` : ''}
                    ${r.page_num ? `<span class="culinary-badge" style="background:rgba(139,38,53,0.1); color:var(--primary); border-color:rgba(139,38,53,0.3);" onclick="event.stopPropagation(); loadPage(${r.page_num});"><i class="fa-solid fa-book"></i> Seite ${r.page_num}</span>` : ''}
                </div>
                <div class="culinary-card-desc">
                    ${r.instructions ? escapeHtml(r.instructions.substring(0, 140)) + (r.instructions.length > 140 ? '...' : '') : ''}
                </div>
                <div class="culinary-card-meta">
                    <span><i class="fa-solid fa-carrot"></i> ${r.ingredient_count || 0} Zutaten</span>
                    <span><i class="fa-solid fa-fire-burner"></i> ${r.technique_count || 0} Techniken</span>
                    <span><i class="fa-solid fa-kitchen-set"></i> ${r.utensil_count || 0} Utensilien</span>
                </div>
            </div>
        `;
    }

    function loadMoreRecipes() {
        const grid = document.getElementById('culinary-recipes-grid');
        if (!grid || !currentFilteredRecipes) return;

        const nextBatch = currentFilteredRecipes.slice(currentRecipeRenderLimit, currentRecipeRenderLimit + 60);
        currentRecipeRenderLimit += 60;

        const fragment = document.createElement('div');
        fragment.innerHTML = nextBatch.map(r => renderRecipeCardHtml(r)).join('');
        while (fragment.firstChild) {
            grid.appendChild(fragment.firstChild);
        }

        const remaining = currentFilteredRecipes.length - currentRecipeRenderLimit;
        const btnWrap = document.getElementById('recipe-load-more-wrap');
        if (btnWrap) {
            if (remaining > 0) {
                btnWrap.querySelector('button').innerHTML = `<i class="fa-solid fa-chevron-down"></i> Weitere Rezepte laden (${remaining.toLocaleString('de-DE')} übrig)`;
            } else {
                btnWrap.remove();
            }
        }
    }

    function debounceRecipeSearch(q) {
        clearTimeout(recipeSearchTimer);
        recipeSearchTimer = setTimeout(() => {
            openRecipesExplorer({ category: currentRecipeActiveCategory, q: q.trim() });
        }, 300);
    }

    // REZEPT DETAILANSICHT
    async function openRecipeDetail(recipeId) {
        showLoading(true);
        try {
            const res = await fetch('api.php?action=get_recipe_detail&id=' + encodeURIComponent(recipeId));
            const data = await res.json();
            showLoading(false);

            if (!data.success || !data.recipe) {
                alert('Rezept konnte nicht geladen werden.');
                return;
            }

            const r = data.recipe;
            const ingredients = data.ingredients || [];
            const techniques = data.techniques || [];
            const utensils = data.utensils || [];
            const isFav = isFavorite(r.id);

            prepareExplorerView(r.title, 'fa-solid fa-utensils', 'menu-item-rezepte');

            const pageContent = document.getElementById('page-content');
            if (!pageContent) return;

            let html = `
                <div class="culinary-explorer">
                    <button class="culinary-detail-back-btn" onclick="openRecipesExplorer()">
                        <i class="fa-solid fa-arrow-left"></i> Zurück zur Rezeptübersicht
                    </button>

                    <div class="culinary-detail-container">
                        <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:14px; flex-wrap:wrap; margin-bottom:16px;">
                            <div>
                                <div style="display:flex; align-items:center; gap:10px;">
                                    <h1 style="font-family:var(--font-reader); font-size:1.65em; font-weight:700; color:var(--primary); margin:0;">${escapeHtml(r.title)}</h1>
                                    <button class="fav-toggle-btn fav-toggle-${r.id} ${isFav ? 'is-fav' : ''}" onclick="toggleFavoriteRecipe(${r.id}, event)" style="font-size:1.4rem;">
                                        <i class="${isFav ? 'fa-solid' : 'fa-regular'} fa-star"></i>
                                    </button>
                                </div>
                                <div style="display:flex; gap:8px; margin-top:8px; flex-wrap:wrap;">
                                    ${r.category ? `<span class="culinary-badge"><i class="fa-solid fa-tag"></i> ${escapeHtml(r.category)}</span>` : ''}
                                    ${r.page_num ? `<span class="culinary-badge" style="background:rgba(139,38,53,0.1); color:var(--primary); border-color:rgba(139,38,53,0.3);"><i class="fa-solid fa-book"></i> Seite ${r.page_num}</span>` : ''}
                                </div>
                            </div>

                            ${r.page_num ? `
                                <button class="culinary-book-btn" onclick="loadPage(${r.page_num})">
                                    <i class="fa-solid fa-book-open"></i> Im Buch auf Seite ${r.page_num} lesen
                                </button>
                            ` : ''}
                        </div>

                        <!-- ZUTATEN -->
                        <div class="culinary-section-heading">
                            <i class="fa-solid fa-carrot"></i> Zutaten & Mengen (${ingredients.length})
                        </div>
                        ${ingredients.length === 0 ? `<p style="color:var(--text-muted); font-size:0.9rem;">Keine Zutaten hinterlegt.</p>` : `
                            <div class="culinary-ingredients-list">
                                ${ingredients.map(ing => {
                                    const amountStr = [ing.amount, ing.unit].filter(Boolean).join(' ');
                                    return `
                                        <div class="culinary-ingredient-item" onclick="openIngredientDetail(${ing.id})">
                                            <div>
                                                <span style="font-weight:600; color:var(--text-page);">${escapeHtml(ing.name)}</span>
                                                ${ing.notes ? `<div style="font-size:0.75rem; color:var(--text-muted);">${escapeHtml(ing.notes)}</div>` : ''}
                                            </div>
                                            <span style="font-weight:600; color:var(--primary);">${escapeHtml(amountStr || '–')}</span>
                                        </div>
                                    `;
                                }).join('')}
                            </div>
                        `}

                        <!-- TECHNIKEN -->
                        <div class="culinary-section-heading" style="margin-top:24px;">
                            <i class="fa-solid fa-fire-burner"></i> Kochtechniken (${techniques.length})
                        </div>
                        ${techniques.length === 0 ? `<p style="color:var(--text-muted); font-size:0.9rem;">Keine Techniken hinterlegt.</p>` : `
                            <div class="culinary-tag-list">
                                ${techniques.map(t => `
                                    <div class="culinary-entity-chip" onclick="openTechniqueDetail(${t.id})">
                                        <i class="fa-solid fa-fire-burner"></i>
                                        <span>${escapeHtml(t.name)}</span>
                                        ${t.category ? `<span style="opacity:0.65; font-size:0.75rem;">(${escapeHtml(t.category)})</span>` : ''}
                                    </div>
                                `).join('')}
                            </div>
                        `}

                        <!-- UTENSILIEN -->
                        <div class="culinary-section-heading" style="margin-top:24px;">
                            <i class="fa-solid fa-kitchen-set"></i> Benötigte Küchenutensilien (${utensils.length})
                        </div>
                        ${utensils.length === 0 ? `<p style="color:var(--text-muted); font-size:0.9rem;">Keine Utensilien hinterlegt.</p>` : `
                            <div class="culinary-tag-list">
                                ${utensils.map(u => `
                                    <div class="culinary-entity-chip" onclick="openUtensilDetail(${u.id})">
                                        <i class="fa-solid fa-kitchen-set"></i>
                                        <span>${escapeHtml(u.name)}</span>
                                        ${u.category ? `<span style="opacity:0.65; font-size:0.75rem;">(${escapeHtml(u.category)})</span>` : ''}
                                    </div>
                                `).join('')}
                            </div>
                        `}

                        <!-- ZUBEREITUNG -->
                        <div class="culinary-section-heading" style="margin-top:28px;">
                            <i class="fa-solid fa-scroll"></i> Zubereitung / Anweisung
                        </div>
                        <div class="culinary-instructions-box">
                            ${escapeHtml(r.instructions || 'Keine Zubereitungsanweisung hinterlegt.')}
                        </div>
                    </div>
                </div>
            `;
            pageContent.innerHTML = html;
        } catch(err) {
            showLoading(false);
            console.error(err);
        }
    }

    // 2. FAVORITEN EXPLORER
    async function openFavoritesExplorer() {
        prepareExplorerView('Favoriten', 'fa-solid fa-star', 'menu-item-favoriten');
        const favIds = getFavorites();

        const pageContent = document.getElementById('page-content');
        if (!pageContent) return;

        if (favIds.length === 0) {
            pageContent.innerHTML = `
                <div class="culinary-explorer">
                    <div class="culinary-hero">
                        <div>
                            <h1 class="culinary-hero-title"><i class="fa-solid fa-star"></i> Meine Favoriten</h1>
                            <p class="culinary-hero-sub">Deine gespeicherten Lieblingsrezepte</p>
                        </div>
                    </div>
                    <div class="culinary-empty-state">
                        <i class="fa-regular fa-star"></i>
                        <h3>Noch keine Favoriten gespeichert</h3>
                        <p style="margin-bottom:20px;">Klicke bei einem Rezept auf das Stern-Symbol, um es hier für schnellen Zugriff zu speichern.</p>
                        <button class="culinary-book-btn" onclick="openRecipesExplorer()">
                            <i class="fa-solid fa-utensils"></i> Zu den Rezepten
                        </button>
                    </div>
                </div>
            `;
            return;
        }

        showLoading(true);
        try {
            const res = await fetch('api.php?action=get_recipes');
            const data = await res.json();
            showLoading(false);

            const all = (data.success && data.recipes) ? data.recipes : [];
            const favRecipes = all.filter(r => favIds.includes(Number(r.id)));

            let html = `
                <div class="culinary-explorer">
                    <div class="culinary-hero">
                        <div>
                            <h1 class="culinary-hero-title"><i class="fa-solid fa-star"></i> Meine Favoriten (${favRecipes.length})</h1>
                            <p class="culinary-hero-sub">Deine gespeicherten Lieblingsrezepte</p>
                        </div>
                    </div>

                    <div class="culinary-grid">
                        ${favRecipes.map(r => `
                            <div class="culinary-card" onclick="openRecipeDetail(${r.id})">
                                <div class="culinary-card-header">
                                    <div class="culinary-card-title">${escapeHtml(r.title)}</div>
                                    <button class="fav-toggle-btn fav-toggle-${r.id} is-fav" onclick="toggleFavoriteRecipe(${r.id}, event)" title="Aus Favoriten entfernen">
                                        <i class="fa-solid fa-star"></i>
                                    </button>
                                </div>
                                <div style="margin-bottom:8px; display:flex; gap:6px; flex-wrap:wrap;">
                                    ${r.category ? `<span class="culinary-badge"><i class="fa-solid fa-tag"></i> ${escapeHtml(r.category)}</span>` : ''}
                                    ${r.page_num ? `<span class="culinary-badge" style="background:rgba(139,38,53,0.1); color:var(--primary); border-color:rgba(139,38,53,0.3);" onclick="event.stopPropagation(); loadPage(${r.page_num});"><i class="fa-solid fa-book"></i> Seite ${r.page_num}</span>` : ''}
                                </div>
                                <div class="culinary-card-desc">
                                    ${r.instructions ? escapeHtml(r.instructions.substring(0, 140)) + (r.instructions.length > 140 ? '...' : '') : ''}
                                </div>
                                <div class="culinary-card-meta">
                                    <span><i class="fa-solid fa-carrot"></i> ${r.ingredient_count || 0} Zutaten</span>
                                    <span><i class="fa-solid fa-fire-burner"></i> ${r.technique_count || 0} Techniken</span>
                                    <span><i class="fa-solid fa-kitchen-set"></i> ${r.utensil_count || 0} Utensilien</span>
                                </div>
                            </div>
                        `).join('')}
                    </div>
                </div>
            `;
            pageContent.innerHTML = html;
        } catch(err) {
            showLoading(false);
            console.error(err);
        }
    }

    // 3. ZUTATEN EXPLORER
    async function openIngredientsExplorer(query = '') {
        prepareExplorerView('Zutaten', 'fa-solid fa-carrot', 'menu-item-zutaten');
        showLoading(true);
        try {
            let url = 'api.php?action=get_ingredients';
            if (query) url += '&q=' + encodeURIComponent(query);
            const res = await fetch(url);
            const data = await res.json();
            showLoading(false);

            const pageContent = document.getElementById('page-content');
            if (!pageContent) return;

            const ingredients = (data.success && data.ingredients) ? data.ingredients : [];

            let html = `
                <div class="culinary-explorer">
                    <div class="culinary-hero">
                        <div>
                            <h1 class="culinary-hero-title"><i class="fa-solid fa-carrot"></i> Zutatenlexikon</h1>
                            <p class="culinary-hero-sub">Alle verwendeten Zutaten und ihre Verknüpfung zu Rezepten, Techniken und Utensilien</p>
                        </div>
                    </div>

                    <div class="culinary-filter-bar">
                        <input type="text" class="culinary-search-input" placeholder="Zutat suchen..." value="${escapeHtml(query)}" oninput="debounceIngredientSearch(this.value)">
                    </div>

                    ${ingredients.length === 0 ? `
                        <div class="culinary-empty-state">
                            <i class="fa-solid fa-carrot"></i>
                            <h3>Keine Zutaten gefunden</h3>
                        </div>
                    ` : `
                        <div class="culinary-grid">
                            ${ingredients.map(ing => `
                                <div class="culinary-card" onclick="openIngredientDetail(${ing.id})">
                                    <div class="culinary-card-header">
                                        <div class="culinary-card-title">${escapeHtml(ing.name)}</div>
                                        ${ing.category ? `<span class="culinary-badge">${escapeHtml(ing.category)}</span>` : ''}
                                    </div>
                                    <div class="culinary-card-desc">
                                        ${ing.description ? escapeHtml(ing.description) : 'Zutat in Escoffiers klassischer Küche.'}
                                    </div>
                                    <div class="culinary-card-meta">
                                        <span><i class="fa-solid fa-utensils"></i> In ${ing.recipe_count || 0} Rezepten</span>
                                    </div>
                                </div>
                            `).join('')}
                        </div>
                    `}
                </div>
            `;
            pageContent.innerHTML = html;
        } catch(err) {
            showLoading(false);
            console.error(err);
        }
    }

    function debounceIngredientSearch(q) {
        clearTimeout(ingSearchTimer);
        ingSearchTimer = setTimeout(() => {
            openIngredientsExplorer(q.trim());
        }, 300);
    }

    // ZUTAT DETAILANSICHT
    async function openIngredientDetail(ingredientId) {
        showLoading(true);
        try {
            const res = await fetch('api.php?action=get_ingredient_detail&id=' + encodeURIComponent(ingredientId));
            const data = await res.json();
            showLoading(false);

            if (!data.success || !data.ingredient) {
                alert('Zutat konnte nicht geladen werden.');
                return;
            }

            const ing = data.ingredient;
            const recipes = data.recipes || [];
            const techniques = data.techniques || [];
            const utensils = data.utensils || [];

            prepareExplorerView(ing.name, 'fa-solid fa-carrot', 'menu-item-zutaten');

            const pageContent = document.getElementById('page-content');
            if (!pageContent) return;

            let html = `
                <div class="culinary-explorer">
                    <button class="culinary-detail-back-btn" onclick="openIngredientsExplorer()">
                        <i class="fa-solid fa-arrow-left"></i> Zurück zur Zutatenübersicht
                    </button>

                    <div class="culinary-detail-container">
                        <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:12px; margin-bottom:14px;">
                            <div>
                                <h1 style="font-family:var(--font-reader); font-size:1.65em; font-weight:700; color:var(--primary); margin:0;">${escapeHtml(ing.name)}</h1>
                                ${ing.category ? `<span class="culinary-badge" style="margin-top:8px;"><i class="fa-solid fa-tag"></i> ${escapeHtml(ing.category)}</span>` : ''}
                            </div>
                        </div>

                        ${ing.description ? `
                            <p style="color:var(--text-page); font-size:0.95rem; line-height:1.6; margin-bottom:20px;">
                                ${escapeHtml(ing.description)}
                            </p>
                        ` : ''}

                        <!-- REZEPTE MIT DIESER ZUTAT -->
                        <div class="culinary-section-heading">
                            <i class="fa-solid fa-utensils"></i> Rezepte mit dieser Zutat (${recipes.length})
                        </div>
                        ${recipes.length === 0 ? `<p style="color:var(--text-muted); font-size:0.9rem;">In keinen Rezepten verknüpft.</p>` : `
                            <div class="culinary-ingredients-list" style="margin-bottom:20px;">
                                ${recipes.map(r => {
                                    const amountStr = [r.amount, r.unit].filter(Boolean).join(' ');
                                    return `
                                        <div class="culinary-ingredient-item" onclick="openRecipeDetail(${r.id})">
                                            <div>
                                                <span style="font-weight:600; color:var(--primary);">${escapeHtml(r.title)}</span>
                                                ${r.page_num ? `<div style="font-size:0.75rem; color:var(--text-muted);"><i class="fa-solid fa-book"></i> Seite ${r.page_num}</div>` : ''}
                                            </div>
                                            <span style="font-weight:600; color:var(--text-page);">${escapeHtml(amountStr || '–')}</span>
                                        </div>
                                    `;
                                }).join('')}
                            </div>
                        `}

                        <!-- TECHNIKEN -->
                        <div class="culinary-section-heading">
                            <i class="fa-solid fa-fire-burner"></i> Verknüpfte Techniken (${techniques.length})
                        </div>
                        ${techniques.length === 0 ? `<p style="color:var(--text-muted); font-size:0.9rem;">Keine Techniken verknüpft.</p>` : `
                            <div class="culinary-tag-list" style="margin-bottom:20px;">
                                ${techniques.map(t => `
                                    <div class="culinary-entity-chip" onclick="openTechniqueDetail(${t.id})">
                                        <i class="fa-solid fa-fire-burner"></i>
                                        <span>${escapeHtml(t.name)}</span>
                                        ${t.category ? `<span style="opacity:0.65; font-size:0.75rem;">(${escapeHtml(t.category)})</span>` : ''}
                                    </div>
                                `).join('')}
                            </div>
                        `}

                        <!-- UTENSILIEN -->
                        <div class="culinary-section-heading">
                            <i class="fa-solid fa-kitchen-set"></i> Verknüpfte Utensilien (${utensils.length})
                        </div>
                        ${utensils.length === 0 ? `<p style="color:var(--text-muted); font-size:0.9rem;">Keine Utensilien verknüpft.</p>` : `
                            <div class="culinary-tag-list">
                                ${utensils.map(u => `
                                    <div class="culinary-entity-chip" onclick="openUtensilDetail(${u.id})">
                                        <i class="fa-solid fa-kitchen-set"></i>
                                        <span>${escapeHtml(u.name)}</span>
                                        ${u.category ? `<span style="opacity:0.65; font-size:0.75rem;">(${escapeHtml(u.category)})</span>` : ''}
                                    </div>
                                `).join('')}
                            </div>
                        `}
                    </div>
                </div>
            `;
            pageContent.innerHTML = html;
        } catch(err) {
            showLoading(false);
            console.error(err);
        }
    }

    // 4. TECHNIKEN EXPLORER
    async function openTechniquesExplorer(query = '') {
        prepareExplorerView('Techniken', 'fa-solid fa-fire-burner', 'menu-item-techniken');
        showLoading(true);
        try {
            let url = 'api.php?action=get_techniques';
            if (query) url += '&q=' + encodeURIComponent(query);
            const res = await fetch(url);
            const data = await res.json();
            showLoading(false);

            const pageContent = document.getElementById('page-content');
            if (!pageContent) return;

            const techniques = (data.success && data.techniques) ? data.techniques : [];

            let html = `
                <div class="culinary-explorer">
                    <div class="culinary-hero">
                        <div>
                            <h1 class="culinary-hero-title"><i class="fa-solid fa-fire-burner"></i> Kochtechniken</h1>
                            <p class="culinary-hero-sub">Klassische französische Koch- und Zubereitungsmethoden nach Escoffier</p>
                        </div>
                    </div>

                    <div class="culinary-filter-bar">
                        <input type="text" class="culinary-search-input" placeholder="Technik suchen..." value="${escapeHtml(query)}" oninput="debounceTechniqueSearch(this.value)">
                    </div>

                    ${techniques.length === 0 ? `
                        <div class="culinary-empty-state">
                            <i class="fa-solid fa-fire-burner"></i>
                            <h3>Keine Techniken gefunden</h3>
                        </div>
                    ` : `
                        <div class="culinary-grid">
                            ${techniques.map(t => `
                                <div class="culinary-card" onclick="openTechniqueDetail(${t.id})">
                                    <div class="culinary-card-header">
                                        <div class="culinary-card-title">${escapeHtml(t.name)}</div>
                                        ${t.category ? `<span class="culinary-badge">${escapeHtml(t.category)}</span>` : ''}
                                    </div>
                                    <div class="culinary-card-desc">
                                        ${t.description ? escapeHtml(t.description) : 'Klassische kulinarische Technik.'}
                                    </div>
                                    <div class="culinary-card-meta">
                                        <span><i class="fa-solid fa-utensils"></i> In ${t.recipe_count || 0} Rezepten</span>
                                    </div>
                                </div>
                            `).join('')}
                        </div>
                    `}
                </div>
            `;
            pageContent.innerHTML = html;
        } catch(err) {
            showLoading(false);
            console.error(err);
        }
    }

    function debounceTechniqueSearch(q) {
        clearTimeout(techSearchTimer);
        techSearchTimer = setTimeout(() => {
            openTechniquesExplorer(q.trim());
        }, 300);
    }

    // TECHNIK DETAILANSICHT
    async function openTechniqueDetail(techniqueId) {
        showLoading(true);
        try {
            const res = await fetch('api.php?action=get_technique_detail&id=' + encodeURIComponent(techniqueId));
            const data = await res.json();
            showLoading(false);

            if (!data.success || !data.technique) {
                alert('Technik konnte nicht geladen werden.');
                return;
            }

            const t = data.technique;
            const recipes = data.recipes || [];
            const ingredients = data.ingredients || [];
            const utensils = data.utensils || [];

            prepareExplorerView(t.name, 'fa-solid fa-fire-burner', 'menu-item-techniken');

            const pageContent = document.getElementById('page-content');
            if (!pageContent) return;

            let html = `
                <div class="culinary-explorer">
                    <button class="culinary-detail-back-btn" onclick="openTechniquesExplorer()">
                        <i class="fa-solid fa-arrow-left"></i> Zurück zur Technikenübersicht
                    </button>

                    <div class="culinary-detail-container">
                        <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:12px; margin-bottom:14px;">
                            <div>
                                <h1 style="font-family:var(--font-reader); font-size:1.65em; font-weight:700; color:var(--primary); margin:0;">${escapeHtml(t.name)}</h1>
                                ${t.category ? `<span class="culinary-badge" style="margin-top:8px;"><i class="fa-solid fa-tag"></i> ${escapeHtml(t.category)}</span>` : ''}
                            </div>
                        </div>

                        ${t.description ? `
                            <p style="color:var(--text-page); font-size:0.95rem; line-height:1.6; margin-bottom:20px;">
                                ${escapeHtml(t.description)}
                            </p>
                        ` : ''}

                        <!-- REZEPTE MIT DIESER TECHNIK -->
                        <div class="culinary-section-heading">
                            <i class="fa-solid fa-utensils"></i> Rezepte mit dieser Technik (${recipes.length})
                        </div>
                        ${recipes.length === 0 ? `<p style="color:var(--text-muted); font-size:0.9rem;">Bisher in keinen Rezepten hinterlegt.</p>` : `
                            <div class="culinary-ingredients-list" style="margin-bottom:20px;">
                                ${recipes.map(r => `
                                    <div class="culinary-ingredient-item" onclick="openRecipeDetail(${r.id})">
                                        <div>
                                            <span style="font-weight:600; color:var(--primary);">${escapeHtml(r.title)}</span>
                                            ${r.category ? `<div style="font-size:0.75rem; color:var(--text-muted);">${escapeHtml(r.category)}</div>` : ''}
                                        </div>
                                        ${r.page_num ? `<span style="font-size:0.8rem; color:var(--text-muted);"><i class="fa-solid fa-book"></i> S. ${r.page_num}</span>` : ''}
                                    </div>
                                `).join('')}
                            </div>
                        `}

                        <!-- ZUTATEN -->
                        <div class="culinary-section-heading">
                            <i class="fa-solid fa-carrot"></i> Zugehörige Zutaten (${ingredients.length})
                        </div>
                        ${ingredients.length === 0 ? `<p style="color:var(--text-muted); font-size:0.9rem;">Keine Zutaten verknüpft.</p>` : `
                            <div class="culinary-tag-list" style="margin-bottom:20px;">
                                ${ingredients.map(ing => `
                                    <div class="culinary-entity-chip" onclick="openIngredientDetail(${ing.id})">
                                        <i class="fa-solid fa-carrot"></i>
                                        <span>${escapeHtml(ing.name)}</span>
                                        ${ing.category ? `<span style="opacity:0.65; font-size:0.75rem;">(${escapeHtml(ing.category)})</span>` : ''}
                                    </div>
                                `).join('')}
                            </div>
                        `}

                        <!-- UTENSILIEN -->
                        <div class="culinary-section-heading">
                            <i class="fa-solid fa-kitchen-set"></i> Zugehörige Utensilien (${utensils.length})
                        </div>
                        ${utensils.length === 0 ? `<p style="color:var(--text-muted); font-size:0.9rem;">Keine Utensilien verknüpft.</p>` : `
                            <div class="culinary-tag-list">
                                ${utensils.map(u => `
                                    <div class="culinary-entity-chip" onclick="openUtensilDetail(${u.id})">
                                        <i class="fa-solid fa-kitchen-set"></i>
                                        <span>${escapeHtml(u.name)}</span>
                                        ${u.category ? `<span style="opacity:0.65; font-size:0.75rem;">(${escapeHtml(u.category)})</span>` : ''}
                                    </div>
                                `).join('')}
                            </div>
                        `}
                    </div>
                </div>
            `;
            pageContent.innerHTML = html;
        } catch(err) {
            showLoading(false);
            console.error(err);
        }
    }

    // 5. UTENSILIEN EXPLORER
    async function openUtensilsExplorer(query = '') {
        prepareExplorerView('Utensilien', 'fa-solid fa-kitchen-set', 'menu-item-utensilien');
        showLoading(true);
        try {
            let url = 'api.php?action=get_utensils';
            if (query) url += '&q=' + encodeURIComponent(query);
            const res = await fetch(url);
            const data = await res.json();
            showLoading(false);

            const pageContent = document.getElementById('page-content');
            if (!pageContent) return;

            const utensils = (data.success && data.utensils) ? data.utensils : [];

            let html = `
                <div class="culinary-explorer">
                    <div class="culinary-hero">
                        <div>
                            <h1 class="culinary-hero-title"><i class="fa-solid fa-kitchen-set"></i> Küchenutensilien</h1>
                            <p class="culinary-hero-sub">Klassisches Kochgeschirr und Werkzeuge der Escoffier-Küche</p>
                        </div>
                    </div>

                    <div class="culinary-filter-bar">
                        <input type="text" class="culinary-search-input" placeholder="Utensil suchen..." value="${escapeHtml(query)}" oninput="debounceUtensilSearch(this.value)">
                    </div>

                    ${utensils.length === 0 ? `
                        <div class="culinary-empty-state">
                            <i class="fa-solid fa-kitchen-set"></i>
                            <h3>Keine Utensilien gefunden</h3>
                        </div>
                    ` : `
                        <div class="culinary-grid">
                            ${utensils.map(u => `
                                <div class="culinary-card" onclick="openUtensilDetail(${u.id})">
                                    <div class="culinary-card-header">
                                        <div class="culinary-card-title">${escapeHtml(u.name)}</div>
                                        ${u.category ? `<span class="culinary-badge">${escapeHtml(u.category)}</span>` : ''}
                                    </div>
                                    <div class="culinary-card-desc">
                                        ${u.description ? escapeHtml(u.description) : 'Klassisches Küchengeschirr.'}
                                    </div>
                                    <div class="culinary-card-meta">
                                        <span><i class="fa-solid fa-utensils"></i> In ${u.recipe_count || 0} Rezepten</span>
                                    </div>
                                </div>
                            `).join('')}
                        </div>
                    `}
                </div>
            `;
            pageContent.innerHTML = html;
        } catch(err) {
            showLoading(false);
            console.error(err);
        }
    }

    function debounceUtensilSearch(q) {
        clearTimeout(utSearchTimer);
        utSearchTimer = setTimeout(() => {
            openUtensilsExplorer(q.trim());
        }, 300);
    }

    // UTENSIL DETAILANSICHT
    async function openUtensilDetail(utensilId) {
        showLoading(true);
        try {
            const res = await fetch('api.php?action=get_utensil_detail&id=' + encodeURIComponent(utensilId));
            const data = await res.json();
            showLoading(false);

            if (!data.success || !data.utensil) {
                alert('Utensil konnte nicht geladen werden.');
                return;
            }

            const u = data.utensil;
            const recipes = data.recipes || [];
            const ingredients = data.ingredients || [];
            const techniques = data.techniques || [];

            prepareExplorerView(u.name, 'fa-solid fa-kitchen-set', 'menu-item-utensilien');

            const pageContent = document.getElementById('page-content');
            if (!pageContent) return;

            let html = `
                <div class="culinary-explorer">
                    <button class="culinary-detail-back-btn" onclick="openUtensilsExplorer()">
                        <i class="fa-solid fa-arrow-left"></i> Zurück zur Utensilienübersicht
                    </button>

                    <div class="culinary-detail-container">
                        <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:12px; margin-bottom:14px;">
                            <div>
                                <h1 style="font-family:var(--font-reader); font-size:1.65em; font-weight:700; color:var(--primary); margin:0;">${escapeHtml(u.name)}</h1>
                                ${u.category ? `<span class="culinary-badge" style="margin-top:8px;"><i class="fa-solid fa-tag"></i> ${escapeHtml(u.category)}</span>` : ''}
                            </div>
                        </div>

                        ${u.description ? `
                            <p style="color:var(--text-page); font-size:0.95rem; line-height:1.6; margin-bottom:20px;">
                                ${escapeHtml(u.description)}
                            </p>
                        ` : ''}

                        <!-- REZEPTE MIT DIESEM UTENSIL -->
                        <div class="culinary-section-heading">
                            <i class="fa-solid fa-utensils"></i> Rezepte mit diesem Utensil (${recipes.length})
                        </div>
                        ${recipes.length === 0 ? `<p style="color:var(--text-muted); font-size:0.9rem;">Bisher in keinen Rezepten hinterlegt.</p>` : `
                            <div class="culinary-ingredients-list" style="margin-bottom:20px;">
                                ${recipes.map(r => `
                                    <div class="culinary-ingredient-item" onclick="openRecipeDetail(${r.id})">
                                        <div>
                                            <span style="font-weight:600; color:var(--primary);">${escapeHtml(r.title)}</span>
                                            ${r.category ? `<div style="font-size:0.75rem; color:var(--text-muted);">${escapeHtml(r.category)}</div>` : ''}
                                        </div>
                                        ${r.page_num ? `<span style="font-size:0.8rem; color:var(--text-muted);"><i class="fa-solid fa-book"></i> S. ${r.page_num}</span>` : ''}
                                    </div>
                                `).join('')}
                            </div>
                        `}

                        <!-- ZUTATEN -->
                        <div class="culinary-section-heading">
                            <i class="fa-solid fa-carrot"></i> Zugehörige Zutaten (${ingredients.length})
                        </div>
                        ${ingredients.length === 0 ? `<p style="color:var(--text-muted); font-size:0.9rem;">Keine Zutaten verknüpft.</p>` : `
                            <div class="culinary-tag-list" style="margin-bottom:20px;">
                                ${ingredients.map(ing => `
                                    <div class="culinary-entity-chip" onclick="openIngredientDetail(${ing.id})">
                                        <i class="fa-solid fa-carrot"></i>
                                        <span>${escapeHtml(ing.name)}</span>
                                        ${ing.category ? `<span style="opacity:0.65; font-size:0.75rem;">(${escapeHtml(ing.category)})</span>` : ''}
                                    </div>
                                `).join('')}
                            </div>
                        `}

                        <!-- TECHNIKEN -->
                        <div class="culinary-section-heading">
                            <i class="fa-solid fa-fire-burner"></i> Zugehörige Techniken (${techniques.length})
                        </div>
                        ${techniques.length === 0 ? `<p style="color:var(--text-muted); font-size:0.9rem;">Keine Techniken verknüpft.</p>` : `
                            <div class="culinary-tag-list">
                                ${techniques.map(t => `
                                    <div class="culinary-entity-chip" onclick="openTechniqueDetail(${t.id})">
                                        <i class="fa-solid fa-fire-burner"></i>
                                        <span>${escapeHtml(t.name)}</span>
                                        ${t.category ? `<span style="opacity:0.65; font-size:0.75rem;">(${escapeHtml(t.category)})</span>` : ''}
                                    </div>
                                `).join('')}
                            </div>
                        `}
                    </div>
                </div>
            `;
            pageContent.innerHTML = html;
        } catch(err) {
            showLoading(false);
            console.error(err);
        }
    }

    // Abwärtskompatibilität
    function openPlaceholderSection(title, iconClass) {
        if (title === 'Rezepte') openRecipesExplorer();
        else if (title === 'Favoriten') openFavoritesExplorer();
        else if (title === 'Zutaten') openIngredientsExplorer();
        else if (title === 'Techniken') openTechniquesExplorer();
        else if (title === 'Utensilien') openUtensilsExplorer();
        else openRecipesExplorer();
    }

    function loadRezepteSection() {
        openRecipesExplorer();
    }

    function changeFontSize(delta) {
        currentFontSize = Math.min(28, Math.max(10, currentFontSize + delta));
        document.documentElement.style.setProperty('--font-size', currentFontSize + 'px');
        document.getElementById('sheet-font-size-label').textContent = currentFontSize + ' px';
    }

    function toggleFontFamily() {
        const isSerif = document.body.classList.toggle('font-serif');
        updateFontButtons(isSerif);
        try {
            localStorage.setItem('escoffier_font', isSerif ? 'serif' : 'modern');
        } catch(e) {}
    }

    function setFontFamily(isSerif) {
        document.body.classList.toggle('font-serif', isSerif);
        updateFontButtons(isSerif);
        try {
            localStorage.setItem('escoffier_font', isSerif ? 'serif' : 'modern');
        } catch(e) {}
    }

    function updateFontButtons(isSerif) {
        const serifBtn = document.getElementById('font-serif-btn');
        const sansBtn = document.getElementById('font-sans-btn');
        if (serifBtn) serifBtn.classList.toggle('active', !!isSerif);
        if (sansBtn) sansBtn.classList.toggle('active', !isSerif);
    }

    function setTheme(theme) {
        currentTheme = theme;
        document.body.classList.remove('theme-warm', 'theme-white', 'theme-sepia', 'theme-dark');
        document.body.classList.add(theme);

        document.querySelectorAll('.theme-buttons-grid .theme-btn').forEach(b => b.classList.remove('active'));
        const activeBtn = document.getElementById(theme.replace('theme-', 'theme-btn-'));
        if (activeBtn) activeBtn.classList.add('active');
        try {
            localStorage.setItem('escoffier_theme', theme);
        } catch(e) {}
    }

    // Bottom Sheet (Einstellungen)
    function openBottomSheet() {
        document.getElementById('bottom-sheet').classList.add('open');
        document.getElementById('sidebar-backdrop').classList.add('show');
    }

    function closeBottomSheet() {
        document.getElementById('bottom-sheet').classList.remove('open');
        if (!document.getElementById('sidebar').classList.contains('open')) {
            document.getElementById('sidebar-backdrop').classList.remove('show');
        }
    }

    // Page Jump Modal
    function openPageJumpModal() {
        document.getElementById('page-jump-modal').classList.add('open');
    }

    function closePageJumpModal() {
        document.getElementById('page-jump-modal').classList.remove('open');
    }

    function updateJumpSlider(val) {
        document.getElementById('jump-page-preview').textContent = val == 0 ? '0 (Inhalt)' : val;
        document.getElementById('jump-number-input').value = val;
    }

    function confirmPageJump() {
        const targetPage = document.getElementById('jump-slider').value;
        closePageJumpModal();
        loadPage(targetPage);
    }

    function showLoading(show) {
        document.getElementById('loading-overlay').style.display = show ? 'flex' : 'none';
    }

    function isNumeric(str) {
        return !isNaN(str) && !isNaN(parseFloat(str));
    }

    function escapeHtml(text) {
        if (text === null || text === undefined) return '';
        return String(text)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }
</script>

</body>
</html>
