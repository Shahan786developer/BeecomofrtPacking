<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'Bee Comfort') — Inventory & Sales Management</title>

    <!-- Bootstrap 5.3.3 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <!-- Google Font: Public Sans & JetBrains Mono -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Public+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;600;700&display=swap" rel="stylesheet">

    <!-- TomSelect (served locally so customer search never depends on a CDN) -->
    <link href="{{ asset('vendor/tom-select/tom-select.bootstrap5.min.css') }}" rel="stylesheet">
    <script src="{{ asset('vendor/tom-select/tom-select.complete.min.js') }}"></script>

    <!-- JsBarcode -->
    <script src="https://cdn.jsdelivr.net/npm/jsbarcode@3.11.5/dist/JsBarcode.all.min.js"></script>

    <!-- HTML5 QR & Barcode Camera Scanner -->
    <script src="https://cdn.jsdelivr.net/npm/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>

    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>

    <style>
        :root {
            --bs-font-sans-serif: 'Public Sans', system-ui, -apple-system, sans-serif;
            --bs-primary: #0d6efd;
            --bs-primary-rgb: 13, 110, 253;
        }

        body {
            font-family: var(--bs-font-sans-serif);
            background-color: #f8fafc;
            color: #1e293b;
            font-size: 0.95rem;
        }

        /* 32mm x 22mm Thermal Label */
        .thermal-label-container {
            width: 32mm;
            height: 22mm;
            box-sizing: border-box;
            background: #ffffff;
            color: #000000;
            padding: 0.8mm 1mm;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: space-between;
            overflow: hidden;
            font-family: Arial, sans-serif;
            text-align: center;
            line-height: 1.1;
        }

        /* Clean Minimal Sidebar */
        .sidebar {
            width: 250px;
            min-height: 100vh;
            background: #ffffff;
            border-right: 1px solid #e2e8f0;
            position: fixed;
            top: 0;
            left: 0;
            bottom: 0;
            z-index: 1040;
            transition: all 0.2s ease;
            display: flex;
            flex-direction: column;
            overflow: hidden;
        }

        .sidebar-brand {
            height: 68px;
            flex-shrink: 0;
            display: flex;
            align-items: center;
            padding: 0 1.5rem;
            background: #0d6efd;
            color: #ffffff;
            font-weight: 800;
            font-size: 1.25rem;
            letter-spacing: -0.5px;
            text-decoration: none;
        }

        .sidebar-menu {
            padding: 1.25rem 0.85rem;
            flex: 1 1 auto;
            min-height: 0;
            overflow-y: auto;
            overflow-x: hidden;
            -webkit-overflow-scrolling: touch;
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        .sidebar-menu::-webkit-scrollbar {
            width: 6px;
        }

        .sidebar-menu::-webkit-scrollbar-track {
            background: transparent;
        }

        .sidebar-menu::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 10px;
        }

        .sidebar-menu::-webkit-scrollbar-thumb:hover {
            background: #94a3b8;
        }

        .sidebar > .border-top {
            flex-shrink: 0;
        }

        .menu-label {
            font-size: 0.72rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            color: #94a3b8;
            padding: 0.75rem 0.75rem 0.25rem;
        }

        .sidebar-link {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 0.75rem 1rem;
            font-weight: 600;
            font-size: 0.95rem;
            color: #334155;
            border-radius: 10px;
            text-decoration: none;
            transition: all 0.15s ease;
        }

        .sidebar-link i {
            font-size: 1.25rem;
            color: #64748b;
            transition: color 0.15s ease;
        }

        .sidebar-link:hover {
            color: #0d6efd;
            background-color: #f1f5f9;
        }

        .sidebar-link:hover i {
            color: #0d6efd;
        }

        .sidebar-link.active {
            color: #ffffff;
            background-color: #0d6efd;
            box-shadow: 0 4px 12px rgba(13, 110, 253, 0.28);
        }

        .sidebar-link.active i {
            color: #ffffff;
        }

        .main-wrapper {
            margin-left: 250px;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            transition: all 0.2s ease;
        }

        .top-navbar {
            height: 68px;
            background: #ffffff;
            border-bottom: 1px solid #e2e8f0;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 1.75rem;
            position: sticky;
            top: 0;
            z-index: 1020;
        }

        .content-body {
            padding: 1.75rem;
            flex-grow: 1;
        }

        /* Large Simple Form Controls */
        .form-control, .form-select {
            padding: 0.65rem 0.95rem;
            font-size: 0.95rem;
            border-radius: 8px;
            border-color: #cbd5e1;
        }

        .form-control:focus, .form-select:focus {
            border-color: #93c5fd;
            box-shadow: 0 0 0 0.25rem rgba(13, 110, 253, 0.15);
        }

        .form-label {
            font-weight: 600;
            font-size: 0.88rem;
            color: #334155;
            margin-bottom: 0.35rem;
        }

        /* Clean Card */
        .card {
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.03);
        }

        .card-header {
            background-color: #ffffff;
            border-bottom: 1px solid #e2e8f0;
            padding: 1rem 1.25rem;
            border-top-left-radius: 12px !important;
            border-top-right-radius: 12px !important;
            font-weight: 700;
        }

        /* Clean Tables */
        .table > :not(caption) > * > * {
            padding: 0.85rem 1rem;
        }

        .table thead th {
            font-size: 0.78rem;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            color: #64748b;
            background-color: #f8fafc;
            border-bottom: 1px solid #e2e8f0;
            font-weight: 700;
        }

        /* Buttons */
        .btn {
            font-weight: 600;
            padding: 0.6rem 1.15rem;
            border-radius: 8px;
        }

        .btn-primary {
            background-color: #0d6efd;
            border-color: #0d6efd;
        }

        .btn-primary:hover {
            background-color: #0b5ed7;
            border-color: #0a58ca;
        }

        /* Collapsed / No-Sidebar Mode (Order Booking & Edit Full-Width) */
        body.sidebar-collapsed .sidebar {
            margin-left: -250px;
        }

        body.sidebar-collapsed .main-wrapper {
            margin-left: 0;
        }

        body.sidebar-collapsed .sidebar.show {
            margin-left: 0;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.18);
        }

        @media (max-width: 991.98px) {
            .sidebar {
                margin-left: -250px;
            }
            .sidebar.show {
                margin-left: 0;
                box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
            }
            .main-wrapper {
                margin-left: 0 !important;
            }
        }

        @media print {
            .no-print { display: none !important; }
            .main-wrapper { margin-left: 0 !important; }
            body { background: #ffffff !important; }
        }
    </style>
    @stack('styles')
</head>
<body class="@yield('body_class')">

    <!-- CLEAN LEFT SIDEBAR: 3 PRIMARY PAGES -->
    <aside class="sidebar no-print" id="appSidebar">
        <!-- Brand -->
        <a href="{{ route('products.index') }}" class="sidebar-brand">
            <i class="bi bi-box-seam me-2 fs-4"></i>
            <span>BEE COMFORT</span>
        </a>

        <!-- Main Navigation Links -->
        <div class="sidebar-menu">
            
            <div class="menu-label">Main System</div>

            @if(Auth::user()->canAccessModule('dashboard'))
            <!-- Page 1: Dashboard Overview -->
            <a href="{{ route('dashboard') }}" class="sidebar-link {{ request()->routeIs('dashboard', 'home') ? 'active' : '' }}">
                <i class="bi bi-speedometer2"></i>
                <span>Dashboard</span>
            </a>
            @endif

            @if(Auth::user()->canAccessModule('products'))
            <!-- Page 2: Products & Stock -->
            <a href="{{ route('products.index') }}" class="sidebar-link {{ request()->routeIs('products.*', 'stock.*') ? 'active' : '' }}">
                <i class="bi bi-boxes"></i>
                <span>Products & Stock</span>
            </a>
            @endif

            @if(Auth::user()->canAccessModule('orders'))
            <!-- Page 3: Sale Orders -->
            <a href="{{ route('orders.index') }}" class="sidebar-link {{ request()->routeIs('orders.*') ? 'active' : '' }}">
                <i class="bi bi-journal-check"></i>
                <span>Sale Orders</span>
            </a>
            @endif

            @if(Auth::user()->canAccessModule('sales'))
            <!-- Page 4: Sales Invoices -->
            <a href="{{ route('sales.index') }}" class="sidebar-link {{ request()->routeIs('sales.*') ? 'active' : '' }}">
                <i class="bi bi-receipt"></i>
                <span>Sales Invoices</span>
            </a>
            @endif

            @if(Auth::user()->canAccessModule('returns'))
            <!-- Page 5: Bill Returns -->
            <a href="{{ route('returns.index') }}" class="sidebar-link {{ request()->routeIs('returns.*') ? 'active' : '' }}">
                <i class="bi bi-arrow-counterclockwise"></i>
                <span>Bill Returns</span>
            </a>
            @endif

            @if(Auth::user()->canAccessModule('receipts'))
            <!-- Page 6: Cash Receipts Voucher (CRV) -->
            <a href="{{ route('receipts.index') }}" class="sidebar-link {{ request()->routeIs('receipts.*') ? 'active' : '' }}">
                <i class="bi bi-cash-coin"></i>
                <span>Cash Receipts (CRV)</span>
            </a>
            @endif

            @if(Auth::user()->canAccessModule('customers'))
            <!-- Page 7: Customers & Ledgers -->
            <a href="{{ route('customers.index') }}" class="sidebar-link {{ (request()->routeIs('customers.*') && !request()->routeIs('customers.default-list')) ? 'active' : '' }}">
                <i class="bi bi-people"></i>
                <span>Customers & Ledger</span>
            </a>
            <!-- Page 8: Customer Default List (Aging Recovery) -->
            <a href="{{ route('customers.default-list') }}" class="sidebar-link {{ request()->routeIs('customers.default-list') ? 'active' : '' }}">
                <i class="bi bi-shield-exclamation text-danger"></i>
                <span>Default List</span>
            </a>
            <!-- Page 9: Journal Vouchers (JV) -->
            <a href="{{ route('vouchers.index') }}" class="sidebar-link {{ request()->routeIs('vouchers.*') ? 'active' : '' }}">
                <i class="bi bi-journal-text text-warning"></i>
                <span>Journal Vouchers (JV)</span>
            </a>
            @endif

            <!-- Secondary Links (Tools & Print) -->
            @if(Auth::user()->canAccessModule('barcode') || Auth::user()->canAccessModule('settings'))
            <div class="menu-label mt-4">Overview & Tools</div>

            @if(Auth::user()->canAccessModule('barcode'))
            <a href="{{ route('barcode.index') }}" class="sidebar-link {{ request()->routeIs('barcode.*') ? 'active' : '' }}">
                <i class="bi bi-printer"></i>
                <span>Print Barcode Roll</span>
            </a>
            @endif

            <!-- Settings Accordion / Modal Dropdown -->
            @if(Auth::user()->canAccessModule('settings'))
            <div class="dropdown mt-2">
                <button class="sidebar-link w-100 border-0 bg-transparent text-start dropdown-toggle {{ request()->routeIs('pricing.*', 'categories.*', 'dozens.*') ? 'text-primary' : '' }}" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                    <i class="bi bi-gear"></i>
                    <span>Settings & Config</span>
                </button>
                <ul class="dropdown-menu shadow border-0 p-2">
                    <li><a class="dropdown-item rounded py-2 small fw-semibold" href="{{ route('settings.company') }}"><i class="bi bi-building me-2 text-primary"></i> Company Profile</a></li>
                    <li><a class="dropdown-item rounded py-2 small fw-semibold" href="{{ route('pricing.index') }}"><i class="bi bi-tag me-2 text-primary"></i> Pricing Rules</a></li>
                    <li><a class="dropdown-item rounded py-2 small fw-semibold" href="{{ route('categories.index') }}"><i class="bi bi-folder me-2 text-primary"></i> Product Categories</a></li>
                    <li><a class="dropdown-item rounded py-2 small fw-semibold" href="{{ route('dozens.index') }}"><i class="bi bi-boxes me-2 text-primary"></i> Dozens Units</a></li>
                    <li><a class="dropdown-item rounded py-2 small fw-semibold" href="{{ route('barcode.settings') }}"><i class="bi bi-sliders me-2 text-primary"></i> Printer Settings</a></li>
                </ul>
            </div>
            @endif
            @endif

            <!-- Administration (Super Admin Only) -->
            @if(Auth::user()->isSuperAdmin())
            <div class="menu-label mt-4">Administration</div>
            <a href="{{ route('users.index') }}" class="sidebar-link {{ request()->routeIs('users.*') ? 'active' : '' }}">
                <i class="bi bi-people-gear"></i>
                <span>Users & Permissions</span>
            </a>
            @endif

        </div>

        <!-- Sidebar Footer Status & Logged In User -->
        <div class="p-3 border-top bg-light no-print">
            @auth
            <div class="d-flex align-items-center justify-content-between mb-2 pb-2 border-bottom">
                <div class="d-flex align-items-center gap-2">
                    <span class="rounded-circle {{ Auth::user()->isSuperAdmin() ? 'bg-primary' : 'bg-success' }} text-white d-inline-flex align-items-center justify-content-center fw-bold text-uppercase" style="width: 28px; height: 28px; font-size: 0.75rem;">
                        {{ strtoupper(substr(Auth::user()->name, 0, 2)) }}
                    </span>
                    <div class="lh-1 text-start">
                        <span class="d-block fw-bold text-dark fs-7 text-truncate" style="max-width: 130px;">{{ Auth::user()->name }}</span>
                        <span class="badge {{ Auth::user()->isSuperAdmin() ? 'bg-primary-subtle text-primary border border-primary-subtle' : 'bg-success-subtle text-success border border-success-subtle' }} px-1.5 py-0 mt-0.5" style="font-size: 0.65rem;">
                            {{ Auth::user()->isSuperAdmin() ? 'Super Admin' : 'Staff User' }}
                        </span>
                    </div>
                </div>
                <form method="POST" action="{{ route('logout') }}" class="d-inline">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-outline-danger py-0 px-2 fs-7" title="Logout of System">
                        <i class="bi bi-power"></i>
                    </button>
                </form>
            </div>
            @endauth
            <span class="badge bg-success-subtle text-success border border-success-subtle w-100 py-1">
                <i class="bi bi-check-circle me-1"></i> 32&times;22mm Thermal Active
            </span>
        </div>
    </aside>

    <!-- MAIN CONTENT WRAPPER -->
    <div class="main-wrapper">
        
        <!-- TOP NAVBAR -->
        <header class="top-navbar no-print">
            <div class="d-flex align-items-center">
                <button class="btn btn-outline-secondary btn-sm me-3 d-inline-flex align-items-center gap-1.5 shadow-none" type="button" id="sidebarToggle" title="Toggle Sidebar">
                    <i class="bi bi-layout-sidebar-inset fs-5"></i>
                    <span class="d-none d-md-inline small fw-semibold">Menu</span>
                </button>
                <div class="d-flex align-items-center gap-2 text-secondary small">
                    <a href="{{ route('products.index') }}" class="text-decoration-none text-secondary">
                        <i class="bi bi-house-door"></i>
                    </a>
                    <span>/</span>
                    @yield('breadcrumb')
                </div>
            </div>

            <!-- Header Actions: User Profile -->
            <div class="d-flex align-items-center gap-2">
                @auth
                <!-- User Profile & Logout Dropdown -->
                <div class="dropdown ms-1">
                    <button class="btn btn-light btn-sm border dropdown-toggle d-flex align-items-center gap-2 py-1 px-2.5" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <span class="rounded-circle {{ Auth::user()->isSuperAdmin() ? 'bg-primary' : 'bg-success' }} text-white d-inline-flex align-items-center justify-content-center fw-bold text-uppercase" style="width: 24px; height: 24px; font-size: 0.7rem;">
                            {{ strtoupper(substr(Auth::user()->name, 0, 2)) }}
                        </span>
                        <span class="d-none d-md-inline fw-semibold text-dark small">{{ Auth::user()->name }}</span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow border-0 p-2 mt-1" style="min-width: 200px;">
                        <li class="px-2 py-1.5 border-bottom mb-1">
                            <span class="d-block fw-bold text-dark small">{{ Auth::user()->name }}</span>
                            <span class="badge {{ Auth::user()->isSuperAdmin() ? 'bg-primary-subtle text-primary border border-primary-subtle' : 'bg-success-subtle text-success border border-success-subtle' }} px-1.5 py-0 mb-1" style="font-size: 0.65rem;">
                                {{ Auth::user()->isSuperAdmin() ? 'Super Admin' : 'Staff User' }}
                            </span>
                            <span class="d-block text-secondary fs-7 text-truncate" style="max-width: 180px;">
                                {{ Auth::user()->email ?: (Auth::user()->phone1 ? 'Phone: ' . Auth::user()->phone1 : '') }}
                            </span>
                        </li>
                        @if(Auth::user()->isSuperAdmin())
                        <li>
                            <a class="dropdown-item rounded py-1.5 small text-primary fw-semibold" href="{{ route('users.index') }}">
                                <i class="bi bi-people-gear me-2"></i> Users & Permissions
                            </a>
                        </li>
                        <li><hr class="dropdown-divider my-1"></li>
                        @endif
                        <li>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="dropdown-item rounded py-1.5 small text-danger fw-semibold">
                                    <i class="bi bi-box-arrow-right me-2"></i> Logout
                                </button>
                            </form>
                        </li>
                    </ul>
                </div>
                @endauth
            </div>
        </header>

        <!-- MAIN CONTENT BODY -->
        <main class="content-body">

            <!-- Flash Notifications -->
            @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show shadow-sm border-0 d-flex align-items-center mb-4" role="alert">
                    <i class="bi bi-check-circle-fill fs-5 me-2"></i>
                    <div>{{ session('success') }}</div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif

            @if(session('error'))
                <div class="alert alert-danger alert-dismissible fade show shadow-sm border-0 d-flex align-items-center mb-4" role="alert">
                    <i class="bi bi-exclamation-triangle-fill fs-5 me-2"></i>
                    <div>{{ session('error') }}</div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif

            @if ($errors->any())
                <div class="alert alert-danger alert-dismissible fade show shadow-sm border-0 mb-4" role="alert">
                    <div class="d-flex align-items-center mb-2">
                        <i class="bi bi-exclamation-circle-fill fs-5 me-2"></i>
                        <strong>Please check the following errors:</strong>
                    </div>
                    <ul class="mb-0 ps-4 small">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif

            @yield('content')
        </main>

        <!-- FOOTER -->
        <footer class="bg-white border-top py-3 px-4 text-center text-muted small mt-auto no-print">
            <strong>Bee Comfort</strong> &bull; Simple Inventory, Barcode, Sales and Returns Software
        </footer>

    </div>

    <!-- Bootstrap 5 Bundle JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    <!-- Sidebar Toggle & Searchable Dropdowns -->
    <script>
        const sidebarToggle = document.getElementById('sidebarToggle');
        const appSidebar = document.getElementById('appSidebar');

        if (sidebarToggle && appSidebar) {
            sidebarToggle.addEventListener('click', function(e) {
                e.stopPropagation();
                if (window.innerWidth >= 992) {
                    document.body.classList.toggle('sidebar-collapsed');
                    appSidebar.classList.remove('show');
                } else {
                    appSidebar.classList.toggle('show');
                }
            });

            // Close sidebar when clicking outside on mobile or collapsed view
            document.addEventListener('click', function(e) {
                if (appSidebar.classList.contains('show') && !appSidebar.contains(e.target) && !sidebarToggle.contains(e.target)) {
                    appSidebar.classList.remove('show');
                }
            });
        }

        // -----------------------------------------------------------------
        // Searchable dropdowns (TomSelect)
        // A single initializer used on page load, after every AJAX table
        // refresh, and whenever a dropdown is inserted later. Each select is
        // isolated in its own try/catch so one bad element can never leave the
        // rest of the page with a plain, non-searchable list.
        // -----------------------------------------------------------------
        window.ERP_CUSTOMER_SEARCH_URL = window.ERP_CUSTOMER_SEARCH_URL || '{{ route('api.customers.search') }}';

        window.erpInitSearchableSelects = function (root) {
            if (typeof TomSelect === 'undefined') return;

            var scope = root || document;
            var selects = [];

            if (scope.nodeType === 1 && scope.classList && scope.classList.contains('searchable-select')) {
                selects.push(scope);
            }
            if (scope.querySelectorAll) {
                scope.querySelectorAll('.searchable-select').forEach(function (el) {
                    selects.push(el);
                });
            }

            selects.forEach(function (el) {
                if (!el || el.tomselect) return;

                try {
                    var isCustomerSelect = el.name === 'customer_id' || el.name === 'customer_switch';
                    var isArticleSelect = el.classList.contains('article-select');
                    var config = {
                        // Orders allow typing a brand-new article name, so those
                        // selects must stay creatable. Every other dropdown is
                        // pick-only.
                        create: isArticleSelect,
                        maxOptions: isArticleSelect ? 500 : null,
                        allowEmptyOption: true,
                        sortField: { field: 'text', direction: 'asc' },
                        placeholder: el.getAttribute('placeholder') || 'Search...',
                        searchField: ['text'],
                    };

                    var ts = null;

                    if (isCustomerSelect) {
                        // Customers can be searched by company, owner, city,
                        // code, phone, NTN and STRN. The extra 'search' field is
                        // attached by the endpoint below and also patched onto
                        // the already-rendered options so typing a phone number
                        // filters immediately instead of hiding the customer.
                        config.searchField = ['text', 'search'];

                        // Server-backed live search. This also finds customers
                        // created after this page loaded, so the picker can
                        // never become a stale/static list.
                        config.load = function (query, callback) {
                            if (!query) return callback();

                            var url = window.ERP_CUSTOMER_SEARCH_URL +
                                '?q=' + encodeURIComponent(query);

                            fetch(url, {
                                headers: {
                                    'Accept': 'application/json',
                                    'X-Requested-With': 'XMLHttpRequest'
                                }
                            })
                            .then(function (res) {
                                return res.ok ? res.json() : { results: [] };
                            })
                            .then(function (data) {
                                var results = data.results || [];

                                // Existing <option> elements only contain the
                                // display label. Merge the richer search data
                                // in so code/phone matches are not filtered
                                // back out by TomSelect's scoring.
                                if (ts && typeof ts.updateOption === 'function') {
                                    results.forEach(function (result) {
                                        if (ts.options && ts.options[result.value]) {
                                            ts.updateOption(result.value, result);
                                        }
                                    });
                                }

                                callback(results);
                            })
                            .catch(function () {
                                callback();
                            });
                        };
                        config.shouldLoad = function (query) {
                            return query.length >= 1;
                        };
                    }

                    ts = new TomSelect(el, config);
                } catch (err) {
                    console.warn('Searchable dropdown init failed:', el.name || el.id, err);
                }
            });
        };

        document.addEventListener('DOMContentLoaded', function () {
            window.erpInitSearchableSelects(document);

            // Catch dropdowns rendered after load (quick-add rows, modals, ...)
            if (window.MutationObserver) {
                var observer = new MutationObserver(function (mutations) {
                    mutations.forEach(function (mutation) {
                        mutation.addedNodes.forEach(function (node) {
                            if (node.nodeType !== 1) return;

                            if (node.classList && node.classList.contains('searchable-select')) {
                                window.erpInitSearchableSelects(node.parentNode || document);
                            } else if (node.querySelector && node.querySelector('.searchable-select')) {
                                window.erpInitSearchableSelects(node);
                            }
                        });
                    });
                });

                observer.observe(document.body, { childList: true, subtree: true });
            }
        });

        // Universal Live AJAX Search & Pagination
        document.addEventListener('DOMContentLoaded', function () {
            const tableContainer = document.getElementById('table-container');
            const searchInputs = document.querySelectorAll('input[name="search"]');

            if (!tableContainer || searchInputs.length === 0) return;

            let debounceTimer = null;
            let currentAbortController = null;

            searchInputs.forEach(searchInput => {
                const form = searchInput.closest('form');

                // Let the browser submit the whole form so date, user and
                // customer filters are applied together with the search text.
                if (form) {
                    form.addEventListener('submit', function () {
                        clearTimeout(debounceTimer);
                    });
                }

                // Listen to keystrokes for instant live search. Every filter
                // field in the form is sent too, so results always match what
                // is currently visible in the filter bar.
                searchInput.addEventListener('input', function () {
                    clearTimeout(debounceTimer);
                    const q = this.value;
                    debounceTimer = setTimeout(() => {
                        triggerSearch(q.trim(), form);
                    }, 220);
                });

                // Clear buttons keep their normal link behaviour so every
                // filter (search, dates, user, customer) is reset together.
            });

            // Delegate pagination clicks inside #table-container
            tableContainer.addEventListener('click', function (e) {
                const pageLink = e.target.closest('.pagination a');
                if (pageLink && pageLink.href) {
                    e.preventDefault();
                    fetchPage(pageLink.href);
                }
            });

            function triggerSearch(query, form) {
                const url = new URL(window.location.href);

                if (form) {
                    const data = new FormData(form);

                    data.forEach(function (value, key) {
                        if (value === null) return;
                        const normalized = typeof value === 'string' ? value.trim() : value;
                        if (normalized === '') {
                            url.searchParams.delete(key);
                        } else {
                            url.searchParams.set(key, normalized);
                        }
                    });

                    // A manually selected date range takes precedence over
                    // the "All Dates" shortcut.
                    const hasDate = ['start_date', 'end_date', 'from_date', 'to_date']
                        .some(function (key) {
                            return (data.get(key) || '').toString().trim() !== '';
                        });
                    if (hasDate) {
                        url.searchParams.delete('all_dates');
                    }
                }

                if (query) {
                    url.searchParams.set('search', query);
                } else {
                    url.searchParams.delete('search');
                }
                url.searchParams.delete('page');
                fetchPage(url.toString());
            }

            function fetchPage(url) {
                if (currentAbortController) {
                    currentAbortController.abort();
                }
                currentAbortController = new AbortController();

                tableContainer.style.opacity = '0.55';
                tableContainer.style.pointerEvents = 'none';

                fetch(url, {
                    headers: { 'X-Requested-With': 'XMLHttpRequest' },
                    signal: currentAbortController.signal
                })
                .then(res => res.text())
                .then(html => {
                    window.history.replaceState({}, '', url);

                    const parser = new DOMParser();
                    const doc = parser.parseFromString(html, 'text/html');
                    const newContainer = doc.getElementById('table-container');

                    if (newContainer) {
                        tableContainer.innerHTML = newContainer.innerHTML;
                    } else {
                        tableContainer.innerHTML = html;
                    }

                    // Re-initialize any searchable dropdown inside the freshly
                    // inserted markup; otherwise it falls back to a static list.
                    if (window.erpInitSearchableSelects) {
                        window.erpInitSearchableSelects(tableContainer);
                    }

                    tableContainer.style.opacity = '1';
                    tableContainer.style.pointerEvents = 'auto';
                })
                .catch(err => {
                    if (err.name === 'AbortError') return;
                    console.error('AJAX search error:', err);
                    tableContainer.style.opacity = '1';
                    tableContainer.style.pointerEvents = 'auto';
                });
            }
        });
    </script>

    @stack('scripts')
</body>
</html>
