{{-- Mobile Sidebar — off-canvas overlay, only on screens < 1200px --}}
<div class="admin-sidenav-backdrop d-xl-none" id="mobileSidenavBackdrop"></div>

<aside class="sidenav admin-sidenav admin-sidenav--mobile navbar navbar-vertical navbar-expand-xs border-0 border-radius-xl my-3 fixed-start ms-4 d-xl-none"
       id="sidenav-mobile"
       aria-label="Sidebar navigasi mobile"
       aria-hidden="true">

  {{-- Close button --}}
  <button type="button" class="admin-sidenav__close" id="mobileSidenavClose" aria-label="Tutup menu">
    <i class="fas fa-times"></i>
  </button>

  <div class="admin-sidenav__brand">
    <a class="admin-sidenav__brand-link" href="{{ route('admin.dashboard') }}">
      <span class="admin-sidenav__brand-logo">
        <img src="{{ $siteSetting?->logo_dark_url ?? $siteSetting?->logo_url ?? asset('admin/img/logo-ct-dark.png') }}" alt="logo">
      </span>
      <span class="admin-sidenav__brand-text">
        <strong>{{ $siteSetting?->project_name ?? config('app.name', 'Admin') }}</strong>
        <small>Admin Panel</small>
      </span>
    </a>
  </div>

  <div class="admin-sidenav__body">
    <nav class="admin-sidenav__nav" aria-label="Admin navigation mobile">
      @include('admin.template.sidebar-menu')
    </nav>
  </div>

  <div class="admin-sidenav__footer">
    @include('admin.template.sidebar-user')
  </div>

</aside>
