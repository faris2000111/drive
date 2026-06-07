{{-- Mobile navigation - bottom bar + menu panel, visible on <xl --}}
<div class="d-xl-none">
  <nav class="mobile-bottom-nav" id="mobileBottomNav">
    <a href="{{ route('admin.dashboard') }}" class="mobile-bottom-nav__item {{ request()->routeIs('admin.dashboard') ? 'is-active' : '' }}">
      <i class="fa fa-gauge-high"></i>
      <span>Dashboard</span>
    </a>
    <a href="{{ route('admin.drive.index') }}" class="mobile-bottom-nav__item {{ request()->routeIs('admin.drive.*') ? 'is-active' : '' }}">
      <i class="fa fa-folder-open"></i>
      <span>Drive</span>
    </a>
    <button type="button" class="mobile-bottom-nav__item mobile-bottom-nav__item--menu" id="mobileMenuToggle" aria-label="Buka menu">
      <i class="fa fa-bars"></i>
      <span>Menu</span>
    </button>
    <a href="{{ route('admin.profile.edit') }}" class="mobile-bottom-nav__item {{ request()->routeIs('admin.profile.*') ? 'is-active' : '' }}">
      <i class="fa fa-user"></i>
      <span>Profil</span>
    </a>
    <form action="{{ route('logout') }}" method="POST" class="mobile-bottom-nav__form">
      @csrf
      <button type="submit" class="mobile-bottom-nav__item mobile-bottom-nav__button">
        <i class="fa fa-right-from-bracket"></i>
        <span>Keluar</span>
      </button>
    </form>
  </nav>

  <div class="mobile-menu-overlay" id="mobileMenuOverlay"></div>
  <div class="mobile-menu-panel" id="mobileMenuPanel">
    <div class="mobile-menu-panel__header">
      <div class="mobile-menu-panel__brand">
        <span class="admin-sidenav__brand-logo mobile-menu-panel__logo">
          <img src="{{ $siteSetting?->logo_dark_url ?? $siteSetting?->logo_url ?? asset('admin/img/logo-ct-dark.png') }}" alt="logo">
        </span>
        <strong>{{ $siteSetting?->project_name ?? config('app.name', 'Admin') }}</strong>
      </div>
      <button type="button" class="mobile-menu-panel__close" id="mobileMenuClose" aria-label="Tutup menu">
        <i class="fa fa-times"></i>
      </button>
    </div>
    <div class="mobile-menu-panel__body">
      <nav class="admin-sidenav__nav" aria-label="Admin navigation mobile">
        @include('admin.template.sidebar-menu')
      </nav>
    </div>
  </div>
</div>
