<!DOCTYPE html>
<html lang="fr">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ config('app.name', 'CRM Immobilier') }}</title>

    @if(setting('site_favicon') && Storage::disk('public')->exists(setting('site_favicon')))
        <link rel="icon" type="image/x-icon" href="{{ asset('storage/' . setting('site_favicon')) }}">
    @endif

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/remixicon@4.5.0/fonts/remixicon.css">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=JetBrains+Mono:wght@500&display=swap" rel="stylesheet">

    <style>

        :root{
            --sidebar-width: 230px;
            --sidebar-collapsed: 64px;

            --navy:#0F172A;
            --navy-light:#1E293B;
            --navy-lighter:#334155;
            --navy-soft:#64748B;
            --navy-accent:#94A3B8;

            --bg:#F8FAFC;
            --surface:#FFFFFF;
            --surface-hover:#F1F5F9;
            --border:#E2E8F0;
            --border-strong:#CBD5E1;

            --ink:#0F172A;
            --ink-muted:#475569;
            --ink-soft:#94A3B8;

            --primary:#2563EB;
            --primary-dark:#1D4ED8;
            --primary-soft:#DBEAFE;

            --success:#059669;
            --warning:#D97706;
            --danger:#DC2626;
            --gold:#B45309;

            --radius-sm:6px;
            --radius-md:8px;
            --radius-lg:10px;
            --radius-xl:12px;
            --radius-full:9999px;
        }

        *{ box-sizing:border-box; }

        body{
            overflow-x:hidden;
            background:var(--bg);
            font-family:'Inter',sans-serif;
            color:var(--ink);
            font-size:.875rem;
        }

        .mono{ font-family:'JetBrains Mono',monospace; }

        /* ------------------------------------------------------------------
           Sidebar — style professionnel moderne (clair)
        ------------------------------------------------------------------ */
        .sidebar{
            position:fixed;
            top:0; left:0; bottom:0;
            width:var(--sidebar-width);
            background:var(--surface);
            border-right:1px solid var(--border);
            z-index:1050;
            display:flex;
            flex-direction:column;
            transition:transform .25s ease;
        }

        .workspace-label{
            padding:8px 22px 0;
            font-size:.7rem;
            letter-spacing:.04em;
            text-transform:uppercase;
            color:var(--ink-soft);
            display:flex;
            gap:10px;
            align-items:center;
        }
        .workspace-label span{ position:relative; }
        .workspace-label span:not(:last-child)::after{
            content:'•';
            position:absolute; right:-7px; top:0;
            color:var(--border-strong);
        }

        .sidebar-brand{
            height:52px;
            display:flex;
            align-items:center;
            gap:12px;
            padding:0 22px;
            border-bottom:1px solid var(--border);
            text-decoration:none;
            color:var(--ink);
        }
        .sidebar-brand i{
            font-size:1.35rem;
            color:var(--primary);
        }
        .sidebar-brand span{
            font-weight:800; font-size:1rem; letter-spacing:-.01em;
        }

        .sidebar-menu{
            list-style:none;
            margin:0; padding:12px 12px;
            flex:1;
            overflow-y:auto;
        }
        .sidebar-menu::-webkit-scrollbar{ width:4px; }
        .sidebar-menu::-webkit-scrollbar-thumb{ background:var(--border-strong); border-radius:4px; }

        .menu-label{
            font-size:.6rem;
            text-transform:uppercase;
            letter-spacing:.08em;
            color:var(--ink-soft);
            padding:12px 14px 6px;
            font-weight:700;
        }

        .sidebar-menu li{ margin-bottom:2px; }

        .sidebar-menu a,
        .sidebar-menu button{
            display:flex;
            align-items:center;
            gap:10px;
            color:var(--ink-muted);
            text-decoration:none;
            padding:8px 12px;
            border-radius:var(--radius-full);
            font-weight:500;
            font-size:.85rem;
            transition:all .15s ease;
            width:100%;
            border:none; background:transparent; text-align:left;
        }
        .sidebar-menu a:hover,
        .sidebar-menu button:hover{
            background:var(--surface-hover);
            color:var(--ink);
        }
        .sidebar-menu a.active,
        .sidebar-menu button.active{
            background:var(--primary-soft);
            color:var(--primary-dark);
            font-weight:600;
        }
        .sidebar-menu a.active i,
        .sidebar-menu button.active i{
            color:var(--primary);
        }
        .sidebar-menu a i,
        .sidebar-menu button i{
            font-size:1.05rem;
            width:22px;
            text-align:center;
            flex-shrink:0;
            color:var(--ink-soft);
        }
        .sidebar-menu a:hover i,
        .sidebar-menu button:hover i{
            color:var(--ink-muted);
        }
        .sidebar-menu .chevron{
            margin-left:auto;
            font-size:.75rem;
            transition:transform .2s ease;
            color:var(--ink-soft);
        }
        .sidebar-menu .open .chevron{ transform:rotate(90deg); }

        .submenu{
            list-style:none;
            margin:4px 0 6px 36px;
            padding:0 0 0 10px;
            border-left:1px solid var(--border);
            display:none;
        }
        .submenu.open{ display:block; }
        .submenu li{ margin-bottom:1px; }
        .submenu a{
            padding:6px 10px;
            font-size:.8rem;
            color:var(--ink-muted);
            border-radius:var(--radius-md);
        }
        .submenu a:hover{ color:var(--ink); background:var(--surface-hover); }
        .submenu a.active{ color:var(--primary-dark); background:var(--primary-soft); font-weight:600; }

        .sidebar-footer{
            padding:8px 12px;
            border-top:1px solid var(--border);
            font-size:.72rem;
            color:var(--ink-soft);
            display:flex;
            align-items:center;
            justify-content:space-between;
        }

        /* ------------------------------------------------------------------
           Topbar
        ------------------------------------------------------------------ */
        .topbar{
            position:fixed;
            top:0; left:var(--sidebar-width); right:0;
            height:56px;
            background:var(--bg);
            border-bottom:1px solid var(--border);
            z-index:1040;
            display:flex;
            align-items:center;
            justify-content:space-between;
            padding:0 20px;
            transition:left .25s ease;
        }

        .breadcrumb-area{ display:flex; flex-direction:column; gap:1px; min-width:0; max-width:320px; overflow:hidden; }
        .page-eyebrow{
            font-family:'JetBrains Mono',monospace;
            font-size:.6rem;
            letter-spacing:.09em;
            text-transform:uppercase;
            color:var(--ink-soft);
            white-space:nowrap;
            overflow:hidden;
            text-overflow:ellipsis;
        }
        .page-title{
            font-weight:700;
            font-size:.95rem;
            color:var(--ink);
            letter-spacing:-.01em;
            white-space:nowrap;
            overflow:hidden;
            text-overflow:ellipsis;
            line-height:1.25;
        }

        .global-search{ position:relative; width:360px; max-width:100%; margin:0; padding:0; }
        .global-search i{
            position:absolute; left:12px; top:50%; transform:translateY(-50%);
            color:var(--ink-soft); font-size:.95rem; pointer-events:none;
        }
        .global-search input{
            width:100%; background:var(--surface); border:1px solid var(--border);
            border-radius:var(--radius-full); padding:8px 12px 8px 36px;
            font-size:.85rem; color:var(--ink);
            box-shadow:0 1px 2px rgba(15,23,42,.04);
        }
        .global-search input:focus{ outline:none; border-color:var(--primary); box-shadow:0 0 0 3px var(--primary-soft); }
        .global-search kbd{
            position:absolute; right:8px; top:50%; transform:translateY(-50%);
            font-family:'JetBrains Mono',monospace; font-size:.65rem;
            color:var(--ink-soft); background:var(--surface); border:1px solid var(--border);
            border-radius:5px; padding:1px 4px;
        }

        .topbar-actions{ display:flex; align-items:center; gap:8px; }

        .btn-create{
            background:var(--ink); color:#fff; border:none;
            border-radius:var(--radius-full); padding:8px 14px;
            font-size:.83rem; font-weight:600;
            display:inline-flex; align-items:center; gap:6px;
            transition:all .15s ease;
        }
        .btn-create:hover{ background:var(--navy-light); color:#fff; }

        .icon-btn{
            background:var(--surface); border:1px solid var(--border);
            border-radius:var(--radius-full); width:36px; height:36px;
            display:inline-flex; align-items:center; justify-content:center;
            color:var(--ink-muted); position:relative;
            transition:all .15s ease;
        }
        .icon-btn:hover{ border-color:var(--border-strong); color:var(--ink); background:var(--surface-hover); }

        .avatar-fallback{
            width:28px; height:28px; border-radius:var(--radius-full);
            background:var(--primary-soft); color:var(--primary);
            display:flex; align-items:center; justify-content:center;
            font-size:.8rem; font-weight:700;
        }

        .dropdown-menu{
            border:1px solid var(--border); border-radius:var(--radius-lg);
            box-shadow:0 12px 28px rgba(15,23,42,.12); padding:6px;
            background:var(--surface);
        }
        .dropdown-item{
            border-radius:var(--radius-md); padding:7px 10px; font-size:.83rem;
            display:flex; align-items:center; gap:9px; color:var(--ink);
        }
        .dropdown-item:hover{ background:var(--surface-hover); color:var(--ink); }
        .dropdown-divider{ border-color:var(--border); margin:4px 0; }
        .dropdown-header{ font-size:.7rem; text-transform:uppercase; letter-spacing:.05em; color:var(--ink-soft); padding:6px 10px; }

        .dropdown-toggle{ background:transparent; border:none; padding:0; display:flex; align-items:center; gap:8px; font-weight:600; font-size:.85rem; color:var(--ink); }
        .dropdown-toggle::after{ margin-left:0; }

        /* ------------------------------------------------------------------
           Main content
        ------------------------------------------------------------------ */
        .main-wrapper{
            margin-left:var(--sidebar-width);
            padding-top:56px;
            min-height:100vh;
            transition:margin-left .25s ease;
        }
        .content-area{ padding:22px; }

        .page-header{
            background:var(--surface);
            border-bottom:1px solid var(--border);
            padding:16px 22px;
            margin:-22px -22px 22px;
        }

        .card{
            border:1px solid var(--border); border-radius:var(--radius-xl);
            background:var(--surface); box-shadow:0 1px 3px rgba(15,23,42,.04);
        }

        /* ------------------------------------------------------------------
           Harmonisation des pages existantes avec le thème admin-pro
        ------------------------------------------------------------------ */
        .content-area [class*="-page"],
        .content-area [class$="-show"],
        .content-area .form-page,
        .content-area .show-page,
        .content-area .document-show,
        .content-area .users-page,
        .content-area .login-page,
        .content-area .filter-bar,
        .content-area .toolbar {
            --emerald: var(--navy) !important;
            --emerald-2: var(--navy-light) !important;
            --porcelain: var(--bg) !important;
            --card: var(--surface) !important;
            --gold: var(--primary) !important;
            --gold-light: var(--primary-soft) !important;
            --clay: var(--ink-muted) !important;
            --text: var(--ink) !important;
            --text-muted: var(--ink-muted) !important;
            --line: var(--border) !important;
            --purple: var(--primary) !important;
        }

        .content-area .btn-primary,
        body.admin-pro .content-area .btn-add-new,
        body.admin-pro .content-area .btn-create,
        body.admin-pro .content-area .btn-add,
        body.admin-pro .content-area .btn-search,
        body.admin-pro .content-area .btn-filter,
        .content-area .btn-add-new,
        .content-area .btn-create,
        .content-area .btn-add,
        .content-area .btn-search,
        .content-area .btn-filter {
            background:var(--primary) !important; color:#fff !important; border-color:var(--primary) !important;
        }
        .content-area .btn-primary:hover,
        body.admin-pro .content-area .btn-add-new:hover,
        body.admin-pro .content-area .btn-create:hover,
        body.admin-pro .content-area .btn-add:hover,
        body.admin-pro .content-area .btn-search:hover,
        body.admin-pro .content-area .btn-filter:hover,
        .content-area .btn-add-new:hover,
        .content-area .btn-create:hover,
        .content-area .btn-add:hover,
        .content-area .btn-search:hover,
        .content-area .btn-filter:hover {
            background:var(--primary-dark) !important; border-color:var(--primary-dark) !important; color:#fff !important;
        }
        .content-area .btn-secondary,
        .content-area .btn-clear,
        .content-area .btn-outline-secondary,
        .content-area .btn-cancel,
        body.admin-pro .content-area .btn-secondary,
        body.admin-pro .content-area .btn-clear,
        body.admin-pro .content-area .btn-outline-secondary,
        body.admin-pro .content-area .btn-cancel {
            background:var(--surface) !important; color:var(--ink-muted) !important; border:1px solid var(--border) !important;
        }
        .content-area .btn-secondary:hover,
        .content-area .btn-clear:hover,
        .content-area .btn-outline-secondary:hover,
        .content-area .btn-cancel:hover,
        body.admin-pro .content-area .btn-secondary:hover,
        body.admin-pro .content-area .btn-clear:hover,
        body.admin-pro .content-area .btn-outline-secondary:hover,
        body.admin-pro .content-area .btn-cancel:hover {
            background:var(--surface-hover) !important; border-color:var(--border-strong) !important; color:var(--ink) !important;
        }
        .content-area .btn-success{ background:var(--success) !important; border-color:var(--success) !important; color:#fff !important; }
        .content-area .btn-danger{ background:var(--danger) !important; border-color:var(--danger) !important; color:#fff !important; }
        .content-area .btn-warning{ background:var(--warning) !important; border-color:var(--warning) !important; color:#fff !important; }

        .content-area .form-control,
        .content-area .form-select{
            border-color:var(--border); border-radius:var(--radius-md); font-size:.875rem;
        }
        .content-area .form-control:focus,
        .content-area .form-select:focus{
            border-color:var(--primary); box-shadow:0 0 0 3px var(--primary-soft);
        }

        .content-area .table,
        body.admin-pro .content-area .table,
        body.admin-pro .content-area .table thead tr,
        body.admin-pro .content-area .table thead th,
        body.admin-pro .content-area .table tbody td,
        body.admin-pro .content-area .table tbody tr{
            border-color:var(--border) !important; font-size:.875rem;
        }
        body.admin-pro .content-area .table thead tr,
        body.admin-pro .content-area .table thead th{
            background:var(--surface-hover) !important; color:var(--ink-muted) !important; font-weight:600; font-size:.8rem; text-transform:uppercase; letter-spacing:.03em;
        }
        body.admin-pro .content-area .table tbody td{ color:var(--ink) !important; }
        body.admin-pro .content-area .table tbody tr:hover td{ background:var(--surface-hover) !important; }

        .content-area .alert{ border-radius:var(--radius-md); border:none; }
        .content-area .alert-success{ background:#ECFDF5; color:#065F46; }
        .content-area .alert-danger{ background:#FEF2F2; color:#991B1B; }
        .content-area .alert-warning{ background:#FFFBEB; color:#92400E; }
        .content-area .alert-info{ background:#EFF6FF; color:#1E40AF; }

        .content-area .pagination .page-link{
            color:var(--ink-muted); border-color:var(--border); font-size:.875rem;
        }
        .content-area .pagination .page-item.active .page-link{
            background:var(--primary); border-color:var(--primary); color:#fff;
        }
        .content-area .pagination .page-item .page-link:hover{
            background:var(--surface-hover); color:var(--ink);
        }

        .content-area .badge,
        .content-area .badge.bg-info,
        .content-area .badge.bg-secondary,
        .content-area .badge.bg-light,
        body.admin-pro .content-area .badge,
        body.admin-pro .content-area .badge.bg-info,
        body.admin-pro .content-area .badge.bg-secondary,
        body.admin-pro .content-area .badge.bg-light{
            font-size:.75rem !important; font-weight:600 !important; padding:.35em .65em !important; border-radius:var(--radius-md) !important;
            background:var(--surface-hover) !important; color:var(--ink-muted) !important; border:1px solid var(--border) !important;
        }
        .content-area .bg-primary, body.admin-pro .content-area .bg-primary{ background:var(--primary) !important; color:#fff !important; }
        .content-area .bg-success, body.admin-pro .content-area .bg-success{ background:var(--success) !important; color:#fff !important; }
        .content-area .bg-warning, body.admin-pro .content-area .bg-warning{ background:var(--warning) !important; color:#fff !important; }
        .content-area .bg-danger, body.admin-pro .content-area .bg-danger{ background:var(--danger) !important; color:#fff !important; }

        .content-area .btn-info,
        .content-area .btn-warning,
        .content-area .btn-download,
        .content-area .btn-edit,
        .content-area .btn-delete,
        .content-area .btn-view,
        .content-area .btn-show,
        .content-area [class*="btn-"][title],
        body.admin-pro .content-area .btn-info,
        body.admin-pro .content-area .btn-warning,
        body.admin-pro .content-area .btn-download,
        body.admin-pro .content-area .btn-edit,
        body.admin-pro .content-area .btn-delete,
        body.admin-pro .content-area .btn-view,
        body.admin-pro .content-area .btn-show,
        body.admin-pro .content-area [class*="btn-"][title] {
            background:var(--surface) !important; color:var(--ink-muted) !important; border:1px solid var(--border) !important; border-radius:var(--radius-md) !important;
        }
        .content-area .btn-info:hover,
        .content-area .btn-warning:hover,
        .content-area .btn-download:hover,
        .content-area .btn-edit:hover,
        .content-area .btn-delete:hover,
        .content-area .btn-view:hover,
        .content-area .btn-show:hover,
        .content-area [class*="btn-"][title]:hover,
        body.admin-pro .content-area .btn-info:hover,
        body.admin-pro .content-area .btn-warning:hover,
        body.admin-pro .content-area .btn-download:hover,
        body.admin-pro .content-area .btn-edit:hover,
        body.admin-pro .content-area .btn-delete:hover,
        body.admin-pro .content-area .btn-view:hover,
        body.admin-pro .content-area .btn-show:hover,
        body.admin-pro .content-area [class*="btn-"][title]:hover {
            background:var(--surface-hover) !important; color:var(--ink) !important; border-color:var(--border-strong) !important;
        }

        .content-area .card{ border-radius:var(--radius-xl); border-color:var(--border); }
        .content-area .card-header{
            background:var(--surface-hover); border-color:var(--border); font-weight:600; font-size:.9rem;
        }

        .content-area [style*="color:var(--clay)"],
        .content-area [style*="color: var(--clay)"] {
            color:var(--ink-muted) !important;
        }

        /* ------------------------------------------------------------------
           Sidebar collapsed (icônes seules)
        ------------------------------------------------------------------ */
        .sidebar-collapsed .sidebar{ width:var(--sidebar-collapsed); }
        .sidebar-collapsed .topbar{ left:var(--sidebar-collapsed); }
        .sidebar-collapsed .main-wrapper{ margin-left:var(--sidebar-collapsed); }

        .sidebar-collapsed .workspace-label,
        .sidebar-collapsed .sidebar-brand span,
        .sidebar-collapsed .menu-label,
        .sidebar-collapsed .sidebar-menu a span,
        .sidebar-collapsed .sidebar-menu button span,
        .sidebar-collapsed .sidebar-menu .chevron,
        .sidebar-collapsed .submenu,
        .sidebar-collapsed .sidebar-footer .footer-text,
        .sidebar-collapsed .sidebar-footer .version-text{
            display:none !important;
        }

        .sidebar-collapsed .sidebar-brand{
            justify-content:center; padding:0; height:52px;
        }
        .sidebar-collapsed .sidebar-brand i{ font-size:1.45rem; }

        .sidebar-collapsed .sidebar-menu a,
        .sidebar-collapsed .sidebar-menu button{
            justify-content:center; padding:10px 0; border-radius:var(--radius-md); margin:0 8px;
            font-size:0; gap:0;
        }
        .sidebar-collapsed .sidebar-menu a i,
        .sidebar-collapsed .sidebar-menu button i{
            width:auto; font-size:1.2rem; margin:0;
        }
        .sidebar-collapsed .sidebar-menu li{ margin-bottom:4px; }

        .sidebar-collapsed .sidebar-footer{
            justify-content:center; padding:8px 0;
        }

        @media (max-width: 991.98px){
            .sidebar-collapsed .sidebar{ width:var(--sidebar-width); }
            .sidebar-collapsed .topbar{ left:0; }
            .sidebar-collapsed .main-wrapper{ margin-left:0; }
        }

        /* ------------------------------------------------------------------
           Mobile
        ------------------------------------------------------------------ */
        .mobile-toggle{
            display:none;
            background:transparent; border:none; color:var(--ink); font-size:1.35rem;
            width:36px; height:36px; align-items:center; justify-content:center;
        }

        .sidebar-hamburger{
            display:inline-flex;
            background:transparent; border:none; color:var(--ink); font-size:1.25rem;
            width:32px; height:32px; align-items:center; justify-content:center;
            border-radius:var(--radius-md); cursor:pointer;
            transition:background .15s ease;
        }
        .sidebar-hamburger:hover{ background:var(--surface-hover); }

        .sidebar-overlay{
            display:none; position:fixed; inset:0; background:rgba(15,23,42,.45); z-index:1045;
        }

        @media (max-width: 991.98px){
            .sidebar{ transform:translateX(-100%); }
            .sidebar.open{ transform:translateX(0); }
            .sidebar-overlay.open{ display:block; }
            .topbar{ left:0; }
            .main-wrapper{ margin-left:0; }
            .sidebar-hamburger{ display:none; }
            .mobile-toggle{ display:inline-flex; }
            .global-search{ display:none; }
        }

        @media (max-width: 576px){
            .topbar{ padding:0 16px; }
            .content-area{ padding:18px; }
            .page-header{ padding:16px 18px; margin:-18px -18px 18px; }
            .page-title{ font-size:1rem; }
            .btn-create span{ display:none; }
        }

        /* ------------------------------------------------------------------
           Mode sombre
        ------------------------------------------------------------------ */
        body.theme-dark{
            --bg:#0F172A;
            --surface:#1E293B;
            --surface-alt:#334155;
            --border:#334155;
            --border-strong:#475569;
            --ink:#F8FAFC;
            --ink-muted:#94A3B8;
            --ink-soft:#64748B;
            color:var(--ink);
            background:var(--bg);
        }
        body.theme-dark .topbar{
            background:var(--surface);
            border-color:var(--border);
        }
        body.theme-dark .content-area{
            background:var(--bg);
        }
        body.theme-dark .card,
        body.theme-dark .page-header{
            background:var(--surface);
            border-color:var(--border);
        }
        body.theme-dark .form-control,
        body.theme-dark .form-select{
            background:var(--surface-alt);
            border-color:var(--border);
            color:var(--ink);
        }
        body.theme-dark .form-control:focus,
        body.theme-dark .form-select:focus{
            background:var(--surface);
            color:var(--ink);
        }
        body.theme-dark .global-search input{
            background:var(--surface-alt);
            border-color:var(--border);
            color:var(--ink);
        }
        body.theme-dark .dropdown-menu{
            background:var(--surface);
            border-color:var(--border);
        }
        body.theme-dark .dropdown-item{
            color:var(--ink);
        }
        body.theme-dark .dropdown-item:hover{
            background:var(--surface-alt);
        }
        body.theme-dark .table{
            --bs-table-color:var(--ink);
            --bs-table-bg:var(--surface);
            --bs-table-border-color:var(--border);
        }
        body.theme-dark .table tbody tr:hover{
            background:var(--surface-alt) !important;
        }
        body.theme-dark .page-title,
        body.theme-dark .breadcrumb-area .page-title{
            color:var(--ink);
        }
        body.theme-dark .page-eyebrow{
            color:var(--ink-soft);
        }
        body.theme-dark .sidebar{
            background:var(--surface);
            border-color:var(--border);
        }
        body.theme-dark .sidebar-brand{
            border-color:var(--border);
            color:var(--ink);
        }
        body.theme-dark .sidebar-menu a,
        body.theme-dark .sidebar-menu button{
            color:var(--ink-muted);
        }
        body.theme-dark .sidebar-menu a:hover,
        body.theme-dark .sidebar-menu button:hover{
            background:var(--surface-alt);
            color:var(--ink);
        }
        body.theme-dark .sidebar-menu a.active,
        body.theme-dark .sidebar-menu button.active{
            background:var(--primary-soft);
            color:var(--primary-dark);
        }
        body.theme-dark .menu-label{
            color:var(--ink-soft);
        }
        body.theme-dark .submenu{
            border-color:var(--border);
        }
        body.theme-dark .table thead th{
            background:var(--surface-alt);
            color:var(--ink);
            border-color:var(--border);
        }
        body.theme-dark .table td{
            color:var(--ink-muted);
            border-color:var(--border);
        }
        body.theme-dark .table tbody tr:hover td{
            color:var(--ink);
        }
        body.theme-dark .btn-light{
            background:var(--surface-alt);
            border-color:var(--border);
            color:var(--ink);
        }
        body.theme-dark .btn-light:hover{
            background:var(--border-strong);
            color:var(--ink);
        }
        body.theme-dark .btn-outline-secondary{
            border-color:var(--border-strong);
            color:var(--ink-muted);
        }
        body.theme-dark .btn-outline-secondary:hover{
            background:var(--surface-alt);
            color:var(--ink);
        }
        body.theme-dark .badge.bg-light{
            background:var(--surface-alt) !important;
            color:var(--ink-muted) !important;
        }
        body.theme-dark .modal-content{
            background:var(--surface);
            border-color:var(--border);
            color:var(--ink);
        }
        body.theme-dark .modal-header,
        body.theme-dark .modal-footer{
            border-color:var(--border);
        }
        body.theme-dark .list-group-item{
            background:var(--surface);
            border-color:var(--border);
            color:var(--ink);
        }
        body.theme-dark .list-group-item:hover{
            background:var(--surface-alt);
        }
        body.theme-dark .accordion-item{
            background:var(--surface);
            border-color:var(--border);
        }
        body.theme-dark .accordion-button{
            background:var(--surface-alt);
            color:var(--ink);
        }
        body.theme-dark .accordion-button:not(.collapsed){
            background:var(--surface-alt);
            color:var(--primary);
        }
        body.theme-dark .accordion-button::after{
            filter:invert(1) grayscale(100%) brightness(200%);
        }
        body.theme-dark .pagination .page-link{
            background:var(--surface);
            border-color:var(--border);
            color:var(--ink-muted);
        }
        body.theme-dark .pagination .page-link:hover{
            background:var(--surface-alt);
            color:var(--ink);
        }
        body.theme-dark .pagination .page-item.active .page-link{
            background:var(--primary);
            border-color:var(--primary);
            color:#fff;
        }
        body.theme-dark .nav-tabs .nav-link{
            color:var(--ink-muted);
            border-color:var(--border);
        }
        body.theme-dark .nav-tabs .nav-link:hover{
            border-color:var(--border-strong);
            color:var(--ink);
        }
        body.theme-dark .nav-tabs .nav-link.active{
            background:var(--surface);
            color:var(--primary);
            border-color:var(--border) var(--border) var(--surface);
        }
        body.theme-dark .toast{
            background:var(--surface);
            border-color:var(--border);
            color:var(--ink);
        }
        body.theme-dark .offcanvas{
            background:var(--surface);
            color:var(--ink);
        }
        body.theme-dark .alert.alert-info{
            background:#0C4A6E;
            border-color:#075985;
            color:#E0F2FE;
        }
        body.theme-dark .alert.alert-warning{
            background:#713F12;
            border-color:#854D0E;
            color:#FEF9C3;
        }
        body.theme-dark .alert.alert-danger{
            background:#7F1D1D;
            border-color:#991B1B;
            color:#FEE2E2;
        }
        body.theme-dark .alert.alert-success{
            background:#064E3B;
            border-color:#065F46;
            color:#D1FAE5;
        }
        body.theme-dark .text-muted,
        body.theme-dark .text-secondary{
            color:var(--ink-muted) !important;
        }
        body.theme-dark .border,
        body.theme-dark .border-bottom,
        body.theme-dark .border-top,
        body.theme-dark .border-start,
        body.theme-dark .border-end{
            border-color:var(--border) !important;
        }

    </style>

    <!-- Thème actif : indigo.css -->
    <link rel="stylesheet" href="{{ asset('css/admin-themes/indigo.css') }}">

</head>

@php
$currentTheme = setting('theme_mode', 'light');
$isDark = $currentTheme === 'dark';
@endphp

<body class="admin-pro {{ $isDark ? 'theme-dark' : '' }}" data-theme="{{ $currentTheme }}" data-bs-theme="{{ $isDark ? 'dark' : 'light' }}">

    <!-- Sidebar overlay mobile -->
    <div class="sidebar-overlay" id="sidebarOverlay" onclick="toggleSidebar()"></div>

    <!-- Sidebar -->
    <aside class="sidebar" id="sidebar">

        <a href="{{ route('dashboard') }}" class="sidebar-brand">
            @php
                $siteLogo = setting('site_logo');
                $hasLogo = $siteLogo && Storage::disk('public')->exists($siteLogo);
            @endphp
            @if($hasLogo)
                <img src="{{ asset('storage/' . $siteLogo) }}" alt="Logo" style="height:28px; max-width:140px; object-fit:contain;">
            @else
                <i class="ri-building-4-line"></i>
            @endif
            <span>{{ config('app.name', 'CRM Immobilier') }}</span>
        </a>

        <div class="workspace-label">
            <span>Gestion</span>
            <span>Transactions</span>
        </div>


        <ul class="sidebar-menu">

            @php
                $canClients = auth()->user()->can('clients.view');
                $canClientFields = auth()->user()->can('client-fields.view');
                $canClientSources = auth()->user()->can('client-sources.view');
                $canInquiries = auth()->user()->can('inquiries.view');
                $canProperties = auth()->user()->can('properties.view');
                $canTransactions = auth()->user()->can('transactions.view');
                $canTasks = auth()->user()->can('tasks.view');
                $canSettings = auth()->user()->can('settings.view');
                $canPaymentMethods = auth()->user()->can('payment-methods.view');
                $canReports = auth()->user()->can('reporting.view');
                $canSecurity = auth()->user()->can('users.view');
                $canUsers = auth()->user()->can('users.view');
                $canRoles = auth()->user()->can('roles.view');
                $canPermissions = auth()->user()->can('permissions.view');
                $canLoginHistory = auth()->user()->can('login-history.view');
                $canAuditLogs = auth()->user()->can('audit-logs.view');
                $canManageAllConnections = auth()->user()->can('project-api-connections.manage-all');
                $canAdmin = $canSecurity || $canUsers || $canRoles || $canPermissions || $canLoginHistory || $canAuditLogs;

                $canCampaigns = auth()->user()->can('campaigns.view');
                $canMarketingStats = auth()->user()->can('marketing.statistics.view');
                $canNewsletters = auth()->user()->can('newsletters.view');
                $canMarketing = $canCampaigns || $canMarketingStats || $canNewsletters;

                $canMessages = auth()->user()->can('messages.view');
                $canNotes = auth()->user()->can('notes.view');
                $canCommunication = $canMessages || $canNotes;
            @endphp

            <li>
                <a class="{{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}">
                    <i class="ri-dashboard-3-line"></i> Tableau de bord
                </a>
            </li>

            <li class="menu-label">Gestion</li>

            @if($canClients || $canClientFields || $canInquiries)
            <li class="has-submenu {{ request()->routeIs('clients.*','client-fields.*','inquiries.*','commercial.acquisitions.*') ? 'open' : '' }}">
                <button type="button" onclick="toggleSubmenu(this)">
                    <i class="ri-contacts-book-2-line"></i>
                    <span>Clients & Demandes</span>
                    <i class="ri-arrow-right-s-line chevron"></i>
                </button>
                <ul class="submenu {{ request()->routeIs('clients.*','client-fields.*','inquiries.*','commercial.acquisitions.*') ? 'open' : '' }}">
                    @if($canClients)<li><a class="{{ request()->routeIs('clients.*') ? 'active' : '' }}" href="{{ route('clients.index') }}">Tous les clients</a></li>@endif
                    @if($canInquiries)<li><a class="{{ request()->routeIs('inquiries.*') ? 'active' : '' }}" href="{{ route('inquiries.index') }}">Demandes portail</a></li>@endif
                    @if($canInquiries || $canTransactions)<li><a class="{{ request()->routeIs('commercial.acquisitions.*') ? 'active' : '' }}" href="{{ route('commercial.acquisitions.index') }}"><i class="ri-shield-check-line me-1 text-success"></i>Validations Achats / Réservations</a></li>@endif
                    @if($canClientFields)<li><a class="{{ request()->routeIs('client-fields.*') ? 'active' : '' }}" href="{{ route('client-fields.index') }}">Champs personnalisés</a></li>@endif
                </ul>
            </li>
            @endif

            @if($canProperties)
            <li>
                <a class="{{ request()->routeIs('properties.*') ? 'active' : '' }}" href="{{ route('properties.index') }}">
                    <i class="ri-home-4-line"></i> Biens immobiliers
                </a>
            </li>
            @endif

            @if($canTransactions)
            <li>
                <a class="{{ request()->routeIs('transactions.*') ? 'active' : '' }}" href="{{ route('transactions.index') }}">
                    <i class="ri-exchange-dollar-line"></i> Transactions
                </a>
            </li>
            @endif

            @can('dashboard.my-properties.view')
            <li>
                <a class="{{ request()->routeIs('dashboard.my-properties') ? 'active' : '' }}" href="{{ route('dashboard.my-properties') }}">
                    <i class="ri-building-2-line"></i> Mes biens
                </a>
            </li>
            @endcan

            @if(auth()->user()->can('appointments.view') || auth()->user()->can('visit_reports.view'))
            <li class="has-submenu {{ request()->routeIs('appointments.*','visit-reports.*') ? 'open' : '' }}">
                <button type="button" onclick="toggleSubmenu(this)">
                    <i class="ri-calendar-event-line"></i>
                    <span>Rendez-vous</span>
                    <i class="ri-arrow-right-s-line chevron"></i>
                </button>
                <ul class="submenu {{ request()->routeIs('appointments.*','visit-reports.*') ? 'open' : '' }}">
                    @can('appointments.view')<li><a class="{{ request()->routeIs('appointments.*') ? 'active' : '' }}" href="{{ route('appointments.index') }}">Tous les rendez-vous</a></li>@endcan
                    @can('visit_reports.view')<li><a class="{{ request()->routeIs('visit-reports.*') ? 'active' : '' }}" href="{{ route('visit-reports.index') }}">Comptes rendus</a></li>@endcan
                </ul>
            </li>
            @endif

            @if($canTasks)
            <li>
                <a class="{{ request()->routeIs('tasks.*') ? 'active' : '' }}" href="{{ route('tasks.index') }}">
                    <i class="ri-task-line"></i> Tâches / Rappels
                </a>
            </li>
            @endif

            @if(auth()->user()->can('documents.view') || auth()->user()->can('document-categories.view'))
            <li class="has-submenu {{ request()->routeIs('documents.*','document-categories.*') ? 'open' : '' }}">
                <button type="button" onclick="toggleSubmenu(this)">
                    <i class="ri-folder-3-line"></i>
                    <span>Documents</span>
                    <i class="ri-arrow-right-s-line chevron"></i>
                </button>
                <ul class="submenu {{ request()->routeIs('documents.*','document-categories.*') ? 'open' : '' }}">
                    @can('documents.view')<li><a class="{{ request()->routeIs('documents.*') ? 'active' : '' }}" href="{{ route('documents.index') }}">Tous les documents</a></li>@endcan
                    @can('document-categories.view')<li><a class="{{ request()->routeIs('document-categories.*') ? 'active' : '' }}" href="{{ route('document-categories.index') }}">Catégories</a></li>@endcan
                </ul>
            </li>
            @endif

            @if($canMarketing)
            <li class="menu-label">Marketing</li>
            <li class="has-submenu {{ request()->routeIs('campaigns.*','marketing.*','newsletters.*') ? 'open' : '' }}">
                <button type="button" onclick="toggleSubmenu(this)">
                    <i class="ri-megaphone-line"></i>
                    <span>Marketing</span>
                    <i class="ri-arrow-right-s-line chevron"></i>
                </button>
                <ul class="submenu {{ request()->routeIs('campaigns.*','marketing.*','newsletters.*') ? 'open' : '' }}">
                    @if($canCampaigns)<li><a class="{{ request()->routeIs('campaigns.*') ? 'active' : '' }}" href="{{ route('campaigns.index') }}">Campagnes</a></li>@endif
                    @if($canMarketingStats)<li><a class="{{ request()->routeIs('marketing.statistics') ? 'active' : '' }}" href="{{ route('marketing.statistics') }}">Statistiques</a></li>@endif
                    @if($canNewsletters)<li><a class="{{ request()->routeIs('newsletters.*') ? 'active' : '' }}" href="{{ route('newsletters.index') }}">Newsletters</a></li>@endif
                </ul>
            </li>
            @endif

            @if($canCommunication)
            <li class="menu-label">Communication</li>
            <li class="has-submenu {{ request()->routeIs('conversations.*','notes.*') ? 'open' : '' }}">
                <button type="button" onclick="toggleSubmenu(this)">
                    <i class="ri-chat-3-line"></i>
                    <span>Communication</span>
                    <i class="ri-arrow-right-s-line chevron"></i>
                </button>
                <ul class="submenu {{ request()->routeIs('conversations.*','notes.*') ? 'open' : '' }}">
                    @if($canMessages)<li><a class="{{ request()->routeIs('conversations.*') ? 'active' : '' }}" href="{{ route('conversations.index') }}">Messagerie</a></li>@endif
                    @if($canNotes)<li><a class="{{ request()->routeIs('notes.*') ? 'active' : '' }}" href="{{ route('notes.index') }}">Notes internes</a></li>@endif
                </ul>
            </li>
            @endif

            <li class="menu-label">Configuration</li>

            @if($canSettings)
            <li>
                <a class="{{ request()->routeIs('settings.*') ? 'active' : '' }}" href="{{ route('settings.index') }}">
                    <i class="ri-settings-3-line"></i> Paramètres généraux
                </a>
            </li>
            @endif

            @if($canManageAllConnections)
            <li>
                <a class="{{ request()->routeIs('admin.maquette-api-connections.*') ? 'active' : '' }}" href="{{ route('admin.maquette-api-connections.index') }}">
                    <i class="ri-links-line"></i>
                    <span>Connexions Maquette</span>
                </a>
            </li>
            @endif

            @can('dashboard-widgets.view')
            <li>
                <a class="{{ request()->routeIs('dashboard-widgets.*') ? 'active' : '' }}" href="{{ route('dashboard-widgets.index') }}">
                    <i class="ri-dashboard-3-line"></i> Widgets dashboard
                </a>
            </li>
            @endcan

            @can('backups.view')
            <li>
                <a class="{{ request()->routeIs('backups.*') ? 'active' : '' }}" href="{{ route('backups.index') }}">
                    <i class="ri-database-2-line"></i> Sauvegardes
                </a>
            </li>
            @endcan

            @if($canClientFields || $canClientSources)
            <li class="has-submenu {{ request()->routeIs('client-sources.*','client-fields.*') ? 'open' : '' }}">
                <button type="button" onclick="toggleSubmenu(this)">
                    <i class="ri-user-settings-line"></i>
                    <span>Clients</span>
                    <i class="ri-arrow-right-s-line chevron"></i>
                </button>
                <ul class="submenu {{ request()->routeIs('client-sources.*','client-fields.*') ? 'open' : '' }}">
                    @if($canClientFields)<li><a class="{{ request()->routeIs('client-fields.*') ? 'active' : '' }}" href="{{ route('client-fields.index') }}">Champs personnalisés</a></li>@endif
                    @if($canClientSources)<li><a class="{{ request()->routeIs('client-sources.*') ? 'active' : '' }}" href="{{ route('client-sources.index') }}">Sources</a></li>@endif
                </ul>
            </li>
            @endif

            @if($canPaymentMethods)
            <li class="has-submenu {{ request()->routeIs('payment-methods.*') ? 'open' : '' }}">
                <button type="button" onclick="toggleSubmenu(this)">
                    <i class="ri-exchange-dollar-line"></i>
                    <span>Transactions</span>
                    <i class="ri-arrow-right-s-line chevron"></i>
                </button>
                <ul class="submenu {{ request()->routeIs('payment-methods.*') ? 'open' : '' }}">
                    <li><a class="{{ request()->routeIs('payment-methods.*') ? 'active' : '' }}" href="{{ route('payment-methods.index') }}">Modes de paiement</a></li>
                </ul>
            </li>
            @endif

            @if(auth()->user()->can('property-types.view') || auth()->user()->can('projects.view') || auth()->user()->can('phases.view') || auth()->user()->can('property-statuses.view') || auth()->user()->hasAnyRole(['Super Administrateur', 'Administrateur']))
            <li class="has-submenu {{ request()->routeIs('projects.*','commercial.projects.*','phases.*','property-types.*','property-statuses.*','property-attributes.*') ? 'open' : '' }}">
                <button type="button" onclick="toggleSubmenu(this)">
                    <i class="ri-building-2-line"></i>
                    <span>Immobilier</span>
                    <i class="ri-arrow-right-s-line chevron"></i>
                </button>
                <ul class="submenu {{ request()->routeIs('projects.*','commercial.projects.*','phases.*','property-types.*','property-statuses.*','property-attributes.*') ? 'open' : '' }}">
                    @can('property-types.view')<li><a class="{{ request()->routeIs('property-types.*') ? 'active' : '' }}" href="{{ route('property-types.index') }}">Types de biens</a></li>@endcan
                    @can('projects.view')<li><a class="{{ request()->routeIs('projects.*','commercial.projects.*') ? 'active' : '' }}" href="{{ auth()->user()->hasRole('Commercial') ? route('commercial.projects.index') : route('projects.index') }}">{{ auth()->user()->hasRole('Commercial') ? 'Mes Projets' : 'Projets' }}</a></li>@endcan
                    @can('phases.view')<li><a class="{{ request()->routeIs('phases.*') ? 'active' : '' }}" href="{{ route('phases.index') }}">Tranches</a></li>@endcan
                    @can('property-statuses.view')<li><a class="{{ request()->routeIs('property-statuses.*') ? 'active' : '' }}" href="{{ route('property-statuses.index') }}">Statuts</a></li>@endcan
                    @if(auth()->user()->hasAnyRole(['Super Administrateur', 'Administrateur']))<li><a class="{{ request()->routeIs('property-attributes.*') ? 'active' : '' }}" href="{{ route('property-attributes.index') }}">Attributs dynamiques</a></li>@endif
                </ul>
            </li>
            @endif

            @if($canAdmin)
            <li class="has-submenu {{ request()->routeIs('users.*','roles.*','permissions.*','security.*','login-histories.*','users.logs') ? 'open' : '' }}">
                <button type="button" onclick="toggleSubmenu(this)">
                    <i class="ri-shield-keyhole-line"></i>
                    <span>Administration</span>
                    <i class="ri-arrow-right-s-line chevron"></i>
                </button>
                <ul class="submenu {{ request()->routeIs('users.*','roles.*','permissions.*','security.*','login-histories.*','users.logs') ? 'open' : '' }}">
                    @if($canUsers)<li><a class="{{ request()->routeIs('users.*') ? 'active' : '' }}" href="{{ route('users.index') }}">Utilisateurs</a></li>@endif
                    @if($canRoles)<li><a class="{{ request()->routeIs('roles.*') ? 'active' : '' }}" href="{{ route('roles.index') }}">Rôles</a></li>@endif
                    @if($canPermissions)<li><a class="{{ request()->routeIs('permissions.*') ? 'active' : '' }}" href="{{ route('permissions.index') }}">Permissions</a></li>@endif
                    @if($canLoginHistory)<li><a class="{{ request()->routeIs('login-histories.*') ? 'active' : '' }}" href="{{ route('login-histories.index') }}">Historique</a></li>@endif
                    @if($canAuditLogs)<li><a class="{{ request()->routeIs('users.logs') ? 'active' : '' }}" href="{{ route('users.logs') }}">Logs d'audit</a></li>@endif
                </ul>
            </li>
            @endif

            <li class="menu-label">Analyse</li>

            @if($canReports)
            <li class="has-submenu {{ request()->routeIs('reports.*') ? 'open' : '' }}">
                <button type="button" onclick="toggleSubmenu(this)">
                    <i class="ri-bar-chart-2-line"></i>
                    <span>Rapports</span>
                    <i class="ri-arrow-right-s-line chevron"></i>
                </button>
                <ul class="submenu {{ request()->routeIs('reports.*') ? 'open' : '' }}">
                    <li><a class="{{ request()->routeIs('reports.index') ? 'active' : '' }}" href="{{ route('reports.index') }}">Reporting général</a></li>
                    <li><a class="{{ request()->routeIs('reports.clients') ? 'active' : '' }}" href="{{ route('reports.clients') }}">Clients actifs/inactifs</a></li>
                </ul>
            </li>
            @endif

        </ul>

        <div class="sidebar-footer">
            <span class="footer-text"><i class="ri-checkbox-circle-line"></i> Système opérationnel</span>
            <span class="version-text">v1.0</span>
        </div>
    </aside>

    <!-- Topbar -->
    <header class="topbar">
        <div class="d-flex align-items-center gap-3">
            <button class="sidebar-hamburger" type="button" onclick="toggleSidebarCollapse()" title="Réduire / étendre la sidebar">
                <i class="ri-menu-line"></i>
            </button>

            <button class="mobile-toggle" type="button" onclick="toggleSidebar()">
                <i class="ri-menu-3-line"></i>
            </button>

            <div class="breadcrumb-area">
                <span class="page-eyebrow">@yield('page-eyebrow', 'Vue d\'ensemble')</span>
                <span class="page-title">@yield('page-title', 'Tableau de bord')</span>
            </div>
        </div>

        <form class="global-search" action="{{ route('search') }}" method="GET">
            <i class="ri-search-line"></i>
            <input type="text" name="q" value="{{ request('q') }}" placeholder="Rechercher client, bien, projet, RDV, document..." autocomplete="off">
            <kbd>/</kbd>
        </form>

        <div class="topbar-actions">
            <div class="dropdown" data-bs-focus="false">
                <button class="btn-create" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                    <i class="ri-add-line"></i><span>Créer</span>
                </button>
                <ul class="dropdown-menu dropdown-menu-end" style="min-width:240px;">
                    <li><h6 class="dropdown-header">CRM</h6></li>
                    @can('clients.create')<li><a class="dropdown-item" href="{{ route('clients.create') }}"><i class="ri-user-add-line"></i> Nouveau client</a></li>@endcan
                    @can('properties.create')<li><a class="dropdown-item" href="{{ route('properties.create') }}"><i class="ri-home-4-line"></i> Nouveau bien</a></li>@endcan
                    @can('projects.create')<li><a class="dropdown-item" href="{{ route('projects.create') }}"><i class="ri-building-line"></i> Nouveau projet</a></li>@endcan
                    @can('transactions.create')<li><a class="dropdown-item" href="{{ route('transactions.create') }}"><i class="ri-exchange-line"></i> Nouvelle transaction</a></li>@endcan
                    @can('appointments.create')<li><a class="dropdown-item" href="{{ route('appointments.create') }}"><i class="ri-calendar-event-line"></i> Nouveau rendez-vous</a></li>@endcan
                    @can('tasks.create')<li><a class="dropdown-item" href="{{ route('tasks.create') }}"><i class="ri-task-line"></i> Nouvelle tâche</a></li>@endcan

                    @if(auth()->user()->canAny(['campaigns.create', 'newsletters.create']) || auth()->user()->can('documents.create'))
                        <li><hr class="dropdown-divider"></li>
                    @endif

                    @if(auth()->user()->canAny(['campaigns.create', 'newsletters.create']))
                        <li><h6 class="dropdown-header">Marketing</h6></li>
                        @can('campaigns.create')<li><a class="dropdown-item" href="{{ route('campaigns.create') }}"><i class="ri-megaphone-line"></i> Nouvelle campagne</a></li>@endcan
                        @can('newsletters.create')<li><a class="dropdown-item" href="{{ route('newsletters.create') }}"><i class="ri-mail-send-line"></i> Nouvelle newsletter</a></li>@endcan
                    @endif

                    @can('documents.create')
                        <li><h6 class="dropdown-header">Documents</h6></li>
                        <li><a class="dropdown-item" href="{{ route('documents.create') }}"><i class="ri-file-add-line"></i> Nouveau document</a></li>
                    @endcan
                </ul>
            </div>

            <button class="icon-btn" type="button" onclick="toggleTheme()" title="Mode clair / sombre">
                <i class="ri-moon-line" id="themeIcon"></i>
            </button>

            @can('inquiries.view')
            <a href="{{ route('inquiries.index', ['status' => 'new']) }}" class="icon-btn position-relative" title="Demandes du portail">
                <i class="ri-mail-send-line"></i>
                @php
                    $newInquiriesQuery = \App\Models\Inquiry::where('status', 'new');
                    if (! Auth::user()->hasAnyRole(['Super Administrateur', 'Administrateur'])) {
                        $newInquiriesQuery->where('assigned_to', Auth::id());
                    }
                    $newInquiriesCount = $newInquiriesQuery->count();
                @endphp
                @if($newInquiriesCount > 0)
                    <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill" style="background:var(--danger); font-size:.62rem;">{{ $newInquiriesCount }}</span>
                @endif
            </a>
            @endcan

            <div class="dropdown">
                <button class="icon-btn position-relative" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                    <i class="ri-notification-3-line"></i>
                    @if(Auth::user()->unreadNotifications->count() > 0)
                        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill" style="background:var(--danger); font-size:.62rem;">{{ Auth::user()->unreadNotifications->count() }}</span>
                    @endif
                </button>
                <ul class="dropdown-menu dropdown-menu-end" style="width:340px; max-height:400px; overflow-y:auto;">
                    <li class="px-2 py-2 d-flex justify-content-between align-items-center">
                        <strong style="font-size:.85rem; color:var(--ink);">Notifications</strong>
                        @if(Auth::user()->unreadNotifications->count() > 0)
                            <form action="{{ route('notifications.read-all') }}" method="POST" class="m-0">
                                @csrf
                                <button type="submit" class="btn btn-link p-0" style="font-size:.75rem; color:var(--ink-muted);">Tout marquer comme lu</button>
                            </form>
                        @endif
                    </li>
                    <li><hr class="dropdown-divider"></li>
                    @forelse(Auth::user()->notifications->take(8) as $notification)
                        <li>
                            <form action="{{ route('notifications.read', $notification->id) }}" method="POST" class="m-0 p-0">
                                @csrf
                                <button type="submit" class="dropdown-item {{ $notification->read_at ? 'opacity-50' : '' }}" style="white-space:normal; width:100%; text-align:left; background:none; border:none; display:flex; align-items:center; gap:8px;">
                                @if($notification->data['type'] === 'appointment_reminder')
                                    <i class="ri-calendar-event-line" style="color:var(--primary);"></i>
                                    <span><strong>RDV {{ $notification->data['timing'] === '1h' ? 'dans 1h' : 'demain' }}</strong> — {{ $notification->data['client_name'] }}</span>
                                @elseif($notification->data['type'] === 'follow_up_reminder')
                                    <i class="ri-phone-line" style="color:var(--warning);"></i>
                                    <span><strong>Relance client</strong> — {{ $notification->data['client_name'] }}</span>
                                @elseif($notification->data['type'] === 'transaction_status_changed')
                                    <i class="ri-exchange-line" style="color:var(--success);"></i>
                                    <span><strong>Transaction {{ $notification->data['new_status_label'] ?? $notification->data['new_status'] }}</strong> — {{ $notification->data['client_name'] ?? '-' }}</span>
                                @endif
                                <div style="font-size:.72rem; color:var(--ink-muted); margin-left:auto;">{{ $notification->created_at->diffForHumans() }}</div>
                                </button>
                            </form>
                        </li>
                    @empty
                        <li class="px-3 py-3 text-center" style="color:var(--ink-muted); font-size:.85rem;">Aucune notification.</li>
                    @endforelse
                </ul>
            </div>

            <div class="dropdown">
                <button class="btn dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                    @php
                        $initials = collect(explode(' ', Auth::user()->name))
                            ->map(fn($part) => strtoupper(substr($part, 0, 1)))
                            ->slice(0, 2)
                            ->implode('');
                    @endphp
                   
                    <span class="d-none d-sm-inline">{{ Auth::user()->name }}</span>
                    <span class="d-sm-none">{{ Auth::user()->name }}</span>
                </button>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li><a class="dropdown-item" href="{{ route('profile.edit') }}"><i class="ri-user-line"></i> Mon profil</a></li>
                    <li><a class="dropdown-item" href="{{ route('security.index') }}"><i class="ri-lock-2-line"></i> Sécurité MFA</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button class="dropdown-item" type="submit"><i class="ri-logout-box-r-line"></i> Déconnexion</button>
                        </form>
                    </li>
                </ul>
            </div>
        </div>
    </header>

    <!-- Main content -->
    <main class="main-wrapper">
        <div class="content-area">
            @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show mb-4" role="alert" style="border-radius:var(--radius-md); border:none; background:var(--primary-soft); color:#065F46; font-size:.9rem;">
                    <i class="ri-checkbox-circle-line me-1"></i> {{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif
            @if(session('error'))
                <div class="alert alert-danger alert-dismissible fade show mb-4" role="alert" style="border-radius:var(--radius-md); border:none; background:#FEF2F2; color:#991B1B; font-size:.9rem;">
                    <i class="ri-error-warning-line me-1"></i> {{ session('error') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif

            @yield('content')
        </div>
    </main>

    <script>
        (function(){
            document.addEventListener('keydown', function(e){
                var isTyping = document.activeElement.tagName === 'INPUT' || document.activeElement.tagName === 'TEXTAREA';
                var isShortcut = e.key === '/' || ((e.ctrlKey || e.metaKey) && (e.key === 'k' || e.key === 'K'));

                if (isShortcut && !isTyping) {
                    var search = document.querySelector('.global-search input');
                    if (search) { e.preventDefault(); search.focus(); }
                }
            });
        })();

        function toggleSidebar(){
            document.getElementById('sidebar').classList.toggle('open');
            document.getElementById('sidebarOverlay').classList.toggle('open');
        }

        function toggleSidebarCollapse(){
            document.body.classList.toggle('sidebar-collapsed');
            var isCollapsed = document.body.classList.contains('sidebar-collapsed');
            try { localStorage.setItem('adminProSidebarCollapsed', isCollapsed ? '1' : '0'); } catch(e){}
        }

        (function(){
            try {
                if (localStorage.getItem('adminProSidebarCollapsed') === '1') {
                    document.body.classList.add('sidebar-collapsed');
                }
            } catch(e){}
        })();

        function toggleSubmenu(button){
            var li = button.closest('.has-submenu');
            var submenu = li.querySelector('.submenu');
            submenu.classList.toggle('open');
            li.classList.toggle('open');
        }

        /* Évite que Bootstrap ou d'autres scripts ne bloquent le premier clic sur les liens du menu Créer */
        (function(){
            document.addEventListener('click', function(e){
                var link = e.target.closest('.dropdown-menu a[href], .sidebar-menu a[href]');
                if (!link) return;

                var href = link.getAttribute('href');
                if (!href || href === '#' || href.startsWith('javascript:')) return;

                // Clic simple sans modificateur : forcer la navigation immédiate
                if (!e.ctrlKey && !e.metaKey && !e.shiftKey && e.button === 0) {
                    window.location.href = href;
                }
            }, true);
        })();
    </script>

    {{-- Gestion du mode clair / sombre --}}
    <script>
        (function(){
            var body = document.body;
            var icon = document.getElementById('themeIcon');
            var currentTheme = body.getAttribute('data-theme') || 'light';
            var effectiveTheme = currentTheme;

            if (effectiveTheme === 'auto') {
                effectiveTheme = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
            }

            function applyTheme(theme) {
                if (theme === 'dark') {
                    body.classList.add('theme-dark');
                    body.setAttribute('data-bs-theme', 'dark');
                    if (icon) { icon.classList.remove('ri-moon-line'); icon.classList.add('ri-sun-line'); }
                } else {
                    body.classList.remove('theme-dark');
                    body.setAttribute('data-bs-theme', 'light');
                    if (icon) { icon.classList.remove('ri-sun-line'); icon.classList.add('ri-moon-line'); }
                }
            }

            applyTheme(effectiveTheme);

            window.toggleTheme = function() {
                var isDark = body.classList.contains('theme-dark');
                var newTheme = isDark ? 'light' : 'dark';
                applyTheme(newTheme);

                var token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
                if (token) {
                    fetch('{{ route("settings.theme.toggle") }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': token,
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({ theme: newTheme })
                    }).catch(function(){});
                }
            };
        })();
    </script>

</body>
</html>
