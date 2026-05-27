{{-- Mobile Sidebar — off-canvas overlay, only visible on screens < 1200px --}}
<div class="admin-sidenav-backdrop d-xl-none" id="mobileSidenavBackdrop"></div>

<aside class="sidenav admin-sidenav admin-sidenav--mobile navbar navbar-vertical navbar-expand-xs border-0 border-radius-xl my-3 fixed-start ms-4 d-xl-none"
       id="sidenav-mobile"
       aria-label="Sidebar navigasi mobile"
       aria-hidden="true">
  {{-- Close button inside mobile sidebar --}}
  <button type="button" class="admin-sidenav__close d-xl-none" id="mobileSidenavClose" aria-label="Tutup menu">
    <i class="fas fa-times"></i>
  </button>
  @include('admin.template.partials.sidebar-content', ['sidebarId' => 'mobile'])
</aside>
