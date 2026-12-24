<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Admin Dashboard') | AyoKost</title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/css/adminlte.min.css">
    <link rel="icon" href="data:,">
    <style>
        :root {
            --petrol-dark: #234E63;
            --petrol-deeper: #1C4052;
            --petrol-mid: #3A6B82;
            --ice-bg: #D8E8F0;
            --ice-soft: #EBF3F7;
            --card-bg: #FFFFFF;
            --border-soft: #C9DCE6;
            --text-main: #1E3642;
            --text-muted: #647D8A;
            --mint-soft: #DFF2EC;
            --mint-text: #276959;
            --blue-soft: #E1EEF5;
            --blue-text: #295970;
            --peach-soft: #F7EAE4;
            --peach-text: #9A4E3A;
        }
        body {
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, sans-serif;
            color: var(--text-main);
            background-color: var(--ice-bg);
        }
        .content-wrapper {
            background-color: var(--ice-bg) !important;
            padding-bottom: 1.5rem;
        }
        .main-header.navbar {
            background-color: #FFFFFF !important;
            border-bottom: 1px solid var(--border-soft);
            box-shadow: none;
        }
        .main-header .nav-link {
            color: var(--text-main) !important;
        }
        .brand-title-nav {
            color: var(--petrol-dark) !important;
            font-weight: 700;
            letter-spacing: -0.01em;
        }
        /* Calm deep petrol-blue sidebar matching reference */
        .main-sidebar {
            background-color: var(--petrol-dark) !important;
            box-shadow: none !important;
        }
        .brand-link {
            background-color: var(--petrol-dark) !important;
            color: #FFFFFF !important;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1) !important;
            padding: 1.1rem 1rem;
        }
        .sidebar {
            padding-right: 0 !important;
            padding-left: 0.75rem !important;
        }
        .nav-sidebar .nav-item {
            margin-bottom: 4px;
        }
        .nav-sidebar .nav-link {
            border-radius: 999px 0 0 999px !important;
            padding: 0.68rem 1rem !important;
            color: rgba(255, 255, 255, 0.82) !important;
            font-weight: 500;
            font-size: 0.9rem;
            transition: background-color 0.18s ease, color 0.18s ease;
        }
        .nav-sidebar .nav-link:hover {
            background-color: rgba(255, 255, 255, 0.1) !important;
            color: #FFFFFF !important;
        }
        .nav-sidebar .nav-link.active {
            background-color: var(--ice-bg) !important;
            color: var(--petrol-dark) !important;
            font-weight: 700;
            box-shadow: none !important;
        }
        .nav-sidebar .nav-link.active .nav-icon {
            color: var(--petrol-dark) !important;
        }
        .content-header {
            padding: 1.25rem 0.5rem 0.75rem;
        }
        .content-header h1 {
            font-size: 1.45rem;
            font-weight: 700;
            color: var(--text-main);
            letter-spacing: -0.02em;
        }
        /* Soft white panels & cards */
        .overview-panel, .card {
            background: var(--card-bg) !important;
            border: 1px solid var(--border-soft) !important;
            border-radius: 18px !important;
            box-shadow: 0 2px 10px rgba(35, 78, 99, 0.05) !important;
            overflow: hidden;
        }
        .overview-panel {
            padding: 1.25rem 1.35rem;
            margin-bottom: 1.25rem;
        }
        .overview-title {
            font-size: 0.98rem;
            font-weight: 700;
            color: var(--text-main);
            margin-bottom: 1rem;
        }
        /* Inner pastel KPI cards matching reference */
        .kpi-box {
            display: flex;
            align-items: center;
            gap: 0.95rem;
            background: #FFFFFF;
            border: 1px solid var(--border-soft);
            border-radius: 14px;
            padding: 0.95rem 1rem;
            text-decoration: none !important;
            color: inherit !important;
            transition: transform 0.15s ease, border-color 0.15s ease, box-shadow 0.15s ease;
            height: 100%;
        }
        .kpi-box:hover {
            transform: translateY(-2px);
            border-color: var(--petrol-mid);
            box-shadow: 0 6px 16px rgba(35, 78, 99, 0.08);
        }
        .kpi-box.kpi-peach {
            background: #FDF8F6;
            border-color: #E7CFC4;
        }
        .kpi-icon {
            width: 46px;
            height: 46px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.1rem;
            flex-shrink: 0;
        }
        .kpi-icon.mint { background: var(--mint-soft); color: var(--mint-text); }
        .kpi-icon.blue { background: var(--blue-soft); color: var(--blue-text); }
        .kpi-icon.peach { background: var(--peach-soft); color: var(--peach-text); }
        .kpi-value {
            font-size: 1.3rem;
            font-weight: 700;
            color: var(--text-main);
            line-height: 1.2;
        }
        .kpi-label {
            font-size: 0.78rem;
            font-weight: 500;
            color: var(--text-muted);
            margin-top: 2px;
        }
        .card-header {
            background-color: #FFFFFF !important;
            border-bottom: 1px solid #E6F0F5 !important;
            padding: 1rem 1.25rem;
        }
        .card-title {
            font-size: 0.95rem;
            font-weight: 700;
            color: var(--text-main);
        }
        .table thead th {
            border-top: 0;
            border-bottom: 1px solid #E6F0F5;
            font-size: 0.72rem;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: var(--text-muted);
            font-weight: 600;
            background-color: #F7FBFD;
            padding: 0.75rem 1rem;
        }
        .table td {
            vertical-align: middle;
            border-top: 1px solid #EEF5F8;
            padding: 0.85rem 1rem;
            font-size: 0.86rem;
            color: var(--text-main);
        }
        .table-striped tbody tr:nth-of-type(odd) {
            background-color: #FAFDFF;
        }
        code {
            color: var(--petrol-dark) !important;
            background-color: var(--ice-soft);
            padding: 0.22rem 0.5rem;
            border-radius: 6px;
            font-size: 0.78rem;
            font-weight: 600;
        }
        /* Calm pastel badges */
        .badge {
            font-weight: 600;
            padding: 0.36em 0.75em;
            border-radius: 999px;
            font-size: 0.7rem;
            letter-spacing: 0.02em;
        }
        .badge-success {
            background-color: var(--mint-soft) !important;
            color: var(--mint-text) !important;
        }
        .badge-info {
            background-color: var(--blue-soft) !important;
            color: var(--blue-text) !important;
        }
        .badge-warning {
            background-color: var(--peach-soft) !important;
            color: var(--peach-text) !important;
        }
        .badge-danger {
            background-color: #F6E2E2 !important;
            color: #9E3B3B !important;
        }
        .btn-teal, .btn-primary {
            background-color: var(--petrol-dark) !important;
            border-color: var(--petrol-dark) !important;
            color: #FFFFFF !important;
            border-radius: 10px;
            font-weight: 600;
        }
        .btn-teal:hover, .btn-primary:hover {
            background-color: var(--petrol-deeper) !important;
            border-color: var(--petrol-deeper) !important;
        }
        .main-footer {
            background-color: #FFFFFF;
            border-top: 1px solid var(--border-soft);
            color: var(--text-muted);
        }
    </style>
