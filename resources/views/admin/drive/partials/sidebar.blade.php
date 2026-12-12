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

<div class="card border-0 shadow-sm" style="border-radius: 0.875rem;">
  <div class="card-body p-3">
    {{-- New Upload Button --}}
    <button class="btn btn-primary w-100 mb-3 d-flex align-items-center justify-content-center gap-2" id="btnSidebarUpload" style="border-radius: 2rem; padding: 0.6rem 1rem; font-size: 0.82rem; font-weight: 600; box-shadow: 0 4px 12px rgba(79, 70, 229, 0.25);">
      <i class="fa fa-plus"></i> Upload Baru
    </button>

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
        <i class="fa fa-trash-can me-2"></i> Sampah
      </a>

      <div style="height: 1px; background: #e5e7eb; margin: 0.6rem 0;"></div>

      <a href="{{ route('admin.drive.gallery') }}" class="drive-nav__item {{ request()->routeIs('admin.drive.gallery') ? 'active' : '' }}">
        <i class="fa fa-images me-2"></i> Gallery
      </a>
      <a href="{{ route('admin.drive.recent') }}" class="drive-nav__item {{ request()->routeIs('admin.drive.recent') ? 'active' : '' }}">
        <i class="fa fa-clock-rotate-left me-2"></i> Terakhir Diakses
      </a>
    </nav>

    {{-- Storage Usage --}}
    @php
      $totalUsed = $totalUsed ?? \App\Models\DriveFile::where('user_id', auth()->id())->where('type', 'file')->notTrashed()->sum('size');
      $maxStorage = (int) ($siteSetting->drive_max_storage ?? 5368709120);
      $percentage = $maxStorage > 0 ? min(100, round(($totalUsed / $maxStorage) * 100, 1)) : 0;
    @endphp
    <div class="drive-storage">
      <div style="height: 1px; background: #e5e7eb; margin-bottom: 0.75rem;"></div>
      <div class="d-flex align-items-center justify-content-between mb-2">
        <div class="d-flex align-items-center gap-2">
          <i class="fa fa-cloud" style="color: #9ca3af; font-size: 0.8rem;"></i>
          <span style="font-size: 0.72rem; font-weight: 600; color: #6b7280;">Penyimpanan</span>
        </div>
        @if ($maxStorage === 0)
          <span style="font-size: 0.68rem; font-weight: 700; color: #10b981;"><i class="fa fa-infinity me-1"></i>Unlimited</span>
        @else
          <span style="font-size: 0.68rem; font-weight: 700; color: {{ $percentage > 90 ? '#ef4444' : ($percentage > 70 ? '#f59e0b' : '#4f46e5') }};">{{ $percentage }}%</span>
        @endif
      </div>
      @if ($maxStorage === 0)
        <div class="progress" style="height: 6px; border-radius: 3px; background: #f3f4f6;">
          <div class="progress-bar" style="width: 100%; background: linear-gradient(90deg, #10b981, #3b82f6); opacity: 0.35; border-radius: 3px;"></div>
        </div>
        <div style="font-size: 0.68rem; color: #9ca3af; margin-top: 0.4rem;">
          {{ formatBytes($totalUsed) }} / Unlimited
        </div>
      @else
        <div class="progress" style="height: 6px; border-radius: 3px; background: #f3f4f6;">
          <div class="progress-bar" style="width: {{ $percentage }}%; background: {{ $percentage > 90 ? '#ef4444' : ($percentage > 70 ? '#f59e0b' : '#4f46e5') }}; border-radius: 3px;"></div>
        </div>
        <div style="font-size: 0.68rem; color: #9ca3af; margin-top: 0.4rem;">
          {{ formatBytes($totalUsed) }} / {{ formatBytes($maxStorage) }}
        </div>
      @endif
    </div>
  </div>
</div>
