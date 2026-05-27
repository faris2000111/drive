{{-- Sidebar Entry Point — loads menu data, includes both desktop & mobile versions --}}
@php
    use App\Models\AdminMenu;
    use Illuminate\Support\Facades\Schema;

    $sitePublicUrl = url('/');
    $menuTree = Schema::hasTable('admin_menus') ? AdminMenu::getMenuTree(auth()->user()) : [];
@endphp

@include('admin.template.sidebar-desktop', ['sidebarId' => 'desktop', 'menuTree' => $menuTree])
@include('admin.template.sidebar-mobile', ['sidebarId' => 'mobile', 'menuTree' => $menuTree])