</head>
<body class="hold-transition sidebar-mini layout-fixed">
<div class="wrapper">
    <!-- Navbar -->
    <nav class="main-header navbar navbar-expand navbar-white navbar-light">
        <ul class="navbar-nav">
            <li class="nav-item">
                <a class="nav-link" data-widget="pushmenu" href="#" role="button"><i class="fas fa-bars"></i></a>
            </li>
            <li class="nav-item d-none d-sm-inline-block">
                <a href="{{ route('admin.dashboard') }}" class="nav-link font-weight-bold text-teal">AyoKost Admin Panel</a>
            </li>
        </ul>
        <ul class="navbar-nav ml-auto">
            <li class="nav-item">
                <span class="nav-link text-muted"><i class="fas fa-database mr-1"></i> MySQL Connected</span>
            </li>
        </ul>
    </nav>

    <!-- Main Sidebar Container -->
    <aside class="main-sidebar sidebar-dark-primary elevation-4">
        <a href="{{ route('admin.dashboard') }}" class="brand-link text-center">
            <i class="fas fa-home mr-1"></i>
            <span class="brand-text font-weight-bold">AyoKost Admin</span>
        </a>

        <div class="sidebar">
            <nav class="mt-3">
                <ul class="nav nav-pills nav-sidebar flex-column" data-widget="treeview" role="menu">
                    <li class="nav-item">
                        <a href="{{ route('admin.dashboard') }}" class="nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-tachometer-alt"></i>
                            <p>Dashboard</p>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('admin.kosts') }}" class="nav-link {{ request()->routeIs('admin.kosts') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-building"></i>
                            <p>Data Kost & Lokasi</p>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('admin.bookings') }}" class="nav-link {{ request()->routeIs('admin.bookings') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-users"></i>
                            <p>Data Penyewa</p>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('admin.transactions') }}" class="nav-link {{ request()->routeIs('admin.transactions') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-wallet"></i>
                            <p>Pembayaran Otomatis</p>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('admin.shipping') }}" class="nav-link {{ request()->routeIs('admin.shipping') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-truck"></i>
                            <p>Ekspedisi (Ongkir)</p>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('admin.users') }}" class="nav-link {{ request()->routeIs('admin.users') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-user-shield"></i>
                            <p>Users & Firebase</p>
                        </a>
                    </li>
                </ul>
            </nav>
        </div>
    </aside>

    <!-- Content Wrapper -->
    <div class="content-wrapper">
        <div class="content-header">
            <div class="container-fluid">
                <h1 class="m-0 font-weight-bold">@yield('page_title', 'Dashboard')</h1>
            </div>
        </div>

        <section class="content">
            <div class="container-fluid">
                @if (session('success'))
                    <div class="alert alert-success alert-dismissible fade show">
                        <i class="fas fa-check-circle mr-1"></i> {{ session('success') }}
                        <button type="button" class="close" data-dismiss="alert">&times;</button>
                    </div>
                @endif
                @if ($errors->any())
                    <div class="alert alert-danger">
                        <ul class="mb-0">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @yield('content')
            </div>
        </section>
    </div>

    <footer class="main-footer text-sm">
        <strong>AyoKost Admin Dashboard</strong> &mdash; Laravel {{ app()->version() }} + AdminLTE 3 + MySQL.
    </footer>
</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/js/adminlte.min.js"></script>
</body>
</html>
