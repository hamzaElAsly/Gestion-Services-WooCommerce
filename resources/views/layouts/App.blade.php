<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/png" href="{{ asset('images/Logo.png') }}">
    <title>@yield('title', 'Gestion Commerciale') — Charrak Technology</title>

    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">

    <style>
        :root {
            --primary: #1a56db;
            --primary-dark: #1245b8;
            --primary-light: #e8f0fe;
            --secondary: #6366f1;
            --success: #059669;
            --danger: #dc2626;
            --warning: #d97706;
            --sidebar-width: 260px;
            --sidebar-width-collapsed: 76px;
            --sidebar-bg: #0f172a;
            --sidebar-text: #a6b2c5;
            --sidebar-active: #1a56db;
            --topbar-height: 64px;
            --body-bg: #f1f5f9;
            --card-shadow: 0 1px 3px rgba(0,0,0,.08), 0 4px 12px rgba(0,0,0,.05);
            --radius: 12px;
        }

        * { box-sizing: border-box; }

        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background: var(--body-bg);
            color: #1e293b;
            margin: 0;
            padding: 0;
        }

        /* ===== SIDEBAR ===== */
        .sidebar {
            position: fixed;
            top: 0; left: 0;
            width: var(--sidebar-width);
            height: 100vh;
            height: 100dvh;
            background: var(--sidebar-bg);
            z-index: 1000;
            overflow-y: auto;
            overflow-x: hidden;
            scrollbar-width: thin;
            scrollbar-color: transparent transparent;
            transition: transform .25s ease, width .22s ease;
            display: flex;
            flex-direction: column;
        }
        .sidebar::-webkit-scrollbar { width: 6px; }
        .sidebar::-webkit-scrollbar-track { background: transparent; }
        .sidebar::-webkit-scrollbar-thumb { background: transparent; border-radius: 8px; }
        .sidebar:hover { scrollbar-color: rgba(148,163,184,.45) transparent; }
        .sidebar:hover::-webkit-scrollbar-thumb { background: rgba(148,163,184,.45); }

        .sidebar-brand {
            padding: 13px 12px;
            border-bottom: 1px solid rgba(255,255,255,.08);
            display: flex;
            align-items: center;
            gap: 9px;
            min-height: 68px;
            flex-shrink: 0;
        }

        .brand-icon {
            width: 36px; height: 36px;
            background: #fff;
            border: 1px solid rgba(255,255,255,.72);
            border-radius: 9px;
            display: flex; align-items: center; justify-content: center;
            flex-shrink: 0;
        }
        .brand-icon img { width: 28px; height: 28px; object-fit: contain; }
        .brand-wordmark { min-width: 0; flex: 1; display:flex; align-items:center; justify-content:center; padding: 5px 7px; border-radius: 8px; background: #f8fafc; }
        .brand-wordmark img { display:block; width:100%; max-width:160px; max-height:27px; object-fit:contain; }
        .sidebar-collapse {
            display:grid;
            width: 30px; height: 32px; flex: 0 0 30px;
            border: 1px solid rgba(148,163,184,.16); border-radius: 8px;
            display:grid; place-items:center; color:#a6b2c5; background:transparent;
            transition: color .16s ease, background .16s ease, border-color .16s ease;
        }
        .sidebar-collapse:hover,.sidebar-collapse:focus-visible { color:#fff; background:rgba(255,255,255,.08); border-color:rgba(148,163,184,.3); }
        .sidebar-collapse:focus-visible,.sidebar-nav .nav-link:focus-visible,.sidebar-user:focus-visible { outline:2px solid #60a5fa; outline-offset:2px; }

        .brand-name {
            font-size: 16px;
            font-weight: 700;
            color: #f8fafc;
            line-height: 1.2;
        }

        .brand-sub {
            font-size: 11px;
            color: var(--sidebar-text);
        }

        .sidebar-nav {
            padding: 12px 10px 16px;
            flex: 1;
        }

        .nav-section-title {
            font-size: 10px;
            font-weight: 700;
            letter-spacing: .11em;
            text-transform: uppercase;
            color: #77859a;
            padding: 8px 12px 6px;
            margin-top: 10px;
        }
        .nav-section-title:first-child { margin-top:0; }

        .sidebar-nav .nav-link {
            display: flex;
            align-items: center;
            gap: 11px;
            min-height: 39px;
            padding: 8px 12px;
            border: 1px solid transparent;
            border-radius: 9px;
            color: var(--sidebar-text);
            font-size: 13px;
            font-weight: 500;
            text-decoration: none;
            transition: color .16s ease, background-color .16s ease, border-color .16s ease;
            margin-bottom: 2px;
            position: relative;
        }

        .sidebar-nav .nav-link:hover {
            background: rgba(255,255,255,.055);
            color: #f8fafc;
        }

        .sidebar-nav .nav-link.active {
            background: rgba(59,130,246,.16);
            border-color: rgba(96,165,250,.12);
            color: #bfdbfe;
            font-weight: 600;
        }

        .sidebar-nav .nav-link.active::before {
            content: '';
            position: absolute;
            left: -1px; top: 50%;
            transform: translateY(-50%);
            width: 3px; height: 19px;
            background: #60a5fa;
            border-radius: 0 3px 3px 0;
        }

        .sidebar-nav .nav-link i {
            font-size: 17px;
            width: 19px;
            text-align: center;
            flex: 0 0 19px;
            line-height: 1;
        }
        .sidebar-nav .nav-label { min-width:0; flex:1; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
        .sidebar-nav .nav-link .badge-alert { margin-left:auto; }

        .badge-alert {
            margin-left: auto;
            font-size: 10px;
            padding: 2px 6px;
            border-radius: 20px;
            background: #dc2626;
            color: white;
            font-weight: 700;
        }

        /* ===== TOPBAR ===== */
        .topbar{
            position: fixed;
            top: 0;
            left: var(--sidebar-width);
            right: 0;
            height: 70px;
            background: #fff;
            border-bottom: 1px solid #e5e7eb;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 20px;
            z-index: 1100;
            transition: left .22s ease;
        }
        .sidebar-overlay{
            position: fixed;
            inset: 0;
            background: rgba(0,0,0,.35);
            opacity: 0;
            visibility: hidden;
            transition: .3s;
            z-index: 990;
        }

        .sidebar-overlay.show{
            opacity: 1;
            visibility: visible;
        }

        .topbar-title {
            font-size: 17px;
            font-weight: 700;
            color: #0f172a;
            flex: 1;
        }

        .topbar-actions {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        /* ===== MAIN CONTENT ===== */
        .main-content {
            margin-left: var(--sidebar-width);
            margin-top: var(--topbar-height);
            padding: 28px;
            min-height: calc(100vh - var(--topbar-height));
            transition: margin-left .22s ease;
        }

        /* ===== CARDS ===== */
        .card {
            border: none;
            border-radius: var(--radius);
            box-shadow: var(--card-shadow);
            background: white;
        }

        .card-header {
            background: transparent;
            border-bottom: 1px solid #f1f5f9;
            padding: 18px 22px;
            font-weight: 700;
            font-size: 15px;
            color: #0f172a;
        }

        .card-body { padding: 22px; }

        /* ===== STAT CARDS ===== */
        .stat-card {
            border-radius: var(--radius);
            padding: 22px;
            display: flex;
            align-items: center;
            gap: 18px;
            border: none;
            box-shadow: var(--card-shadow);
            background: white;
            transition: transform .15s ease, box-shadow .15s ease;
        }

        .stat-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(0,0,0,.1);
        }

        .stat-icon {
            width: 52px; height: 52px;
            border-radius: 14px;
            display: flex; align-items: center; justify-content: center;
            font-size: 22px;
            flex-shrink: 0;
        }

        .stat-icon.blue { background: #eff6ff; color: var(--primary); }
        .stat-icon.green { background: #f0fdf4; color: var(--success); }
        .stat-icon.purple { background: #f5f3ff; color: var(--secondary); }
        .stat-icon.orange { background: #fff7ed; color: var(--warning); }
        .stat-icon.red { background: #fef2f2; color: var(--danger); }
        .stat-icon.teal { background: #f0fdfa; color: #0d9488; }

        .stat-value {
            font-size: 26px;
            font-weight: 800;
            color: #0f172a;
            line-height: 1;
        }

        .stat-label {
            font-size: 12.5px;
            color: #64748b;
            margin-top: 4px;
            font-weight: 500;
        }

        /* ===== TABLES ===== */
        .table {
            font-size: 13.5px;
        }

        .table thead th {
            background: #f8fafc;
            font-weight: 700;
            font-size: 11.5px;
            letter-spacing: .03em;
            text-transform: uppercase;
            color: #64748b;
            border-bottom: 2px solid #e2e8f0;
            padding: 12px 16px;
        }

        .table tbody td {
            padding: 13px 16px;
            vertical-align: middle;
            border-bottom: 1px solid #f1f5f9;
            color: #334155;
        }

        .table tbody tr:last-child td { border-bottom: none; }
        .table tbody tr:hover td { background: #f8fafc; }

        /* ===== BUTTONS ===== */
        .btn {
            font-size: 13.5px;
            font-weight: 600;
            padding: 8px 16px;
            border-radius: 8px;
            transition: all .15s ease;
        }

        .btn-primary { background: var(--primary); border-color: var(--primary); }
        .btn-primary:hover { background: var(--primary-dark); border-color: var(--primary-dark); }

        .btn-sm { padding: 5px 11px; font-size: 12.5px; }

        /* ===== BADGES ===== */
        .badge {
            font-weight: 600;
            font-size: 11.5px;
            padding: 4px 10px;
            border-radius: 6px;
        }

        /* ===== STOCK BADGES ===== */
        .stock-badge {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }

        .stock-badge.normal { background: #f0fdf4; color: #166534; }
        .stock-badge.faible { background: #fff7ed; color: #92400e; }
        .stock-badge.rupture { background: #fef2f2; color: #991b1b; }

        /* ===== ALERTS ===== */
        .alert {
            border-radius: 10px;
            border: none;
            font-size: 13.5px;
            font-weight: 500;
        }

        .alert-success { background: #f0fdf4; color: #166534; }
        .alert-danger { background: #fef2f2; color: #991b1b; }
        .alert-warning { background: #fffbeb; color: #92400e; }

        /* ===== FORMS ===== */
        .form-control, .form-select {
            border-radius: 8px;
            border: 1.5px solid #e2e8f0;
            font-size: 13.5px;
            padding: 9px 14px;
            transition: border-color .15s;
        }

        .form-control:focus, .form-select:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(26,86,219,.12);
        }

        .form-label {
            font-size: 13px;
            font-weight: 600;
            color: #374151;
            margin-bottom: 6px;
        }

        /* ===== SEARCH ===== */
        .search-box {
            position: relative;
        }
        .search-box .form-control {
            padding-left: 38px;
        }
        .search-box i {
            position: absolute;
            left: 12px;
            top: 50%;
            transform: translateY(-50%);
            color: #94a3b8;
        }

        /* ===== PAGE HEADER ===== */
        .page-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 24px;
        }

        .page-header h1 {
            font-size: 22px;
            font-weight: 800;
            color: #0f172a;
            margin: 0;
        }

        .page-header .breadcrumb {
            font-size: 12.5px;
            margin: 4px 0 0;
        }

        /* ===== AVATAR ===== */
        .avatar {
            width: 36px; height: 36px;
            border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            font-weight: 700;
            font-size: 14px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            flex-shrink: 0;
        }

        /* ===== SIDEBAR FOOTER ===== */
        .sidebar-footer {
            padding: 11px 10px;
            border-top: 1px solid rgba(255,255,255,.08);
        }

        .sidebar-user {
            display: flex;
            align-items: center;
            gap: 10px;
            min-height: 44px;
            padding: 7px 9px;
            border-radius: 9px;
            cursor: pointer;
            transition: background .15s;
            color: var(--sidebar-text);
            text-decoration: none;
        }

        .sidebar-user:hover { background: rgba(255,255,255,.06); }

        .sidebar-user .user-info { flex: 1; }
        .sidebar-user .user-name { font-size: 13px; font-weight: 600; color: #f1f5f9; display: block; }
        .sidebar-user .user-role { font-size: 11px; color: #64748b; }
        .sidebar-user > i { margin-left:auto; font-size:15px!important; }

        body.sidebar-collapsed { --sidebar-width: var(--sidebar-width-collapsed); }
        body.sidebar-collapsed .sidebar-brand { justify-content:center; padding-inline:10px; }
        body.sidebar-collapsed .brand-wordmark,
        body.sidebar-collapsed .nav-section-title,
        body.sidebar-collapsed .nav-label,
        body.sidebar-collapsed .sidebar-user .user-info,
        body.sidebar-collapsed .sidebar-user > i { display:none; }
        body.sidebar-collapsed .sidebar-nav { padding-inline:10px; }
        body.sidebar-collapsed .sidebar-nav .nav-link { justify-content:center; padding-inline:0; }
        body.sidebar-collapsed .sidebar-nav .nav-link i { font-size:18px; }
        body.sidebar-collapsed .badge-alert { position:absolute; top:2px; right:2px; min-width:7px; height:7px; padding:0; overflow:hidden; border:1px solid var(--sidebar-bg); }
        body.sidebar-collapsed .sidebar-user { justify-content:center; padding-inline:0; }
        body.sidebar-collapsed .sidebar-brand { flex-direction:column; gap:6px; min-height:86px; padding:8px; }
        body.sidebar-collapsed .sidebar-collapse { width:30px; height:24px; flex-basis:24px; }
/* =========================================================
   CUSTOM PAGINATION
========================================================= */

.pagination {
    width: 90%;
    margin: auto;
    padding: 12px 0;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 20px;
    flex-wrap: wrap;
}

.pagination-info {
    color: #6b7280;
    font-size: 13px;
    line-height: 1.5;
}

.pagination-info strong {
    color: #111827;
    font-weight: 600;
}

.pagination-buttons {
    display: flex;
    align-items: center;
    gap: 4px;
}

.page-btn {
    display: inline-flex;

    align-items: center;
    justify-content: center;

    min-width: 32px;
    height: 32px;

    padding: 5px 9px;

    border: 1px solid #dee2e6;
    border-radius: 5px;

    background: #fff;
    color: #374151;

    font-size: 13px;
    font-weight: 500;

    line-height: 1;
    text-decoration: none;

    transition:
        background-color .15s ease,
        border-color .15s ease,
        color .15s ease;
}

.page-btn:hover {
    background: #f3f4f6;
    border-color: #ced4da;
    color: #111827;

    text-decoration: none;
}

.page-btn.active {
    background: #0d6efd;
    border-color: #0d6efd;
    color: #fff;
}

.page-btn.dots {
    border-color: transparent;
    background: transparent;
    color: #6b7280;

    cursor: default;
}

.page-btn.disabled {
    background: #f8f9fa;
    border-color: #e5e7eb;
    color: #adb5bd;

    cursor: not-allowed;
}


/* =========================================================
   MOBILE
========================================================= */

@media (max-width: 640px) {

    .pagination {
        flex-direction: column;
        align-items: center;

        gap: 12px;
    }

    .pagination-info {
        text-align: center;
        font-size: 12px;
    }

    .pagination-buttons {
        width: 100%;

        justify-content: center;

        gap: 3px;
    }

    .page-btn {
        min-width: 30px;
        height: 30px;

        padding: 4px 7px;

        font-size: 12px;
    }

    /* Hide text on Previous / Next */
    .pagination-buttons .page-btn:first-child,
    .pagination-buttons .page-btn:last-child {
        padding-left: 8px;
        padding-right: 8px;
    }
}
        /* ===== RESPONSIVE ===== */
        .sidebar-close { display:none; }
        @media (min-width: 992px) { .mobile-sidebar-toggle { display:none; } }
        @media (max-width: 991.98px) {
            body.sidebar-collapsed { --sidebar-width: 260px; }
            body.sidebar-collapsed .sidebar-brand { justify-content:space-between; padding:13px 12px; }
            body.sidebar-collapsed .brand-wordmark { display:flex; }
            body.sidebar-collapsed .sidebar-collapse { display:none; }
            body.sidebar-collapsed .nav-section-title { display:block; }
            body.sidebar-collapsed .nav-label,
            body.sidebar-collapsed .sidebar-user .user-info,
            body.sidebar-collapsed .sidebar-user > i { display:initial; }
            body.sidebar-collapsed .sidebar-nav { padding:12px 10px 16px; }
            body.sidebar-collapsed .sidebar-nav .nav-link { justify-content:flex-start; padding:8px 12px; }
            body.sidebar-collapsed .sidebar-user { justify-content:flex-start; padding:7px 9px; }
            .sidebar { width:min(286px, calc(100vw - 52px)); transform:translateX(-105%); z-index:1160; }
            .sidebar.open { transform:translateX(0); }
            .sidebar-close { width:34px; height:34px; flex:0 0 34px; display:grid; place-items:center; border:1px solid rgba(148,163,184,.2); border-radius:8px; color:#dbeafe; background:rgba(255,255,255,.05); }
            .sidebar-collapse { display:none; }
            .sidebar-close:hover,.sidebar-close:focus-visible { color:#fff; background:rgba(255,255,255,.1); }
            .sidebar-overlay { z-index:1150; }
            .topbar { left: 0; }
            .main-content { 
                width: 100%;
                margin-left: 0;
            }
            body.sidebar-drawer-open { overflow:hidden; }
            .mobile-sidebar-toggle { width:40px; height:40px; display:grid; place-items:center; border:1px solid #e2e8f0; border-radius:10px; color:#334155; background:#fff; }
            .mobile-sidebar-toggle:hover,.mobile-sidebar-toggle:focus-visible { background:#f8fafc; border-color:#cbd5e1; }
            .mobile-sidebar-toggle:focus-visible,.sidebar-close:focus-visible { outline:2px solid #3b82f6; outline-offset:2px; }
        }
        @media (prefers-reduced-motion: reduce) {
            .sidebar,.topbar,.sidebar-nav .nav-link,.sidebar-nav .nav-link::after,.sidebar-overlay { transition-duration:.01ms!important; }
        }

        /* ===== MONEY FORMAT ===== */
        .money {
            font-family: 'JetBrains Mono', monospace;
            font-size: 13.5px;
            font-weight: 500;
        }

        /* ===== PRODUCT ROW ===== */
        #produits-container .produit-row {
            background: #f8fafc;
            border: 1.5px solid #e2e8f0;
            border-radius: 10px;
            padding: 14px;
            margin-bottom: 10px;
            transition: border-color .15s;
        }

        #produits-container .produit-row:hover {
            border-color: var(--primary);
        }

        /* ===== TOOLTIP ===== */
        .info-tooltip {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 3px 8px;
            border-radius: 5px;
            font-size: 11.5px;
            font-weight: 600;
        }
    </style>

    @stack('styles')
</head>
<body>

    <!-- ===== SIDEBAR ===== -->
    <nav class="sidebar" id="sidebar" aria-label="Navigation principale">
        <div class="sidebar-brand">
            <div class="brand-icon"><img src="{{ asset('images/Logo.png') }}" alt="" aria-hidden="true"></div>
            <div class="brand-wordmark"><img src="{{ asset('images/Logo_Name.png') }}" alt="Charrak Technology"></div>
            <button type="button" class="sidebar-collapse" id="sidebarCollapse" aria-label="Réduire la barre latérale" aria-pressed="false" title="Réduire la barre latérale"><i class="bi bi-chevron-double-left" aria-hidden="true"></i></button>
            <button type="button" class="sidebar-close" id="sidebarClose" aria-label="Fermer le menu"><i class="bi bi-x-lg" aria-hidden="true"></i></button>
        </div>
        <div class="sidebar-nav">
            <a href="{{ route('dashboard') }}" class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" data-tooltip="Tableau de bord" aria-label="Tableau de bord" @if(request()->routeIs('dashboard')) aria-current="page" @endif>
                <i class="bi bi-grid-1x2" aria-hidden="true"></i><span class="nav-label">Tableau de bord</span>
            </a>

            <div class="nav-section-title">Commercial</div>

            <a href="{{ route('clients.index') }}" class="nav-link {{ request()->routeIs('clients.*') ? 'active' : '' }}" data-tooltip="Clients" aria-label="Clients" @if(request()->routeIs('clients.*')) aria-current="page" @endif>
                <i class="bi bi-people" aria-hidden="true"></i><span class="nav-label">Clients</span>
            </a>

            <a href="{{ route('historique.index') }}" class="nav-link {{ request()->routeIs('historique.*') && !request()->routeIs('historique.mensuel') ? 'active' : '' }}" data-tooltip="Historique Services" aria-label="Historique Services" @if(request()->routeIs('historique.*') && !request()->routeIs('historique.mensuel')) aria-current="page" @endif>
                <i class="bi bi-clock-history" aria-hidden="true"></i><span class="nav-label">Historique Services</span>
            </a>

            <a href="{{ route('historique.mensuel') }}" class="nav-link {{ request()->routeIs('historique.mensuel') ? 'active' : '' }}" data-tooltip="Rapport Mensuel" aria-label="Rapport Mensuel" @if(request()->routeIs('historique.mensuel')) aria-current="page" @endif>
                <i class="bi bi-graph-up-arrow" aria-hidden="true"></i><span class="nav-label">Rapport Mensuel</span>
            </a>

            <div class="nav-section-title">Catalogue</div>

            <a href="{{ route('produits.index') }}" class="nav-link {{ request()->routeIs('produits.*') ? 'active' : '' }}" data-tooltip="Produits" aria-label="Produits" @if(request()->routeIs('produits.*')) aria-current="page" @endif>
                <i class="bi bi-box-seam" aria-hidden="true"></i><span class="nav-label">Produits</span>
            </a>
            <a href="{{ route('categories.index') }}" class="nav-link {{ request()->routeIs('categories.*') ? 'active' : '' }}" data-tooltip="Catégories" aria-label="Catégories" @if(request()->routeIs('categories.*')) aria-current="page" @endif>
                <i class="bi bi-tags" aria-hidden="true"></i><span class="nav-label">Catégories</span>
            </a>

            <a href="{{ route('fournisseurs.index') }}" class="nav-link {{ request()->routeIs('fournisseurs.*') ? 'active' : '' }}" data-tooltip="Fournisseurs" aria-label="Fournisseurs" @if(request()->routeIs('fournisseurs.*')) aria-current="page" @endif>
                <i class="bi bi-truck" aria-hidden="true"></i><span class="nav-label">Fournisseurs</span>
            </a>

            <a href="{{ route('devis.index') }}" class="nav-link {{ request()->routeIs('devis.*') ? 'active' : '' }}" data-tooltip="Devis" aria-label="Devis" @if(request()->routeIs('devis.*')) aria-current="page" @endif>
                <i class="bi bi-file-earmark-text" aria-hidden="true"></i><span class="nav-label">Devis</span>
            </a>

            <a href="{{ route('factures.index') }}" class="nav-link {{ request()->routeIs('factures.*') ? 'active' : '' }}" data-tooltip="Factures" aria-label="Factures" @if(request()->routeIs('factures.*')) aria-current="page" @endif>
                <i class="bi bi-receipt-cutoff" aria-hidden="true"></i><span class="nav-label">Factures</span>
            </a>
            
            <a href="{{ route('vente.index') }}" class="nav-link {{ request()->routeIs('vente.*') ? 'active' : '' }}" data-tooltip="Ventes" aria-label="Ventes" @if(request()->routeIs('vente.*')) aria-current="page" @endif>
                <i class="bi bi-cart3" aria-hidden="true"></i><span class="nav-label">Ventes</span>
            </a>

            <a href="{{ route('note.index') }}" class="nav-link {{ request()->routeIs('note.*') ? 'active' : '' }}" data-tooltip="Notes" aria-label="Notes" @if(request()->routeIs('note.*')) aria-current="page" @endif>
                <i class="bi bi-journal-text" aria-hidden="true"></i><span class="nav-label">Notes</span>
            </a>

            <div class="nav-section-title">Stock</div>

            <a href="{{ route('stock.etat') }}" class="nav-link {{ request()->routeIs('stock.etat') ? 'active' : '' }}" data-tooltip="État du Stock" aria-label="État du Stock" @if(request()->routeIs('stock.etat')) aria-current="page" @endif>
                <i class="bi bi-house-gear" aria-hidden="true"></i><span class="nav-label">État du Stock</span>
                @php $alertes = \App\Models\Produit::stockFaible()->count(); @endphp
                @if($alertes > 0)
                    <span class="badge-alert">{{ $alertes }}</span>
                @endif
            </a>

            <a href="{{ route('stock.index') }}" class="nav-link {{ request()->routeIs('stock.index') ? 'active' : '' }}" data-tooltip="Mouvements Stock" aria-label="Mouvements Stock" @if(request()->routeIs('stock.index')) aria-current="page" @endif>
                <i class="bi bi-arrow-left-right" aria-hidden="true"></i><span class="nav-label">Mouvements Stock</span>
            </a>
        </div>

        <div class="sidebar-footer">
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <a href="{{ route('logout') }}"
                   onclick="event.preventDefault(); this.closest('form').submit();"
                   class="sidebar-user" aria-label="Déconnexion" title="Déconnexion">
                    <div class="avatar">{{ substr(auth()->user()->name ?? 'A', 0, 1) }}</div>
                    <div class="user-info">
                        <span class="user-name">{{ auth()->user()->name ?? 'Admin' }}</span>
                        <span class="user-role">Administrateur</span>
                    </div>
                    <i class="bi bi-box-arrow-right" style="font-size: 14px;"></i>
                </a>
            </form>
        </div>
    </nav>
    <div class="sidebar-overlay" id="sidebarOverlay" aria-hidden="true"></div>
    <!-- ===== TOPBAR ===== -->
    <header class="topbar">
        <div class="sidebar-header d-lg-none">
            <button type="button" class="mobile-sidebar-toggle" id="mobileSidebarToggle" aria-label="Ouvrir le menu" aria-controls="sidebar" aria-expanded="false">
                <i class="bi bi-list" aria-hidden="true" style="font-size: 20px;"></i>
            </button>
        </div>

        {{-- <div class="topbar-title">@yield('page-title', 'Tableau de bord')</div> --}}
        <div class="topbar-title"></div>
        <div class="topbar-actions">
            @php $produitsAlerte = \App\Models\Produit::stockFaible()->count(); @endphp
            @if($produitsAlerte > 0)
            <a href="{{ route('stock.etat') }}" class="btn btn-sm btn-danger position-relative">
                <i class="bi bi-exclamation-triangle-fill"></i>
                {{ $produitsAlerte }} alerte(s) stock
            </a>
            @endif

            <a href="{{ route('historique.create') }}" class="btn btn-primary btn-sm">
                <i class="bi bi-plus-lg"></i> Nouveau Service
            </a>
        </div>
    </header>

    <!-- ===== MAIN ===== -->
    <main class="main-content">
        @if(request()->routeIs('vente.*') && (session('success') || session('error')))
            <div class="toast-container position-fixed bottom-0 end-0 p-3" style="z-index:1200">
                <div id="saleFlashToast" class="toast align-items-center {{ session('success') ? 'text-bg-success' : 'text-bg-danger' }} border-0" role="status" aria-live="polite" aria-atomic="true">
                    <div class="d-flex"><div class="toast-body">{{ session('success') ?? session('error') }}</div><button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Fermer"></button></div>
                </div>
            </div>
        @endif
        @if(!request()->routeIs('categories.index') && !request()->routeIs('vente.*') && session('success'))
            <div class="alert alert-success alert-dismissible fade show d-flex align-items-center gap-2 mb-3" role="alert">
                <i class="bi bi-check-circle-fill"></i>
                {{ session('success') }}
                <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert"></button>
            </div>
        @endif

        @if(!request()->routeIs('categories.index') && !request()->routeIs('vente.*') && session('error'))
            <div class="alert alert-danger alert-dismissible fade show d-flex align-items-center gap-2 mb-3" role="alert">
                <i class="bi bi-x-circle-fill"></i>
                {{ session('error') }}
                <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert"></button>
            </div>
        @endif

        @yield('content')
    </main>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        (() => {
            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('sidebarOverlay');
            const mobileToggle = document.getElementById('mobileSidebarToggle');
            const closeButton = document.getElementById('sidebarClose');
            const collapseButton = document.getElementById('sidebarCollapse');
            const desktop = window.matchMedia('(min-width: 992px)');
            const preferenceKey = 'charrak-sidebar-collapsed';

            try {
                if (desktop.matches && localStorage.getItem(preferenceKey) === 'true') {
                    document.body.classList.add('sidebar-collapsed');
                    collapseButton?.setAttribute('aria-pressed', 'true');
                    collapseButton?.setAttribute('aria-label', 'Développer la barre latérale');
                    collapseButton?.setAttribute('title', 'Développer la barre latérale');
                    const icon = collapseButton?.querySelector('i');
                    if (icon) icon.className = 'bi bi-chevron-double-right';
                }
            } catch (error) { /* La sidebar reste utilisable si le stockage local est indisponible. */ }

            const setDrawer = (open) => {
                const wasOpen = sidebar.classList.contains('open');
                sidebar.classList.toggle('open', open);
                overlay.classList.toggle('show', open);
                document.body.classList.toggle('sidebar-drawer-open', open);
                sidebar.setAttribute('aria-hidden', String(!desktop.matches && !open));
                sidebar.inert = !desktop.matches && !open;
                mobileToggle?.setAttribute('aria-expanded', String(open));
                mobileToggle?.setAttribute('aria-label', open ? 'Fermer le menu' : 'Ouvrir le menu');
                if (open) closeButton?.focus({ preventScroll: true });
                else if (wasOpen && !desktop.matches) mobileToggle?.focus({ preventScroll: true });
            };

            const syncLinkTitles = () => {
                const collapsed = desktop.matches && document.body.classList.contains('sidebar-collapsed');
                sidebar.querySelectorAll('.sidebar-nav .nav-link').forEach(link => {
                    if (collapsed) link.title = link.dataset.tooltip;
                    else link.removeAttribute('title');
                });
            };
            syncLinkTitles();
            setDrawer(false);

            mobileToggle?.addEventListener('click', () => setDrawer(!sidebar.classList.contains('open')));
            closeButton?.addEventListener('click', () => setDrawer(false));
            overlay?.addEventListener('click', () => setDrawer(false));
            sidebar.querySelectorAll('.sidebar-nav .nav-link').forEach(link => {
                link.addEventListener('click', () => { if (!desktop.matches) setDrawer(false); });
            });
            document.addEventListener('keydown', event => {
                if (event.key === 'Escape' && sidebar.classList.contains('open')) setDrawer(false);
            });

            collapseButton?.addEventListener('click', () => {
                const collapsed = document.body.classList.toggle('sidebar-collapsed');
                collapseButton.setAttribute('aria-pressed', String(collapsed));
                collapseButton.setAttribute('aria-label', collapsed ? 'Développer la barre latérale' : 'Réduire la barre latérale');
                collapseButton.setAttribute('title', collapsed ? 'Développer la barre latérale' : 'Réduire la barre latérale');
                const icon = collapseButton.querySelector('i');
                if (icon) icon.className = collapsed ? 'bi bi-chevron-double-right' : 'bi bi-chevron-double-left';
                try { localStorage.setItem(preferenceKey, String(collapsed)); } catch (error) { /* Préférence facultative. */ }
                syncLinkTitles();
            });

            desktop.addEventListener?.('change', event => {
                if (event.matches) {
                    try {
                        const collapsed = localStorage.getItem(preferenceKey) === 'true';
                        document.body.classList.toggle('sidebar-collapsed', collapsed);
                        collapseButton?.setAttribute('aria-pressed', String(collapsed));
                        collapseButton?.setAttribute('aria-label', collapsed ? 'Développer la barre latérale' : 'Réduire la barre latérale');
                        collapseButton?.setAttribute('title', collapsed ? 'Développer la barre latérale' : 'Réduire la barre latérale');
                        const icon = collapseButton?.querySelector('i');
                        if (icon) icon.className = collapsed ? 'bi bi-chevron-double-right' : 'bi bi-chevron-double-left';
                    } catch (error) { /* La préférence reste facultative. */ }
                    setDrawer(false);
                }
                else {
                    document.body.classList.remove('sidebar-collapsed');
                    setDrawer(false);
                }
                syncLinkTitles();
            });
        })();
        const saleToast = document.getElementById('saleFlashToast');
        if (saleToast) new bootstrap.Toast(saleToast, { delay: 5000 }).show();
    </script>

    @stack('scripts')
</body>
</html>
