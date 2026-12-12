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

<div class="drive-sidebar-card">
  {{-- New Upload Button --}}
  @if (request()->routeIs('admin.drive.index'))
    <button type="button" class="drive-btn-new" id="btnSidebarUpload">
      <i class="fa fa-cloud-arrow-up"></i>
      <span>Upload Baru</span>
    </button>
  @else
    <a href="{{ route('admin.drive.index') }}" class="drive-btn-new text-decoration-none">
      <i class="fa fa-cloud-arrow-up"></i>
      <span>Upload Baru</span>
    </a>
  @endif

  <nav class="drive-nav">
    <a href="{{ route('admin.drive.index') }}" class="drive-nav__item {{ request()->routeIs('admin.drive.index') ? 'active' : '' }}">
      <i class="fa fa-hard-drive"></i>
      <span>Drive Saya</span>
    </a>
    <a href="{{ route('admin.drive.starred') }}" class="drive-nav__item {{ request()->routeIs('admin.drive.starred') ? 'active' : '' }}">
      <i class="fa fa-star"></i>
      <span>Berbintang</span>
    </a>
    <a href="{{ route('admin.drive.shared') }}" class="drive-nav__item {{ request()->routeIs('admin.drive.shared') ? 'active' : '' }}">
      <i class="fa fa-share-nodes"></i>
      <span>Dibagikan</span>
    </a>
    <a href="{{ route('admin.drive.trash') }}" class="drive-nav__item {{ request()->routeIs('admin.drive.trash') ? 'active' : '' }}">
      <i class="fa fa-trash-can"></i>
      <span>Sampah</span>
    </a>

    <div class="drive-nav__divider"></div>

    <a href="{{ route('admin.drive.gallery') }}" class="drive-nav__item {{ request()->routeIs('admin.drive.gallery') ? 'active' : '' }}">
      <i class="fa fa-images"></i>
      <span>Gallery</span>
    </a>
    <a href="{{ route('admin.drive.recent') }}" class="drive-nav__item {{ request()->routeIs('admin.drive.recent') ? 'active' : '' }}">
      <i class="fa fa-clock-rotate-left"></i>
      <span>Terakhir Diakses</span>
    </a>
  </nav>

  {{-- Storage Usage --}}
  @php
    $totalUsed = $totalUsed ?? \App\Models\DriveFile::where('user_id', auth()->id())->where('type', 'file')->notTrashed()->sum('size');
    $maxStorage = (int) ($siteSetting->drive_max_storage ?? 5368709120);
    $percentage = $maxStorage > 0 ? min(100, round(($totalUsed / $maxStorage) * 100, 1)) : 0;
  @endphp
  <div class="drive-storage">
    <div class="drive-storage__header">
      <span class="drive-storage__label">
        <i class="fa fa-cloud"></i>
        <span>Penyimpanan</span>
      </span>
      @if ($maxStorage === 0)
        <span class="drive-storage__badge drive-storage__badge--unlimited">
          <i class="fa fa-infinity me-1"></i>Unlimited
        </span>
      @else
        <span style="font-size: 0.7rem; font-weight: 700; color: {{ $percentage > 90 ? '#ef4444' : ($percentage > 70 ? '#f59e0b' : '#4f46e5') }};">{{ $percentage }}%</span>
      @endif
    </div>
    @if ($maxStorage === 0)
      <div class="drive-storage__bar">
        <div class="drive-storage__fill drive-storage__fill--unlimited"></div>
      </div>
      <div class="drive-storage__meta">
        {{ formatBytes($totalUsed) }} terpakai
      </div>
    @else
      <div class="drive-storage__bar">
        <div class="drive-storage__fill" style="width: {{ $percentage }}%; background: {{ $percentage > 90 ? '#ef4444' : ($percentage > 70 ? '#f59e0b' : '#4f46e5') }};"></div>
      </div>
      <div class="drive-storage__meta">
        {{ formatBytes($totalUsed) }} / {{ formatBytes($maxStorage) }}
      </div>
    @endif
  </div>
</div>
