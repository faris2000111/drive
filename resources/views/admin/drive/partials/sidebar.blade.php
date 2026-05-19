@php
if (!function_exists('formatBytes')) {
    function formatBytes($bytes, $precision = 2) {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $i = 0;
        while ($bytes >= 1024 && $i < count($units) - 1) {
            $bytes /= 1024;
            $i++;
        }
        return round($bytes, $precision) . ' ' . $units[$i];
    }
}
@endphp

<div class="card border-0 shadow-sm">
  <div class="card-body p-3">
    <nav class="drive-nav">
      <a href="{{ route('admin.drive.index') }}" class="drive-nav__item {{ request()->routeIs('admin.drive.index') && !request('folder') ? 'active' : '' }}">
        <i class="fa fa-hard-drive me-2"></i> Drive Saya
      </a>
      <a href="{{ route('admin.drive.starred') }}" class="drive-nav__item {{ request()->routeIs('admin.drive.starred') ? 'active' : '' }}">
        <i class="fa fa-star me-2"></i> Berbintang
      </a>
      <a href="{{ route('admin.drive.shared') }}" class="drive-nav__item {{ request()->routeIs('admin.drive.shared') ? 'active' : '' }}">
        <i class="fa fa-share-nodes me-2"></i> Dibagikan
      </a>
      <a href="{{ route('admin.drive.trash') }}" class="drive-nav__item {{ request()->routeIs('admin.drive.trash') ? 'active' : '' }}">
        <i class="fa fa-trash me-2"></i> Sampah
      </a>
      <a href="{{ route('admin.drive.gallery') }}" class="drive-nav__item {{ request()->routeIs('admin.drive.gallery') ? 'active' : '' }}">
        <i class="fa fa-images me-2"></i> Gallery
      </a>
      <a href="{{ route('admin.drive.recent') }}" class="drive-nav__item {{ request()->routeIs('admin.drive.recent') ? 'active' : '' }}">
        <i class="fa fa-clock me-2"></i> Terakhir Diakses
      </a>
    </nav>

    <hr class="my-3">

    {{-- Storage Usage --}}
    @php
      $totalUsed = $totalUsed ?? \App\Models\DriveFile::where('user_id', auth()->id())->where('type', 'file')->notTrashed()->sum('size');
      $maxStorage = (int) ($siteSetting->drive_max_storage ?? 5368709120);
      $percentage = $maxStorage > 0 ? min(100, round(($totalUsed / $maxStorage) * 100, 1)) : 0;
    @endphp
    <div class="drive-storage">
      <div class="d-flex align-items-center mb-2">
        <i class="fa fa-cloud me-2 text-muted"></i>
        <small class="text-muted">Penyimpanan</small>
      </div>
      <div class="progress mb-2" style="height: 6px;">
        <div class="progress-bar bg-{{ $percentage > 90 ? 'danger' : ($percentage > 70 ? 'warning' : 'primary') }}"
             style="width: {{ $percentage }}%"></div>
      </div>
      <small class="text-muted">
        {{ formatBytes($totalUsed) }} dari {{ formatBytes($maxStorage) }} digunakan
      </small>
    </div>
  </div>
</div>
