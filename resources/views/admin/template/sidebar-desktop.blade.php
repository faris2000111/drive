{{-- Desktop Sidebar — always visible on screens ≥ 1200px (xl), hidden on mobile --}}
<aside class="sidenav admin-sidenav admin-sidenav--desktop navbar navbar-vertical navbar-expand-xs border-0 border-radius-xl my-3 fixed-start ms-4 d-none d-xl-flex"
       id="sidenav-desktop"
       aria-label="Sidebar navigasi desktop">
  @include('admin.template.partials.sidebar-content', ['sidebarId' => 'desktop'])
</aside>
