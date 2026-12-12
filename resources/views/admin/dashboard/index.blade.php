@extends('admin.template.main')

@section('title', 'Dashboard')
@section('page_title', 'Dashboard')

@push('styles')
<style>
  .dash-card { border: 0; border-radius: 0.875rem; transition: transform 0.2s, box-shadow 0.2s; overflow: hidden; }
  .dash-card:hover { transform: translateY(-3px); box-shadow: 0 8px 24px rgba(0,0,0,0.08); }
  .dash-stat { padding: 1.25rem; display: flex; align-items: center; gap: 1rem; }
  .dash-stat__icon { width: 52px; height: 52px; border-radius: 0.875rem; display: flex; align-items: center; justify-content: center; font-size: 1.2rem; color: #fff; flex-shrink: 0; }
  .dash-stat__value { font-size: 1.5rem; font-weight: 800; color: #1f2937; line-height: 1.1; }
  .dash-stat__label { font-size: 0.72rem; color: #6b7280; font-weight: 500; text-transform: uppercase; letter-spacing: 0.03em; }
  .dash-storage { padding: 1.25rem; }
  .dash-storage__bar { height: 10px; border-radius: 5px; background: #f3f4f6; overflow: hidden; margin: 0.75rem 0; }
  .dash-storage__fill { height: 100%; border-radius: 5px; transition: width 0.6s ease; }
  .dash-recent-file { display: flex; align-items: center; gap: 0.75rem; padding: 0.6rem 0; border-bottom: 1px solid #f3f4f6; }
  .dash-recent-file:last-child { border-bottom: none; }
  .dash-recent-file__icon { width: 36px; height: 36px; border-radius: 0.5rem; background: #f3f4f6; display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
  .dash-recent-file__name { font-size: 0.8rem; font-weight: 600; color: #1f2937; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
  .dash-recent-file__meta { font-size: 0.68rem; color: #9ca3af; }
  .dash-activity-item { display: flex; gap: 0.75rem; padding: 0.6rem 0; border-bottom: 1px solid #f3f4f6; }
  .dash-activity-item:last-child { border-bottom: none; }
  .dash-activity-item__dot { width: 8px; height: 8px; border-radius: 50%; margin-top: 6px; flex-shrink: 0; }
  .dash-activity-item__text { font-size: 0.78rem; color: #374151; }
  .dash-activity-item__time { font-size: 0.68rem; color: #9ca3af; }
  .dash-type-item { display: flex; align-items: center; justify-content: space-between; padding: 0.5rem 0; border-bottom: 1px solid #f9fafb; }
  .dash-type-item:last-child { border-bottom: none; }
  .dash-greeting { font-size: 1.5rem; font-weight: 800; color: #1f2937; margin-bottom: 0.25rem; }
  .dash-greeting-sub { font-size: 0.85rem; color: #6b7280; }
</style>
@endpush

@php
function dashFormatBytes($bytes) {
    $units = ['B', 'KB', 'MB', 'GB', 'TB'];
    $i = 0;
    while ($bytes >= 1024 && $i < count($units) - 1) { $bytes /= 1024; $i++; }
    return round($bytes, 2) . ' ' . $units[$i];
}
@endphp

@section('content')
  {{-- Greeting --}}
  <div class="mb-4">
    @php
      $hour = now()->hour;
      $greeting = $hour < 12 ? 'Selamat Pagi' : ($hour < 17 ? 'Selamat Siang' : 'Selamat Malam');
    @endphp
    <div class="dash-greeting">{{ $greeting }}, {{ auth()->user()->name }} 👋</div>
    <div class="dash-greeting-sub">Berikut ringkasan drive dan aktivitas kamu hari ini.</div>
  </div>

  {{-- Stats Cards --}}
  <div class="row g-3 mb-4">
    <div class="col-xl-2 col-md-4 col-6">
      <div class="card dash-card shadow-sm">
        <div class="dash-stat">
          <div class="dash-stat__icon" style="background: linear-gradient(135deg, #3b82f6, #2563eb);">
            <i class="fa fa-file"></i>
          </div>
          <div>
            <div class="dash-stat__value">{{ number_format($myFiles) }}</div>
            <div class="dash-stat__label">File</div>
          </div>
        </div>
      </div>
    </div>
    <div class="col-xl-2 col-md-4 col-6">
      <div class="card dash-card shadow-sm">
        <div class="dash-stat">
          <div class="dash-stat__icon" style="background: linear-gradient(135deg, #f59e0b, #d97706);">
            <i class="fa fa-folder"></i>
          </div>
          <div>
            <div class="dash-stat__value">{{ number_format($myFolders) }}</div>
            <div class="dash-stat__label">Folder</div>
          </div>
        </div>
      </div>
    </div>
    <div class="col-xl-2 col-md-4 col-6">
      <div class="card dash-card shadow-sm">
        <div class="dash-stat">
          <div class="dash-stat__icon" style="background: linear-gradient(135deg, #10b981, #059669);">
            <i class="fa fa-database"></i>
          </div>
          <div>
            <div class="dash-stat__value">{{ dashFormatBytes($myStorage) }}</div>
            <div class="dash-stat__label">Storage</div>
          </div>
        </div>
      </div>
    </div>
    <div class="col-xl-2 col-md-4 col-6">
      <div class="card dash-card shadow-sm">
        <div class="dash-stat">
          <div class="dash-stat__icon" style="background: linear-gradient(135deg, #8b5cf6, #7c3aed);">
            <i class="fa fa-share-nodes"></i>
          </div>
          <div>
            <div class="dash-stat__value">{{ number_format($myShares) }}</div>
            <div class="dash-stat__label">Dibagikan</div>
          </div>
        </div>
      </div>
    </div>
    <div class="col-xl-2 col-md-4 col-6">
      <div class="card dash-card shadow-sm">
        <div class="dash-stat">
          <div class="dash-stat__icon" style="background: linear-gradient(135deg, #ef4444, #dc2626);">
            <i class="fa fa-trash"></i>
          </div>
          <div>
            <div class="dash-stat__value">{{ number_format($myTrashed) }}</div>
            <div class="dash-stat__label">Sampah</div>
          </div>
        </div>
      </div>
    </div>
    <div class="col-xl-2 col-md-4 col-6">
      <div class="card dash-card shadow-sm">
        <div class="dash-storage">
          @if ($maxStorage === 0)
            <div class="d-flex justify-content-between align-items-center">
              <span style="font-size:0.7rem;font-weight:600;color:#6b7280;">PENYIMPANAN</span>
              <span style="font-size:0.7rem;font-weight:800;color:#10b981;"><i class="fa fa-infinity me-1"></i>Unlimited</span>
            </div>
            <div class="dash-storage__bar">
              <div class="dash-storage__fill" style="width:100%;background:linear-gradient(90deg,#10b981,#3b82f6);opacity:0.35;"></div>
            </div>
            <div style="font-size:0.65rem;color:#9ca3af;">{{ dashFormatBytes($myStorage) }} / Unlimited</div>
          @else
            <div class="d-flex justify-content-between align-items-center">
              <span style="font-size:0.7rem;font-weight:600;color:#6b7280;">PENYIMPANAN</span>
              <span style="font-size:0.75rem;font-weight:800;color:{{ $storagePercentage > 90 ? '#ef4444' : ($storagePercentage > 70 ? '#f59e0b' : '#4f46e5') }};">{{ $storagePercentage }}%</span>
            </div>
            <div class="dash-storage__bar">
              <div class="dash-storage__fill" style="width:{{ $storagePercentage }}%;background:{{ $storagePercentage > 90 ? '#ef4444' : ($storagePercentage > 70 ? '#f59e0b' : '#4f46e5') }};"></div>
            </div>
            <div style="font-size:0.65rem;color:#9ca3af;">{{ dashFormatBytes($myStorage) }} / {{ dashFormatBytes($maxStorage) }}</div>
          @endif
        </div>
      </div>
    </div>
  </div>

  <div class="row g-4">
    {{-- Upload Chart (7 days) --}}
    <div class="col-lg-8">
      <div class="card border-0 shadow-sm" style="border-radius:0.875rem;">
        <div class="card-body">
          <div class="d-flex justify-content-between align-items-center mb-3">
            <div>
              <h6 class="fw-bold mb-0">Upload 7 Hari Terakhir</h6>
              <small class="text-muted">Jumlah file yang kamu upload per hari</small>
            </div>
            <a href="{{ route('admin.drive.index') }}" class="btn btn-sm btn-outline-primary">
              <i class="fa fa-hard-drive me-1"></i> Buka Drive
            </a>
          </div>
          <canvas id="dashUploadChart" height="100"></canvas>
        </div>
      </div>
    </div>

    {{-- File Type Breakdown --}}
    <div class="col-lg-4">
      <div class="card border-0 shadow-sm h-100" style="border-radius:0.875rem;">
        <div class="card-body">
          <h6 class="fw-bold mb-3">Tipe File</h6>
          @if ($typeBreakdown->isEmpty())
            <p class="text-muted text-sm text-center py-3">Belum ada file.</p>
          @else
            @foreach ($typeBreakdown as $type)
              @php
                $ext = $type->extension ?: '—';
                $pct = $myStorage > 0 ? round(($type->total_size / $myStorage) * 100) : 0;
                $color = match(true) {
                    in_array($ext, ['jpg','jpeg','png','gif','webp','svg']) => '#06b6d4',
                    in_array($ext, ['pdf']) => '#ef4444',
                    in_array($ext, ['doc','docx']) => '#3b82f6',
                    in_array($ext, ['mp4','avi','mov']) => '#f59e0b',
                    in_array($ext, ['zip','rar','7z']) => '#6b7280',
                    default => '#8b5cf6',
                };
              @endphp
              <div class="dash-type-item">
                <div class="d-flex align-items-center gap-2">
                  <div style="width:10px;height:10px;border-radius:3px;background:{{ $color }};"></div>
                  <span style="font-size:0.78rem;font-weight:600;">{{ strtoupper($ext) }}</span>
                  <span style="font-size:0.68rem;color:#9ca3af;">{{ $type->count }} file</span>
                </div>
                <span style="font-size:0.75rem;font-weight:700;color:#374151;">{{ dashFormatBytes($type->total_size) }}</span>
              </div>
            @endforeach
          @endif
        </div>
      </div>
    </div>
  </div>

  <div class="row g-4 mt-1">
    {{-- Recent Files --}}
    <div class="col-lg-4">
      <div class="card border-0 shadow-sm h-100" style="border-radius:0.875rem;">
        <div class="card-body">
          <div class="d-flex justify-content-between align-items-center mb-3">
            <h6 class="fw-bold mb-0">File Terbaru</h6>
            <a href="{{ route('admin.drive.recent') }}" class="text-sm text-primary text-decoration-none">Lihat semua →</a>
          </div>
          @if ($recentFiles->isEmpty())
            <p class="text-muted text-sm text-center py-3">Belum ada file.</p>
          @else
            @foreach ($recentFiles as $file)
              <div class="dash-recent-file">
                <div class="dash-recent-file__icon">
                  <i class="fa {{ $file->icon }} {{ $file->icon_color }}" style="font-size:0.85rem;"></i>
                </div>
                <div style="min-width:0;flex:1;">
                  <div class="dash-recent-file__name">{{ $file->name }}</div>
                  <div class="dash-recent-file__meta">{{ $file->human_size }} • {{ $file->created_at->diffForHumans() }}</div>
                </div>
              </div>
            @endforeach
          @endif
        </div>
      </div>
    </div>

    {{-- Drive Activity --}}
    <div class="col-lg-4">
      <div class="card border-0 shadow-sm h-100" style="border-radius:0.875rem;">
        <div class="card-body">
          <h6 class="fw-bold mb-3">Aktivitas Drive</h6>
          @if ($driveActivity->isEmpty())
            <p class="text-muted text-sm text-center py-3">Belum ada aktivitas.</p>
          @else
            @foreach ($driveActivity as $act)
              <div class="dash-activity-item">
                <div class="dash-activity-item__dot" style="background: {{ match($act->action) { 'uploaded' => '#3b82f6', 'downloaded' => '#10b981', 'trashed' => '#ef4444', 'shared' => '#8b5cf6', default => '#9ca3af' } }};"></div>
                <div style="min-width:0;flex:1;">
                  <div class="dash-activity-item__text">
                    {{ $act->action_label }}
                    @if ($act->file)
                      <strong>{{ \Illuminate\Support\Str::limit($act->file->name, 25) }}</strong>
                    @endif
                  </div>
                  <div class="dash-activity-item__time">{{ $act->created_at->diffForHumans() }}</div>
                </div>
              </div>
            @endforeach
          @endif
        </div>
      </div>
    </div>

    {{-- Admin Activity Log --}}
    <div class="col-lg-4">
      <div class="card border-0 shadow-sm h-100" style="border-radius:0.875rem;">
        <div class="card-body">
          <h6 class="fw-bold mb-3">Log Admin</h6>
          @if ($recentActivity->isEmpty())
            <p class="text-muted text-sm text-center py-3">Belum ada log.</p>
          @else
            @foreach ($recentActivity as $log)
              <div class="dash-activity-item">
                <div class="dash-activity-item__dot" style="background: {{ match($log->action) { 'created' => '#10b981', 'updated' => '#3b82f6', 'deleted' => '#ef4444', default => '#9ca3af' } }};"></div>
                <div style="min-width:0;flex:1;">
                  <div class="dash-activity-item__text">{{ $log->description ?? $log->action_label }}</div>
                  <div class="dash-activity-item__time">{{ $log->user?->name ?? '—' }} • {{ $log->created_at?->diffForHumans() }}</div>
                </div>
              </div>
            @endforeach
          @endif
        </div>
      </div>
    </div>
  </div>

  {{-- Global Stats (Superadmin only) --}}
  @if ($globalStats)
    <div class="row g-3 mt-3">
      <div class="col-12">
        <div class="card border-0 shadow-sm" style="border-radius:0.875rem;background:linear-gradient(135deg,#1e293b,#334155);">
          <div class="card-body py-3">
            <div class="d-flex align-items-center justify-content-between flex-wrap gap-3">
              <div>
                <span style="font-size:0.7rem;text-transform:uppercase;letter-spacing:0.05em;color:#94a3b8;font-weight:600;">STATISTIK GLOBAL (ADMIN)</span>
              </div>
              <div class="d-flex gap-4 flex-wrap">
                <div class="text-center">
                  <div style="font-size:1.25rem;font-weight:800;color:#fff;">{{ number_format($globalStats['total_users']) }}</div>
                  <div style="font-size:0.68rem;color:#94a3b8;">Users</div>
                </div>
                <div class="text-center">
                  <div style="font-size:1.25rem;font-weight:800;color:#fff;">{{ number_format($globalStats['total_files']) }}</div>
                  <div style="font-size:0.68rem;color:#94a3b8;">Total File</div>
                </div>
                <div class="text-center">
                  <div style="font-size:1.25rem;font-weight:800;color:#fff;">{{ dashFormatBytes($globalStats['total_storage']) }}</div>
                  <div style="font-size:0.68rem;color:#94a3b8;">Total Storage</div>
                </div>
                <div class="text-center">
                  <div style="font-size:1.25rem;font-weight:800;color:#fff;">{{ number_format($globalStats['active_shares']) }}</div>
                  <div style="font-size:0.68rem;color:#94a3b8;">Active Shares</div>
                </div>
              </div>
              <a href="{{ route('admin.drive.admin-panel.index') }}" class="btn btn-sm btn-light">
                <i class="fa fa-chart-pie me-1"></i> Detail
              </a>
            </div>
          </div>
        </div>
      </div>
    </div>
  @endif
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
  var ctx = document.getElementById('dashUploadChart');
  if (ctx && typeof Chart !== 'undefined') {
    var data = @json($weeklyUploads);

    // Fill missing days
    var labels = [];
    var counts = [];
    for (var i = 6; i >= 0; i--) {
      var d = new Date();
      d.setDate(d.getDate() - i);
      var dateStr = d.toISOString().split('T')[0];
      labels.push(d.toLocaleDateString('id-ID', { weekday: 'short', day: 'numeric' }));
      var found = data.find(function(item) { return item.date === dateStr; });
      counts.push(found ? found.count : 0);
    }

    new Chart(ctx, {
      type: 'bar',
      data: {
        labels: labels,
        datasets: [{
          label: 'File diupload',
          data: counts,
          backgroundColor: 'rgba(79, 70, 229, 0.8)',
          borderRadius: 6,
          borderSkipped: false,
          barThickness: 28,
        }]
      },
      options: {
        responsive: true,
        plugins: { legend: { display: false } },
        scales: {
          x: { grid: { display: false }, ticks: { font: { size: 11 } } },
          y: { beginAtZero: true, ticks: { stepSize: 1, font: { size: 11 } }, grid: { color: '#f3f4f6' } }
        }
      }
    });
  }
});
</script>
@endpush
