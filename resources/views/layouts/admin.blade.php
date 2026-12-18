@extends('layouts.app')

@push('styles')
<style>
    body {
        background-color: #f1f5f9 !important;
    }
    .admin-shell {
        min-height: 100dvh;
        display: flex;
        background-color: #f1f5f9;
    }
    .admin-sidebar {
        position: fixed;
        top: 0;
        left: 0;
        bottom: 0;
        width: 15.9375rem;
        z-index: 1040;
        background: linear-gradient(180deg, #02437a 0%, #012b50 100%);
        color: #f8fafc;
        display: flex;
        flex-direction: column;
        padding: 1.5rem 1rem;
        box-shadow: 4px 0 24px rgba(2, 67, 122, 0.14);
        overflow-y: auto;
        transition: transform 0.25s cubic-bezier(0.22, 1, 0.36, 1);
    }
    .sidebar-close-btn {
        position: absolute;
        top: 0.85rem;
        right: 0.85rem;
        width: 2.125rem;
        height: 2.125rem;
        border-radius: 0.65rem;
        border: 1px solid rgba(255, 255, 255, 0.24);
        background: rgba(255, 255, 255, 0.1);
        color: #ffffff;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.1rem;
        cursor: pointer;
        transition: background-color 0.15s ease;
    }
    .sidebar-close-btn:hover {
        background: rgba(163, 35, 142, 0.65);
    }
    .sidebar-backdrop {
        position: fixed;
        inset: 0;
        z-index: 1035;
        background: rgba(1, 27, 80, 0.5);
        backdrop-filter: blur(2px);
        opacity: 0;
        pointer-events: none;
        transition: opacity 0.22s ease;
    }
    .sidebar-backdrop.is-open {
        opacity: 1;
        pointer-events: auto;
    }
    .sidebar-toggle-btn {
        width: 2.625rem;
        height: 2.625rem;
        border-radius: 0.8rem;
        border: 1px solid #cbd5e1;
        background: linear-gradient(180deg, #ffffff 0%, #f8fafc 100%);
        color: #02437a;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.3rem;
        flex-shrink: 0;
        box-shadow: 0 3px 10px rgba(2, 67, 122, 0.08);
        cursor: pointer;
        transition: border-color 0.15s ease, color 0.15s ease, transform 0.12s ease;
    }
    .sidebar-toggle-btn:hover {
        border-color: #a3238e;
        color: #a3238e;
        transform: translateY(-1px);
    }
    .sidebar-logo-box {
        background: #ffffff;
        border-radius: 1rem;
        padding: 0.65rem 0.9rem;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto 0.75rem;
        box-shadow: 0 8px 20px rgba(0, 0, 0, 0.22);
        max-width: 12.2rem;
    }
    .sidebar-logo-box img {
        max-height: 2.75rem;
        width: auto;
        max-width: 100%;
        object-fit: contain;
    }
    .sidebar-portal-pill {
        display: inline-block;
        font-family: 'Fredoka', 'Plus Jakarta Sans', sans-serif;
        font-size: 0.68rem;
        letter-spacing: 0.08em;
        font-weight: 500;
        padding: 0.25rem 0.85rem;
        border-radius: 999px;
        background: rgba(24, 168, 150, 0.2);
        color: #99f6e4;
        border: 1px solid rgba(24, 168, 150, 0.45);
    }
    .sidebar-nav {
        margin-top: 1.75rem;
        flex-grow: 1;
    }
    .sidebar-link {
        display: flex;
        align-items: center;
        gap: 0.75rem;
        padding: 0.76rem 1rem;
        border-radius: 0.8rem;
        color: rgba(255, 255, 255, 0.86);
        text-decoration: none;
        font-size: 1rem;
        font-weight: 500;
        margin-bottom: 0.45rem;
        transition: background-color 0.15s ease, color 0.15s ease, transform 0.12s ease;
    }
    .sidebar-link:hover {
        background-color: rgba(255, 255, 255, 0.12);
        color: #ffffff;
    }
    .sidebar-link.active {
        background: linear-gradient(90deg, #a3238e 0%, #c94bb4 100%);
        color: #ffffff;
        box-shadow: 0 6px 16px rgba(163, 35, 142, 0.4);
    }
    .sidebar-logout-btn {
        width: 100%;
        border: 1px solid rgba(255, 255, 255, 0.24);
        background: rgba(255, 255, 255, 0.08);
        color: #f8fafc;
        padding: 0.68rem 1rem;
        border-radius: 0.8rem;
        font-size: 0.98rem;
        font-weight: 500;
        transition: background-color 0.15s ease, border-color 0.15s ease;
    }
    .sidebar-logout-btn:hover {
        background: rgba(220, 53, 69, 0.28);
        border-color: rgba(248, 113, 113, 0.65);
        color: #ffffff;
    }
    .admin-main {
        flex-grow: 1;
        margin-left: 15.9375rem;
        padding: 1.5rem;
        min-width: 0;
        width: calc(100% - 15.9375rem);
    }
    .topbar-card {
        background: #ffffff;
        border-radius: 1.15rem;
        padding: 1rem 1.35rem;
        border: 1px solid #e2e8f0;
        box-shadow: 0 6px 20px rgba(2, 67, 122, 0.05);
        margin-bottom: 1.25rem;
    }
    .admin-profile-pill {
        display: flex;
        align-items: center;
        gap: 0.65rem;
        padding: 0.35rem 0.85rem;
        border: 1px solid rgba(163, 35, 142, 0.18);
        border-radius: 0.85rem;
        background: rgba(163, 35, 142, 0.05);
    }
    .stat-card {
        background: #ffffff;
        border-radius: 1.15rem;
        padding: 1.25rem 1.4rem;
        border: 1px solid #e2e8f0;
        border-bottom: 4px solid rgba(2, 67, 122, 0.18);
        box-shadow: 0 6px 20px rgba(2, 67, 122, 0.05);
        display: flex;
        align-items: center;
        gap: 1rem;
    }
    .stat-icon {
        width: 3.25rem;
        height: 3.25rem;
        border-radius: 0.9rem;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.4rem;
        flex-shrink: 0;
    }
    input[type="file"].form-control::file-selector-button,
    input[type="file"].form-control::-webkit-file-upload-button {
        background-color: #02437a !important;
        color: #ffffff !important;
        border: none;
        padding: 0.42rem 0.9rem;
        margin-right: 0.75rem;
        border-radius: 0.45rem;
        font-weight: 600;
        cursor: pointer;
        transition: background-color 0.15s ease;
    }
    input[type="file"].form-control:hover:not(:disabled):not([readonly])::file-selector-button,
    input[type="file"].form-control:hover:not(:disabled):not([readonly])::-webkit-file-upload-button,
    input[type="file"].form-control:focus::file-selector-button {
        background-color: #01315a !important;
        color: #ffffff !important;
    }
    @media (max-width: 991.98px) {
        .admin-sidebar {
            width: min(275px, 84vw);
            padding: 1.5rem 1rem;
            transform: translateX(-105%);
        }
        .admin-sidebar.is-open {
            transform: translateX(0);
        }
        .admin-main {
            margin-left: 0;
            width: 100%;
            padding: 1rem;
        }
    }
</style>
@stack('admin_styles')
@endpush

@section('content')
<div class="admin-shell">
    <div id="sidebarBackdrop" class="sidebar-backdrop d-lg-none" aria-hidden="true"></div>

    <!-- Left Fixed Sidebar (Slide-over Drawer on Mobile/Tablet) -->
    <aside id="adminSidebar" class="admin-sidebar" aria-label="Admin Navigation">
        <button type="button" id="sidebarCloseBtn" class="sidebar-close-btn d-lg-none" aria-label="Close Menu">
            <i class="bi bi-x-lg"></i>
        </button>

        <div class="text-center">
            <div class="sidebar-logo-box">
                <img src="{{ asset('images/logos.png') }}" alt="Zypcare Lifesciences Private Limited and Svizera Health Care" draggable="false">
            </div>
            <div>
                <span class="sidebar-portal-pill">ADMIN PORTAL</span>
            </div>
        </div>

        <nav class="sidebar-nav">
            <a href="{{ route('admin.dashboard') }}" class="sidebar-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
                <i class="bi bi-graph-up-arrow"></i>
                <span>Dashboard</span>
            </a>
            <a href="{{ route('admin.doctors.index') }}" class="sidebar-link {{ request()->routeIs('admin.doctors.index') ? 'active' : '' }}">
                <i class="bi bi-people-fill"></i>
                <span>Doctor Registrations</span>
            </a>
            <a href="{{ route('admin.pairs.index') }}" class="sidebar-link {{ request()->routeIs('admin.pairs.*') ? 'active' : '' }}">
                <i class="bi bi-diagram-3-fill"></i>
                <span>Match Pairs</span>
            </a>
            <a href="{{ route('admin.settings.edit') }}" class="sidebar-link {{ request()->routeIs('admin.settings.*') ? 'active' : '' }}">
                <i class="bi bi-gear-fill"></i>
                <span>Site Settings</span>
            </a>
        </nav>

        <div class="mt-3 pt-3 border-top border-light border-opacity-10">
            <form action="{{ route('admin.logout') }}" method="POST">
                @csrf
                <button type="submit" class="sidebar-logout-btn">
                    <i class="bi bi-box-arrow-right me-2"></i>Logout
                </button>
            </form>
        </div>
    </aside>

    <!-- Main Content -->
    <main class="admin-main">
        <!-- Top Header Card -->
        <div class="topbar-card d-flex flex-wrap justify-content-between align-items-start align-items-sm-center gap-3">
            <div class="d-flex align-items-center gap-2 gap-sm-3 flex-grow-1 min-w-0" style="max-width: 100%;">
                <button type="button" id="sidebarToggleBtn" class="sidebar-toggle-btn d-lg-none" aria-label="Open Navigation Menu" aria-controls="adminSidebar" aria-expanded="false">
                    <i class="bi bi-list"></i>
                </button>
                <div class="flex-grow-1 min-w-0">
                    <h4 class="font-display fw-semibold mb-0 text-dark text-wrap">@yield('page_title', 'Dashboard')</h4>
                    <div class="text-secondary small text-wrap" style="overflow-wrap: break-word;">@yield('page_subtitle', 'Doctor registrations overview')</div>
                </div>
            </div>

            <div class="admin-profile-pill">
                <div class="rounded-2 p-2 d-flex align-items-center justify-content-center" style="background: rgba(163, 35, 142, 0.12); color: #a3238e;">
                    <i class="bi bi-person-badge-fill"></i>
                </div>
                <div class="lh-sm">
                    <div class="fw-semibold small text-dark">Main Admin</div>
                    <div class="fw-bold" style="font-size: 0.7rem; color: #a3238e;">ADMIN</div>
                </div>
            </div>
        </div>

        @yield('admin_content')
    </main>
</div>
@endsection

@push('scripts')
<script>
    (function () {
        const sidebar = document.getElementById('adminSidebar');
        const backdrop = document.getElementById('sidebarBackdrop');
        const toggleBtn = document.getElementById('sidebarToggleBtn');
        const closeBtn = document.getElementById('sidebarCloseBtn');

        if (!sidebar || !backdrop || !toggleBtn) return;

        function setSidebarOpen(open) {
            sidebar.classList.toggle('is-open', open);
            backdrop.classList.toggle('is-open', open);
            toggleBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
            document.body.style.overflow = open ? 'hidden' : '';
        }

        toggleBtn.addEventListener('click', function () {
            setSidebarOpen(!sidebar.classList.contains('is-open'));
        });

        backdrop.addEventListener('click', function () {
            setSidebarOpen(false);
        });

        if (closeBtn) {
            closeBtn.addEventListener('click', function () {
                setSidebarOpen(false);
            });
        }

        sidebar.querySelectorAll('.sidebar-link').forEach(function (link) {
            link.addEventListener('click', function () {
                if (window.innerWidth < 992) {
                    setSidebarOpen(false);
                }
            });
        });

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && sidebar.classList.contains('is-open')) {
                setSidebarOpen(false);
            }
        });

        window.addEventListener('resize', function () {
            if (window.innerWidth >= 992 && sidebar.classList.contains('is-open')) {
                setSidebarOpen(false);
            }
        });
    })();
</script>
@stack('admin_scripts')
@endpush
