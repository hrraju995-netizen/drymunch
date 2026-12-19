<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Dry Munch Admin')</title>
    @php
        $navSettings = app(\App\Services\SiteSettingService::class)->get('header.navbar', []);
        $adminFavicon = $navSettings['favicon_url'] ?? '';
        $adminLogo = $navSettings['logo_url'] ?? '';
        $brandName = $navSettings['brand_name'] ?? 'Dry Munch';
        $currentUser = auth()->user();
    @endphp
    @if ($adminFavicon)
        <link rel="icon" href="{{ $adminFavicon }}">
    @endif
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg: #F6F5F0;
            --surface: #FFFFFF;
            --surface-soft: #FAF9F5;
            --border: #E5E0D5;
            --border-strong: #D1C9B9;
            --green: #122911;
            --green-hover: #1C3D1A;
            --green-soft: #EAF4EA;
            --amber: #8B5E2B;
            --amber-bright: #F5A623;
            --amber-soft: #FEF4DB;
            --blue-soft: #EFF6FF;
            --blue: #1D4ED8;
            --text: #181C17;
            --muted: #646B61;
            --danger: #B91C1C;
            --danger-soft: #FEF2F2;
            --shadow-sm: 0 1px 2px rgba(18, 41, 17, 0.04);
            --shadow-md: 0 6px 20px rgba(18, 41, 17, 0.06);
            --radius: 16px;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: "Plus Jakarta Sans", -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background: var(--bg);
            color: var(--text);
            line-height: 1.5;
            font-size: 14px;
            -webkit-font-smoothing: antialiased;
        }
        a { color: inherit; text-decoration: none; }
        button, input, select, textarea { font-family: inherit; }

        .shell { display: flex; min-height: 100vh; }

        /* Sidebar */
        .sidebar {
            width: 264px;
            background: linear-gradient(180deg, #10250F 0%, #152E14 100%);
            color: #FFFFFF;
            padding: 18px 14px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            flex-shrink: 0;
            position: sticky;
            top: 0;
            height: 100vh;
            overflow-y: auto;
            z-index: 40;
        }
        .sidebar::-webkit-scrollbar { width: 4px; }
        .sidebar::-webkit-scrollbar-thumb { background: rgba(255,255,255,0.18); border-radius: 4px; }
        .brand {
            display: flex;
            align-items: center;
            gap: 11px;
            padding: 4px 8px 16px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
            margin-bottom: 10px;
        }
        .brand-mark {
            width: 38px;
            height: 38px;
            border-radius: 10px;
            background: rgba(245, 166, 35, 0.16);
            border: 1px solid rgba(245, 166, 35, 0.35);
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            flex-shrink: 0;
            color: #F5A623;
            font-weight: 800;
            font-size: 15px;
        }
        .brand-mark img { width: 100%; height: 100%; object-fit: contain; background: #FFF; padding: 3px; }
        .brand-eyebrow {
            font-size: 9.5px;
            letter-spacing: 0.14em;
            text-transform: uppercase;
            color: #F5A623;
            font-weight: 800;
        }
        .brand-title {
            font-family: "Playfair Display", Georgia, serif;
            font-size: 18px;
            font-weight: 700;
            color: #FFF;
            line-height: 1.15;
        }
        .nav { display: flex; flex-direction: column; gap: 3px; }
        .nav-group {
            font-size: 10px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.11em;
            color: rgba(255,255,255,0.44);
            padding: 13px 10px 4px;
        }
        .nav a {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 9px 11px;
            border-radius: 10px;
            font-size: 13px;
            font-weight: 600;
            color: #D7E1D7;
            transition: all 0.15s ease;
        }
        .nav a svg { width: 16px; height: 16px; flex-shrink: 0; opacity: 0.85; }
        .nav a:hover { background: rgba(255,255,255,0.1); color: #FFF; }
        .nav a.active {
            background: #F5A623;
            color: #122911;
            font-weight: 800;
            box-shadow: 0 3px 10px rgba(245, 166, 35, 0.28);
        }
        .nav a.active svg { opacity: 1; }
        .sidebar-footer {
            margin-top: 16px;
            padding-top: 14px;
            border-top: 1px solid rgba(255,255,255,0.1);
            display: flex;
            flex-direction: column;
            gap: 8px;
        }
        .store-link {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            padding: 9px 12px;
            border-radius: 10px;
            background: rgba(255,255,255,0.11);
            font-size: 12.5px;
            font-weight: 700;
            color: #FFF;
            transition: background 0.15s;
        }
        .store-link:hover { background: rgba(255,255,255,0.18); }
        .logout-btn {
            width: 100%;
            padding: 8px 12px;
            border-radius: 10px;
            border: 1px solid rgba(255,255,255,0.2);
            background: transparent;
            color: #FECACA;
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
        }
        .logout-btn:hover { background: rgba(185, 28, 28, 0.25); }

        /* Main Area */
        .main-wrap { flex: 1; min-width: 0; display: flex; flex-direction: column; }
        .topbar {
            position: sticky;
            top: 0;
            z-index: 30;
            background: rgba(246, 245, 240, 0.92);
            backdrop-filter: blur(10px);
            border-bottom: 1px solid var(--border);
            padding: 14px 28px;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }
        .topbar-left { display: flex; align-items: center; gap: 12px; min-width: 0; }
        .mobile-menu-btn {
            display: none;
            width: 38px;
            height: 38px;
            border-radius: 10px;
            border: 1px solid var(--border);
            background: var(--surface);
            color: var(--green);
            align-items: center;
            justify-content: center;
            cursor: pointer;
        }
        .page-title {
            font-family: "Playfair Display", Georgia, serif;
            font-size: 22px;
            font-weight: 700;
            color: var(--green);
            line-height: 1.2;
        }
        .page-sub { font-size: 12.5px; color: var(--muted); margin-top: 2px; }
        .topbar-right { display: flex; flex-wrap: wrap; align-items: center; gap: 10px; }
        .user-pill {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: var(--surface);
            border: 1px solid var(--border);
            padding: 5px 12px 5px 6px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 600;
            color: var(--green);
            box-shadow: var(--shadow-sm);
        }
        .user-avatar {
            width: 26px;
            height: 26px;
            border-radius: 999px;
            background: var(--green);
            color: #FFF;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 11px;
            font-weight: 800;
        }
        .role-chip {
            background: var(--amber-soft);
            color: #8A5A14;
            padding: 2px 8px;
            border-radius: 999px;
            font-size: 10.5px;
            font-weight: 800;
        }
        .main { flex: 1; padding: 24px 28px 40px; max-width: 1440px; width: 100%; }

        /* Alerts */
        .alert {
            padding: 12px 16px;
            border-radius: 12px;
            font-size: 13px;
            font-weight: 600;
            margin-bottom: 18px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .alert-success { background: var(--green-soft); color: #16401B; border: 1px solid #BFE0C1; }
        .alert-error { background: var(--danger-soft); color: var(--danger); border: 1px solid #FECACA; }

        /* Layout Grids & Cards */
        .grid { display: grid; gap: 16px; }
        .grid-kpi { grid-template-columns: repeat(auto-fit, minmax(195px, 1fr)); margin-bottom: 20px; }
        .grid-2 { grid-template-columns: repeat(auto-fit, minmax(340px, 1fr)); }
        .grid-studio { display: grid; grid-template-columns: minmax(0, 1.65fr) minmax(300px, 1fr); gap: 20px; align-items: start; }
        .card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 20px 22px;
            margin-bottom: 18px;
            box-shadow: var(--shadow-sm);
        }
        .card-header {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            margin-bottom: 14px;
            padding-bottom: 12px;
            border-bottom: 1px solid #F3F0E8;
        }
        .card h2 { font-size: 15.5px; font-weight: 800; color: var(--green); margin-bottom: 12px; }
        .card-header h2 { margin-bottom: 0; }
        .kpi-card { position: relative; overflow: hidden; margin-bottom: 0; }
        .kpi-label { font-size: 11px; text-transform: uppercase; letter-spacing: 0.08em; color: var(--muted); font-weight: 800; }
        .kpi-val { font-size: 25px; font-weight: 800; color: var(--green); margin-top: 6px; letter-spacing: -0.02em; }
        .kpi-hint { font-size: 11.5px; color: var(--muted); margin-top: 3px; }

        /* Tables */
        .table-wrap { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; font-size: 13px; }
        th, td { text-align: left; padding: 12px 12px; border-bottom: 1px solid #F2EFE7; vertical-align: middle; }
        th {
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 0.07em;
            color: var(--muted);
            font-weight: 800;
            background: #FAF9F5;
        }
        tbody tr:hover { background: #FCFBF8; }

        /* Badges */
        .badge {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 3px 9px;
            border-radius: 999px;
            font-size: 11px;
            font-weight: 700;
            text-transform: capitalize;
        }
        .badge-green { background: var(--green-soft); color: #1A471E; }
        .badge-amber { background: var(--amber-soft); color: #8A5A14; }
        .badge-red { background: var(--danger-soft); color: var(--danger); }
        .badge-blue { background: var(--blue-soft); color: var(--blue); }
        .badge-gray { background: #F1EFE9; color: #4E544C; }

        /* Forms & Controls */
        input[type="text"], input[type="email"], input[type="password"], input[type="number"], input[type="url"], input[type="date"], input[type="tel"], select, textarea {
            width: 100%;
            padding: 9px 12px;
            border-radius: 10px;
            border: 1px solid var(--border-strong);
            background: var(--surface-soft);
            font-size: 13.5px;
            color: var(--text);
            transition: border-color 0.15s, box-shadow 0.15s, background 0.15s;
        }
        input:focus, select:focus, textarea:focus {
            outline: none;
            border-color: var(--green);
            background: #FFF;
            box-shadow: 0 0 0 3px rgba(18, 41, 17, 0.08);
        }
        input[type="color"] {
            width: 44px;
            height: 36px;
            padding: 2px;
            border-radius: 8px;
            border: 1px solid var(--border-strong);
            background: #FFF;
            cursor: pointer;
        }
        label.field { display: block; font-size: 12px; font-weight: 700; color: var(--green); margin-bottom: 5px; }
        .help-text { font-size: 11.5px; color: var(--muted); margin-top: 4px; }
        .form-row { display: grid; grid-template-columns: repeat(auto-fit, minmax(185px, 1fr)); gap: 14px; margin-bottom: 14px; }
        .inline-form { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; }

        /* Buttons */
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            padding: 9px 15px;
            border-radius: 10px;
            border: 1px solid transparent;
            font-size: 12.5px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.15s ease;
            white-space: nowrap;
        }
        .btn-primary { background: var(--green); color: #FFF; }
        .btn-primary:hover { background: var(--green-hover); }
        .btn-amber { background: #F5A623; color: #122911; }
        .btn-amber:hover { background: #E39618; }
        .btn-outline { background: #FFF; border-color: var(--border-strong); color: var(--green); }
        .btn-outline:hover { background: #FAF9F5; border-color: var(--green); }
        .btn-danger { background: var(--danger-soft); color: var(--danger); border-color: #FECACA; }
        .btn-danger:hover { background: #FEE2E2; }
        .btn-sm { padding: 6px 11px; font-size: 11.5px; border-radius: 8px; }
        .btn-lg { padding: 11px 20px; font-size: 13.5px; }

        /* Toggle Switch */
        .dm-toggle {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            cursor: pointer;
            user-select: none;
            font-size: 13px;
            font-weight: 600;
            color: var(--text);
        }
        .dm-toggle input { position: absolute; opacity: 0; width: 0; height: 0; }
        .dm-toggle-track {
            width: 42px;
            height: 24px;
            border-radius: 999px;
            background: #D5D0C3;
            position: relative;
            transition: background 0.18s;
            flex-shrink: 0;
        }
        .dm-toggle-track::after {
            content: "";
            position: absolute;
            top: 3px;
            left: 3px;
            width: 18px;
            height: 18px;
            border-radius: 50%;
            background: #FFF;
            box-shadow: 0 1px 3px rgba(0,0,0,0.2);
            transition: transform 0.18s;
        }
        .dm-toggle input:checked + .dm-toggle-track { background: var(--green); }
        .dm-toggle input:checked + .dm-toggle-track::after { transform: translateX(18px); }

        /* Drag & Drop Image Uploader */
        .dm-dropzone {
            position: relative;
            border: 2px dashed var(--border-strong);
            border-radius: 14px;
            background: #FAF9F5;
            padding: 16px;
            display: flex;
            align-items: center;
            gap: 14px;
            cursor: pointer;
            transition: all 0.15s ease;
        }
        .dm-dropzone:hover, .dm-dropzone.is-dragover {
            border-color: var(--green);
            background: #F1F6F1;
        }
        .dm-dropzone input[type="file"] {
            position: absolute;
            inset: 0;
            opacity: 0;
            cursor: pointer;
            width: 100%;
            height: 100%;
        }
        .dm-dropzone-preview {
            width: 64px;
            height: 64px;
            border-radius: 12px;
            border: 1px solid var(--border);
            background: #FFF;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            flex-shrink: 0;
            color: var(--muted);
            font-size: 11px;
            font-weight: 700;
        }
        .dm-dropzone-preview img { width: 100%; height: 100%; object-fit: cover; }
        .dm-dropzone-meta strong { display: block; font-size: 13px; color: var(--green); }
        .dm-dropzone-meta span { display: block; font-size: 11.5px; color: var(--muted); margin-top: 2px; }

        /* Tabs */
        .dm-tabs {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-bottom: 18px;
            background: #ECE8DD;
            padding: 5px;
            border-radius: 13px;
            width: fit-content;
            max-width: 100%;
        }
        .dm-tab-btn {
            border: none;
            background: transparent;
            color: #4D554B;
            font-size: 12.5px;
            font-weight: 700;
            padding: 8px 15px;
            border-radius: 9px;
            cursor: pointer;
            transition: all 0.15s;
            white-space: nowrap;
            flex-shrink: 0;
        }
        @media (max-width: 760px) {
            .dm-tabs {
                flex-wrap: nowrap;
                overflow-x: auto;
                width: 100%;
                scrollbar-width: none;
            }
            .dm-tabs::-webkit-scrollbar { display: none; }
        }
        .dm-tab-btn.active {
            background: #FFF;
            color: var(--green);
            box-shadow: var(--shadow-sm);
        }
        .dm-tab-panel { display: none; }
        .dm-tab-panel.active { display: block; }

        /* Modal */
        .dm-modal-backdrop {
            position: fixed;
            inset: 0;
            background: rgba(16, 37, 15, 0.52);
            backdrop-filter: blur(3px);
            z-index: 80;
            display: none;
            align-items: center;
            justify-content: center;
            padding: 18px;
        }
        .dm-modal-backdrop.open { display: flex; }
        .dm-modal {
            width: 100%;
            max-width: 620px;
            max-height: 90vh;
            overflow-y: auto;
            background: #FFF;
            border-radius: 20px;
            border: 1px solid var(--border);
            box-shadow: 0 24px 48px rgba(0, 0, 0, 0.22);
            padding: 22px 24px;
        }
        .dm-modal-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding-bottom: 12px;
            margin-bottom: 16px;
            border-bottom: 1px solid #EFECE3;
        }
        .dm-modal-head h3 { font-size: 17px; font-weight: 800; color: var(--green); }
        .dm-modal-close {
            width: 32px;
            height: 32px;
            border-radius: 999px;
            border: 1px solid var(--border);
            background: #FAF9F5;
            color: var(--text);
            font-size: 16px;
            cursor: pointer;
        }

        /* Collapsible Details */
        details.dm-collapse {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            margin-bottom: 16px;
            box-shadow: var(--shadow-sm);
        }
        details.dm-collapse summary {
            list-style: none;
            cursor: pointer;
            padding: 15px 20px;
            font-size: 14px;
            font-weight: 800;
            color: var(--green);
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        details.dm-collapse summary::-webkit-details-marker { display: none; }
        details.dm-collapse .dm-collapse-body {
            padding: 4px 20px 18px;
            border-top: 1px solid #F3F0E8;
        }

        .pagination { display: flex; gap: 8px; margin-top: 14px; font-size: 12.5px; }
        .sidebar-backdrop { display: none; }

        /* Notifications Bell & Popover */
        .dm-notif-wrap { position: relative; }
        .dm-notif-btn {
            position: relative;
            width: 38px;
            height: 38px;
            border-radius: 999px;
            border: 1px solid var(--border);
            background: var(--surface);
            color: var(--green);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            box-shadow: var(--shadow-sm);
            transition: all 0.15s;
        }
        .dm-notif-btn:hover { border-color: var(--green); background: #FAF9F5; }
        .dm-notif-badge {
            position: absolute;
            top: -4px;
            right: -4px;
            min-width: 18px;
            height: 18px;
            padding: 0 5px;
            border-radius: 999px;
            background: #DC2626;
            color: #FFF;
            font-size: 10px;
            font-weight: 800;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border: 2px solid #F6F5F0;
        }
        .dm-notif-badge.is-pending { background: #D97706; }
        .dm-notif-menu {
            position: fixed;
            top: 64px;
            left: 12px;
            width: 380px;
            max-width: calc(100vw - 24px);
            max-height: calc(100vh - 84px);
            background: #FFF;
            border: 1px solid var(--border);
            border-radius: 16px;
            box-shadow: 0 20px 44px rgba(18, 41, 17, 0.16);
            z-index: 90;
            display: none;
            flex-direction: column;
            overflow: hidden;
        }
        .dm-notif-menu.open { display: flex; }
        @media (max-width: 520px) {
            .dm-notif-menu {
                left: 12px !important;
                right: 12px !important;
                width: auto !important;
                max-width: none;
            }
        }
        .dm-notif-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 12px 15px;
            border-bottom: 1px solid #EFECE3;
            background: #FAF9F5;
        }
        .dm-notif-list { max-height: 360px; overflow-y: auto; }
        .dm-notif-item {
            display: flex;
            align-items: center;
            gap: 11px;
            padding: 11px 15px;
            border-bottom: 1px solid #F4F1E9;
            transition: background 0.12s;
        }
        .dm-notif-item:hover { background: #FAF9F5; }
        .dm-notif-item.unread { background: #FFFBEB; }
        .dm-notif-thumb {
            width: 44px;
            height: 44px;
            border-radius: 10px;
            object-fit: cover;
            border: 1px solid var(--border);
            background: #FAF9F5;
            flex-shrink: 0;
        }
        .dm-notif-foot {
            padding: 10px 15px;
            background: #FAF9F5;
            border-top: 1px solid #EFECE3;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 12px;
            font-weight: 700;
            color: var(--green);
        }

        /* Bulk Selection & Sticky Action Bar */
        tr.dm-selected { background: #F2F7F1 !important; }
        input[type="checkbox"].dm-chk {
            width: 16px;
            height: 16px;
            accent-color: var(--green);
            cursor: pointer;
        }
        .dm-bulk-bar {
            position: sticky;
            bottom: 14px;
            z-index: 45;
            display: none;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            background: #122911;
            color: #FFF;
            padding: 12px 18px;
            border-radius: 16px;
            margin-top: 14px;
            box-shadow: 0 14px 34px rgba(18, 41, 17, 0.28);
            border: 1px solid rgba(245, 166, 35, 0.35);
        }
        .dm-bulk-bar.visible { display: flex; }
        .dm-bulk-bar select {
            background: #1C3D1A;
            color: #FFF;
            border-color: rgba(255,255,255,0.22);
            width: auto;
            padding: 6px 10px;
            font-size: 12px;
        }

        /* In-Admin Live Preview Modal */
        .dm-preview-backdrop {
            position: fixed;
            inset: 0;
            background: rgba(12, 26, 11, 0.72);
            backdrop-filter: blur(4px);
            z-index: 95;
            display: none;
            flex-direction: column;
            padding: 14px;
        }
        .dm-preview-backdrop.open { display: flex; }
        .dm-preview-bar {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            background: #122911;
            color: #FFF;
            padding: 10px 16px;
            border-radius: 14px 14px 0 0;
            border-bottom: 1px solid rgba(255,255,255,0.12);
        }
        .dm-preview-stage {
            flex: 1;
            background: #232A22;
            border-radius: 0 0 14px 14px;
            display: flex;
            align-items: stretch;
            justify-content: center;
            overflow: auto;
            padding: 12px;
        }
        .dm-preview-frame {
            width: 100%;
            height: 100%;
            background: #FFF;
            border: none;
            border-radius: 10px;
            box-shadow: 0 18px 40px rgba(0,0,0,0.45);
            transition: width 0.2s ease;
        }

        .dm-toast-alert {
            position: fixed;
            top: 76px;
            right: 24px;
            z-index: 96;
            background: #122911;
            color: #FFF;
            border: 1px solid #F5A623;
            border-radius: 14px;
            padding: 12px 16px;
            font-size: 13px;
            font-weight: 700;
            box-shadow: 0 14px 32px rgba(0,0,0,0.22);
            display: none;
            align-items: center;
            gap: 10px;
        }
        .dm-toast-alert.open { display: flex; }

        @media (max-width: 980px) {
            .grid-studio { grid-template-columns: 1fr; }
        }
        @media (max-width: 860px) {
            .sidebar {
                position: fixed;
                left: 0;
                top: 0;
                bottom: 0;
                transform: translateX(-100%);
                transition: transform 0.22s ease;
            }
            .sidebar.open { transform: translateX(0); }
            .sidebar-backdrop.open {
                display: block;
                position: fixed;
                inset: 0;
                background: rgba(0,0,0,0.45);
                z-index: 35;
            }
            .mobile-menu-btn { display: inline-flex; }
            .topbar { padding: 12px 16px; }
            .main { padding: 16px 16px 32px; }
        }
    </style>
    @stack('styles')
</head>
<body>
<div class="shell">
    <div id="dmSidebarBackdrop" class="sidebar-backdrop" onclick="dmToggleSidebar(false)"></div>
    <aside id="dmSidebar" class="sidebar">
        <div>
            <div class="brand">
                <div class="brand-mark">
                    @if ($adminLogo)
                        <img src="{{ $adminLogo }}" alt="{{ $brandName }}">
                    @else
                        DM
                    @endif
                </div>
                <div>
                    <div class="brand-eyebrow">{{ $brandName }} Control</div>
                    <div class="brand-title">Admin Studio</div>
                </div>
            </div>

            <nav class="nav">
                <div class="nav-group">Overview</div>
                <a href="{{ route('admin.dashboard') }}" class="{{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/></svg>
                    <span>Dashboard</span>
                </a>

                @if ($currentUser->hasAdminPermission('products.manage') || $currentUser->hasAdminPermission('taxonomy.manage'))
                    <div class="nav-group">Catalog</div>
                @endif
                @if ($currentUser->hasAdminPermission('products.manage'))
                    <a href="{{ route('admin.products') }}" class="{{ request()->routeIs('admin.products*') ? 'active' : '' }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/><polyline points="3.27 6.96 12 12.01 20.73 6.96"/><line x1="12" y1="22.08" x2="12" y2="12"/></svg>
                        <span>Products &amp; Stock</span>
                    </a>
                @endif
                @if ($currentUser->hasAdminPermission('taxonomy.manage'))
                    <a href="{{ route('admin.categories') }}" class="{{ request()->routeIs('admin.categories*') ? 'active' : '' }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z"/></svg>
                        <span>Categories &amp; Sub</span>
                    </a>
                    <a href="{{ route('admin.brands') }}" class="{{ request()->routeIs('admin.brands*') ? 'active' : '' }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"/><line x1="7" y1="7" x2="7.01" y2="7"/></svg>
                        <span>Brands &amp; Origins</span>
                    </a>
                @endif

                @if ($currentUser->hasAdminPermission('orders.manage') || $currentUser->hasAdminPermission('customers.manage') || $currentUser->hasAdminPermission('promotions.manage') || $currentUser->hasAdminPermission('marketing.manage'))
                    <div class="nav-group">Sales &amp; CRM</div>
                @endif
                @if ($currentUser->hasAdminPermission('orders.manage'))
                    <a href="{{ route('admin.orders') }}" class="{{ request()->routeIs('admin.orders*') ? 'active' : '' }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="1" y="3" width="15" height="13" rx="2"/><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></svg>
                        <span>Orders &amp; Invoices</span>
                    </a>
                @endif
                @if ($currentUser->hasAdminPermission('customers.manage'))
                    <a href="{{ route('admin.customers') }}" class="{{ request()->routeIs('admin.customers*') ? 'active' : '' }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                        <span>Customers Directory</span>
                    </a>
                @endif
                @if ($currentUser->hasAdminPermission('promotions.manage'))
                    <a href="{{ route('admin.vouchers') }}" class="{{ request()->routeIs('admin.vouchers*') ? 'active' : '' }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 12v6a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2v-6"/><path d="M4 8h16v4H4z"/><path d="M12 20V8"/></svg>
                        <span>Vouchers</span>
                    </a>
                    <a href="{{ route('admin.reviews') }}" class="{{ request()->routeIs('admin.reviews*') ? 'active' : '' }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
                        <span>Reviews</span>
                    </a>
                @endif
                @if ($currentUser->hasAdminPermission('marketing.manage'))
                    <a href="{{ route('admin.reports') }}" class="{{ request()->routeIs('admin.reports*') ? 'active' : '' }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>
                        <span>Reports &amp; CSV</span>
                    </a>
                @endif

                @if ($currentUser->hasAdminPermission('appearance.manage') || $currentUser->hasAdminPermission('pages.manage'))
                    <div class="nav-group">Design &amp; Content</div>
                @endif
                @if ($currentUser->hasAdminPermission('appearance.manage'))
                    <a href="{{ route('admin.appearance.header_footer') }}" class="{{ request()->routeIs('admin.appearance.header_footer*') ? 'active' : '' }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2"/><line x1="3" y1="9" x2="21" y2="9"/></svg>
                        <span>Logo, Favicon &amp; Menu</span>
                    </a>
                    <a href="{{ route('admin.appearance.theme') }}" class="{{ request()->routeIs('admin.appearance.theme*') ? 'active' : '' }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="13.5" cy="6.5" r="2.5"/><circle cx="19" cy="13" r="2"/><circle cx="6.5" cy="12.5" r="2.5"/><path d="M12 22c5.523 0 10-4.477 10-10S17.523 2 12 2 2 6.477 2 12c0 2.5 1.5 3.5 3 3.5h1.5a1.5 1.5 0 0 1 1.5 1.5c0 2 1.5 5 4 5z"/></svg>
                        <span>Theme Colors &amp; Fonts</span>
                    </a>
                    <a href="{{ route('admin.appearance.sections') }}" class="{{ request()->routeIs('admin.appearance.sections*') ? 'active' : '' }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="6" rx="1"/><rect x="3" y="14" width="18" height="6" rx="1"/></svg>
                        <span>Homepage Sections</span>
                    </a>
                    <a href="{{ \Illuminate\Support\Facades\Route::has('admin.appearance.storefront') ? route('admin.appearance.storefront') : url('/admin/appearance/storefront') }}" class="{{ request()->routeIs('admin.appearance.storefront*') ? 'active' : '' }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg>
                        <span>Shop &amp; All Pages CMS</span>
                    </a>
                @endif
                @if ($currentUser->hasAdminPermission('pages.manage'))
                    <a href="{{ route('admin.pages') }}" class="{{ request()->routeIs('admin.pages*') ? 'active' : '' }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
                        <span>Page Builder</span>
                    </a>
                    <a href="{{ \Illuminate\Support\Facades\Route::has('admin.faqs') ? route('admin.faqs') : url('/admin/faqs') }}" class="{{ request()->routeIs('admin.faqs*') ? 'active' : '' }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
                        <span>FAQs Manager</span>
                    </a>
                @endif

                @if ($currentUser->hasAdminPermission('marketing.manage'))
                    <div class="nav-group">Marketing &amp; SEO</div>
                    <a href="{{ route('admin.seo') }}" class="{{ request()->routeIs('admin.seo*') ? 'active' : '' }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                        <span>SEO &amp; Schema</span>
                    </a>
                    <a href="{{ route('admin.marketing.pixels') }}" class="{{ request()->routeIs('admin.marketing.pixels*') ? 'active' : '' }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>
                        <span>Pixels &amp; Meta CAPI</span>
                    </a>
                @endif

                @if ($currentUser->hasAdminPermission('settings.manage'))
                    <div class="nav-group">Settings &amp; APIs</div>
                    <a href="{{ route('admin.shipping') }}" class="{{ request()->routeIs('admin.shipping*') ? 'active' : '' }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg>
                        <span>Shipping &amp; VAT</span>
                    </a>
                    <a href="{{ route('admin.integrations.payments') }}" class="{{ request()->routeIs('admin.integrations.payments*') ? 'active' : '' }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="1" y="4" width="22" height="16" rx="2"/><line x1="1" y1="10" x2="23" y2="10"/></svg>
                        <span>Payments &amp; SMS OTP</span>
                    </a>
                    <a href="{{ route('admin.integrations.couriers') }}" class="{{ request()->routeIs('admin.integrations.couriers*') ? 'active' : '' }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                        <span>Courier API Keys</span>
                    </a>
                @endif

                @if ($currentUser->hasAdminPermission('staff.manage') && \Illuminate\Support\Facades\Route::has('admin.staff'))
                    <div class="nav-group">Team &amp; Access</div>
                    <a href="{{ route('admin.staff') }}" class="{{ request()->routeIs('admin.staff*') ? 'active' : '' }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="8.5" cy="7" r="4"/><line x1="20" y1="8" x2="20" y2="14"/><line x1="23" y1="11" x2="17" y2="11"/></svg>
                        <span>Admin Staff</span>
                    </a>
                    <a href="{{ route('admin.roles') }}" class="{{ request()->routeIs('admin.roles*') ? 'active' : '' }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                        <span>Roles &amp; Permissions</span>
                    </a>
                @endif
            </nav>
        </div>

        <div class="sidebar-footer">
            <a class="store-link" href="{{ config('drymunch.frontend_url', 'http://localhost:3000') }}" target="_blank" rel="noreferrer">Open Live Store ↗</a>
            <form method="POST" action="{{ route('admin.logout') }}">
                @csrf
                <button type="submit" class="logout-btn">Sign Out</button>
            </form>
        </div>
    </aside>

    <div class="main-wrap">
        <header class="topbar">
            <div class="topbar-left">
                <button type="button" class="mobile-menu-btn" onclick="dmToggleSidebar(true)" aria-label="Open menu">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
                </button>
                <div>
                    <h1 class="page-title">@yield('heading', 'Dashboard')</h1>
                    <p class="page-sub">@yield('subheading', 'Dry Munch E-Commerce Management')</p>
                </div>
            </div>
            <div class="topbar-right">
                @yield('actions')

                <button type="button"
                        class="btn btn-outline btn-sm"
                        data-preview-url="{{ config('drymunch.frontend_url', 'http://localhost:3000') }}"
                        data-preview-title="Live Storefront Preview">
                    👁 Preview Store
                </button>

                @if ($currentUser->hasAdminPermission('orders.manage'))
                    @php
                        $notifData = \App\Http\Controllers\Admin\AdminNotificationController::payloadForUser($currentUser);
                        $badgeCount = $notifData['unread_count'] > 0 ? $notifData['unread_count'] : $notifData['pending_count'];
                    @endphp
                    <div class="dm-notif-wrap" id="dmNotifWrap">
                        <button type="button" class="dm-notif-btn" id="dmNotifBtn" aria-label="Order Notifications" title="Order Notifications">
                            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1">
                                <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/>
                                <path d="M13.73 21a2 2 0 0 1-3.46 0"/>
                            </svg>
                            <span id="dmNotifBadge"
                                  class="dm-notif-badge {{ $notifData['unread_count'] === 0 && $notifData['pending_count'] > 0 ? 'is-pending' : '' }}"
                                  style="{{ $badgeCount > 0 ? '' : 'display:none;' }}">{{ $badgeCount }}</span>
                        </button>

                        <div class="dm-notif-menu" id="dmNotifMenu">
                            <div class="dm-notif-head">
                                <div>
                                    <strong style="font-size:13.5px;color:#122911;">Order Notifications</strong>
                                    <div style="font-size:11px;color:#646B61;" id="dmNotifSub">
                                        {{ $notifData['pending_count'] }} pending • {{ $notifData['unread_count'] }} new
                                    </div>
                                </div>
                                <button type="button" class="btn btn-outline btn-sm" id="dmNotifMarkReadBtn">Mark all read</button>
                            </div>
                            <div class="dm-notif-list" id="dmNotifList">
                                @forelse ($notifData['latest_orders'] as $ord)
                                    <div class="dm-notif-item {{ $ord['is_unread'] ? 'unread' : '' }}">
                                        <img src="{{ $ord['thumb_url'] }}" alt="{{ $ord['order_ref'] }}" class="dm-notif-thumb">
                                        <div style="flex:1;min-width:0;">
                                            <div style="display:flex;justify-content:space-between;gap:6px;">
                                                <strong style="font-size:12.5px;color:#122911;">{{ $ord['order_ref'] }}</strong>
                                                <strong style="font-size:12.5px;color:#8B5E2B;">৳{{ number_format($ord['total_payable_bdt']) }}</strong>
                                            </div>
                                            <div style="font-size:11.5px;color:#181C17;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                                                {{ $ord['items_summary'] }} ({{ $ord['items_qty'] }} pcs)
                                            </div>
                                            <div style="font-size:11px;color:#646B61;display:flex;justify-content:space-between;margin-top:2px;">
                                                <span>{{ $ord['customer_name'] }} • {{ $ord['created_human'] }}</span>
                                                <span>
                                                    <a href="{{ $ord['show_url'] }}" style="color:#122911;font-weight:700;text-decoration:underline;">View</a>
                                                    ·
                                                    <a href="{{ $ord['invoice_url'] }}" target="_blank" style="color:#8B5E2B;font-weight:700;text-decoration:underline;">Invoice</a>
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                @empty
                                    <div style="padding:22px;text-align:center;color:#646B61;font-size:12.5px;">No orders placed yet.</div>
                                @endforelse
                            </div>
                            <div class="dm-notif-foot">
                                <a href="{{ route('admin.orders') }}">Manage All Orders →</a>
                                <a href="{{ route('admin.orders', ['order_status' => 'pending']) }}" style="color:#8B5E2B;">Pending Only</a>
                            </div>
                        </div>
                    </div>
                @endif

                <div class="user-pill">
                    <span class="user-avatar">{{ strtoupper(substr($currentUser->name, 0, 1)) }}</span>
                    <span>{{ $currentUser->name }}</span>
                    <span class="role-chip">{{ $currentUser->roleLabel() }}</span>
                </div>
            </div>
        </header>

        <main class="main">
            @if (session('success'))
                <div class="alert alert-success">✓ {{ session('success') }}</div>
            @endif

            @if (session('error'))
                <div class="alert alert-error">! {{ session('error') }}</div>
            @endif

            @if ($errors->any())
                <div class="alert alert-error">! {{ $errors->first() }}</div>
            @endif

            @yield('content')
        </main>
    </div>
</div>

{{-- Global In-Admin Live Preview Modal --}}
<div id="dmPreviewModal" class="dm-preview-backdrop" aria-hidden="true">
    <div class="dm-preview-bar">
        <div style="display:flex;align-items:center;gap:10px;min-width:0;">
            <strong id="dmPreviewTitle" style="font-size:14px;">Live Storefront Preview</strong>
            <code id="dmPreviewUrlText" style="font-size:11.5px;background:rgba(255,255,255,0.12);padding:3px 9px;border-radius:7px;max-width:340px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"></code>
        </div>
        <div class="inline-form">
            <button type="button" class="btn btn-outline btn-sm" onclick="dmSetPreviewWidth('100%')">Desktop</button>
            <button type="button" class="btn btn-outline btn-sm" onclick="dmSetPreviewWidth('768px')">Tablet</button>
            <button type="button" class="btn btn-outline btn-sm" onclick="dmSetPreviewWidth('390px')">Mobile</button>
            <button type="button" class="btn btn-outline btn-sm" onclick="dmReloadPreview()">↻ Reload</button>
            <a id="dmPreviewNewTab" href="#" target="_blank" rel="noreferrer" class="btn btn-amber btn-sm">↗ New Tab</a>
            <button type="button" class="btn btn-danger btn-sm" onclick="dmClosePreview()">✕ Close</button>
        </div>
    </div>
    <div class="dm-preview-stage">
        <iframe id="dmPreviewFrame" class="dm-preview-frame" src="about:blank" title="Live Preview"></iframe>
    </div>
</div>

<div id="dmNewOrderToast" class="dm-toast-alert">
    <span>🔔 New order received!</span>
    <a href="{{ route('admin.orders') }}" style="color:#F5A623;text-decoration:underline;">View Orders →</a>
</div>

<script>
function dmToggleSidebar(open) {
    document.getElementById('dmSidebar')?.classList.toggle('open', open);
    document.getElementById('dmSidebarBackdrop')?.classList.toggle('open', open);
}

// In-Admin Live Preview Studio
function dmOpenPreview(url, title) {
    const modal = document.getElementById('dmPreviewModal');
    const frame = document.getElementById('dmPreviewFrame');
    const titleEl = document.getElementById('dmPreviewTitle');
    const urlEl = document.getElementById('dmPreviewUrlText');
    const newTab = document.getElementById('dmPreviewNewTab');
    if (!modal || !frame || !url) return;

    if (titleEl) titleEl.textContent = title || 'Live Preview';
    if (urlEl) urlEl.textContent = url;
    if (newTab) newTab.href = url;
    frame.style.width = '100%';
    frame.src = url;
    modal.classList.add('open');
}

function dmClosePreview() {
    const modal = document.getElementById('dmPreviewModal');
    const frame = document.getElementById('dmPreviewFrame');
    if (modal) modal.classList.remove('open');
    if (frame) frame.src = 'about:blank';
}

function dmSetPreviewWidth(width) {
    const frame = document.getElementById('dmPreviewFrame');
    if (frame) frame.style.width = width;
}

function dmReloadPreview() {
    const frame = document.getElementById('dmPreviewFrame');
    if (frame && frame.src && frame.src !== 'about:blank') {
        frame.src = frame.src;
    }
}

document.addEventListener('click', function (e) {
    const previewBtn = e.target.closest('[data-preview-url]');
    if (previewBtn) {
        e.preventDefault();
        dmOpenPreview(previewBtn.getAttribute('data-preview-url'), previewBtn.getAttribute('data-preview-title'));
        return;
    }

    const openBtn = e.target.closest('[data-modal-open]');
    if (openBtn) {
        const id = openBtn.getAttribute('data-modal-open');
        document.getElementById(id)?.classList.add('open');
        return;
    }
    const closeBtn = e.target.closest('[data-modal-close]');
    if (closeBtn) {
        closeBtn.closest('.dm-modal-backdrop')?.classList.remove('open');
        return;
    }
    if (e.target.classList.contains('dm-modal-backdrop')) {
        e.target.classList.remove('open');
    }

    const tabBtn = e.target.closest('[data-tab-btn]');
    if (tabBtn) {
        const group = tabBtn.closest('[data-tab-group]');
        const target = tabBtn.getAttribute('data-tab-btn');
        if (!group) return;
        group.querySelectorAll('[data-tab-btn]').forEach(b => b.classList.toggle('active', b === tabBtn));
        group.querySelectorAll('[data-tab-panel]').forEach(p => {
            p.classList.toggle('active', p.getAttribute('data-tab-panel') === target);
        });
    }

    const notifWrap = document.getElementById('dmNotifWrap');
    const notifMenu = document.getElementById('dmNotifMenu');
    if (notifWrap && notifMenu) {
        if (e.target.closest('#dmNotifBtn')) {
            const willOpen = !notifMenu.classList.contains('open');
            notifMenu.classList.toggle('open', willOpen);
            if (willOpen) dmPositionNotifMenu();
        } else if (!e.target.closest('#dmNotifWrap')) {
            notifMenu.classList.remove('open');
        }
    }
});

function dmPositionNotifMenu() {
    const btn = document.getElementById('dmNotifBtn');
    const menu = document.getElementById('dmNotifMenu');
    if (!btn || !menu || !menu.classList.contains('open')) return;

    const rect = btn.getBoundingClientRect();
    const vw = window.innerWidth;
    const vh = window.innerHeight;
    const top = Math.max(12, Math.min(vh - 260, rect.bottom + 8));
    menu.style.top = `${top}px`;

    if (vw <= 520) {
        menu.style.left = '12px';
        menu.style.right = '12px';
        menu.style.width = 'auto';
    } else {
        const menuWidth = Math.min(380, vw - 24);
        const clampedLeft = Math.max(12, Math.min(vw - menuWidth - 12, rect.right - menuWidth));
        menu.style.width = `${menuWidth}px`;
        menu.style.left = `${clampedLeft}px`;
        menu.style.right = 'auto';
    }
}

window.addEventListener('resize', dmPositionNotifMenu);
window.addEventListener('scroll', dmPositionNotifMenu, true);

document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
        document.querySelectorAll('.dm-modal-backdrop.open').forEach(m => m.classList.remove('open'));
        document.getElementById('dmNotifMenu')?.classList.remove('open');
        dmClosePreview();
        dmToggleSidebar(false);
    }
});

// Universal Bulk Selection Engine
function dmSyncBulkScope(scope) {
    const items = Array.from(document.querySelectorAll(`[data-bulk-item="${scope}"]`));
    const checked = items.filter(cb => cb.checked);
    const ids = checked.map(cb => cb.value);

    items.forEach(cb => cb.closest('tr')?.classList.toggle('dm-selected', cb.checked));

    const master = document.querySelector(`[data-bulk-all="${scope}"]`);
    if (master) {
        master.checked = items.length > 0 && checked.length === items.length;
        master.indeterminate = checked.length > 0 && checked.length < items.length;
    }

    const bar = document.querySelector(`[data-bulk-bar="${scope}"]`);
    if (bar) {
        bar.classList.toggle('visible', ids.length > 0);
    }

    document.querySelectorAll(`[data-bulk-count="${scope}"]`).forEach(el => {
        el.textContent = String(ids.length);
    });

    document.querySelectorAll(`[data-bulk-inputs="${scope}"]`).forEach(container => {
        const inputName = container.getAttribute('data-bulk-input-name') || 'ids[]';
        container.innerHTML = '';
        ids.forEach(val => {
            const inp = document.createElement('input');
            inp.type = 'hidden';
            inp.name = inputName;
            inp.value = val;
            container.appendChild(inp);
        });
    });

    document.querySelectorAll(`[data-bulk-link="${scope}"]`).forEach(link => {
        const base = link.getAttribute('data-base-href') || '#';
        if (ids.length === 0) {
            link.setAttribute('href', base);
            return;
        }
        const sep = base.includes('?') ? '&' : '?';
        const qs = ids.map(id => `ids[]=${encodeURIComponent(id)}`).join('&');
        link.setAttribute('href', `${base}${sep}${qs}`);
    });
}

document.addEventListener('change', function (e) {
    const master = e.target.closest('[data-bulk-all]');
    if (master) {
        const scope = master.getAttribute('data-bulk-all');
        document.querySelectorAll(`[data-bulk-item="${scope}"]`).forEach(cb => {
            cb.checked = master.checked;
        });
        dmSyncBulkScope(scope);
        return;
    }

    const item = e.target.closest('[data-bulk-item]');
    if (item) {
        dmSyncBulkScope(item.getAttribute('data-bulk-item'));
    }
});

// Live Order Notifications Polling & Mark Read
(function () {
    const notifWrap = document.getElementById('dmNotifWrap');
    if (!notifWrap) return;

    const csrfToken = @json(csrf_token());
    const pollUrl = @json(route('admin.notifications.orders'));
    const markReadUrl = @json(route('admin.notifications.read'));
    let lastMaxId = @json($notifData['max_id'] ?? 0);

    function escHtml(s) {
        return String(s ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }

    function renderNotifications(data) {
        const badge = document.getElementById('dmNotifBadge');
        const sub = document.getElementById('dmNotifSub');
        const list = document.getElementById('dmNotifList');
        const count = data.unread_count > 0 ? data.unread_count : data.pending_count;

        if (badge) {
            badge.textContent = count;
            badge.style.display = count > 0 ? 'inline-flex' : 'none';
            badge.classList.toggle('is-pending', data.unread_count === 0 && data.pending_count > 0);
        }
        if (sub) {
            sub.textContent = `${data.pending_count} pending • ${data.unread_count} new`;
        }
        if (list && Array.isArray(data.latest_orders)) {
            if (data.latest_orders.length === 0) {
                list.innerHTML = '<div style="padding:22px;text-align:center;color:#646B61;font-size:12.5px;">No orders placed yet.</div>';
            } else {
                list.innerHTML = data.latest_orders.map(o => `
                    <div class="dm-notif-item ${o.is_unread ? 'unread' : ''}">
                        <img src="${escHtml(o.thumb_url)}" alt="${escHtml(o.order_ref)}" class="dm-notif-thumb">
                        <div style="flex:1;min-width:0;">
                            <div style="display:flex;justify-content:space-between;gap:6px;">
                                <strong style="font-size:12.5px;color:#122911;">${escHtml(o.order_ref)}</strong>
                                <strong style="font-size:12.5px;color:#8B5E2B;">৳${Number(o.total_payable_bdt || 0).toLocaleString()}</strong>
                            </div>
                            <div style="font-size:11.5px;color:#181C17;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                                ${escHtml(o.items_summary)} (${o.items_qty} pcs)
                            </div>
                            <div style="font-size:11px;color:#646B61;display:flex;justify-content:space-between;margin-top:2px;">
                                <span>${escHtml(o.customer_name)} • ${escHtml(o.created_human)}</span>
                                <span>
                                    <a href="${escHtml(o.show_url)}" style="color:#122911;font-weight:700;text-decoration:underline;">View</a>
                                    ·
                                    <a href="${escHtml(o.invoice_url)}" target="_blank" style="color:#8B5E2B;font-weight:700;text-decoration:underline;">Invoice</a>
                                </span>
                            </div>
                        </div>
                    </div>
                `).join('');
            }
        }
    }

    document.getElementById('dmNotifMarkReadBtn')?.addEventListener('click', () => {
        fetch(markReadUrl, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' },
        })
        .then(() => fetch(pollUrl, { headers: { 'Accept': 'application/json' } }))
        .then(r => r.json())
        .then(renderNotifications)
        .catch(() => {});
    });

    setInterval(() => {
        fetch(pollUrl, { headers: { 'Accept': 'application/json' } })
            .then(r => r.ok ? r.json() : null)
            .then(data => {
                if (!data) return;
                if (data.max_id && data.max_id > lastMaxId) {
                    lastMaxId = data.max_id;
                    const toast = document.getElementById('dmNewOrderToast');
                    if (toast) {
                        toast.classList.add('open');
                        setTimeout(() => toast.classList.remove('open'), 6000);
                    }
                }
                renderNotifications(data);
            })
            .catch(() => {});
    }, 20000);
})();

document.querySelectorAll('.dm-dropzone').forEach(zone => {
    const input = zone.querySelector('input[type="file"]');
    const preview = zone.querySelector('.dm-dropzone-preview');
    const nameLabel = zone.querySelector('[data-file-label]');
    if (!input) return;

    ['dragenter', 'dragover'].forEach(evt => {
        zone.addEventListener(evt, () => zone.classList.add('is-dragover'));
    });
    ['dragleave', 'drop'].forEach(evt => {
        zone.addEventListener(evt, () => zone.classList.remove('is-dragover'));
    });

    input.addEventListener('change', function () {
        const file = this.files && this.files[0];
        if (!file) return;
        if (nameLabel) {
            nameLabel.textContent = `${file.name} (${Math.max(1, Math.round(file.size / 1024))} KB)`;
        }
        if (preview && file.type.startsWith('image/')) {
            const reader = new FileReader();
            reader.onload = ev => {
                preview.innerHTML = `<img src="${ev.target.result}" alt="Preview">`;
            };
            reader.readAsDataURL(file);
        }
    });
});

document.addEventListener('submit', function (e) {
    const form = e.target;
    if (!(form instanceof HTMLFormElement)) return;
    const msg = form.getAttribute('data-confirm');
    if (msg && !window.confirm(msg)) {
        e.preventDefault();
    }
});
</script>
@stack('scripts')
</body>
</html>
