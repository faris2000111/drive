@php
if (!function_exists('formatDriveBytes')) {
    function formatDriveBytes($bytes, $precision = 2) {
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

@extends('admin.template.main')

@section('title', 'Drive Admin')
@section('page_title', 'Drive Admin')

@push('styles')
<link href="{{ asset('admin/css/drive.css') }}" rel="stylesheet" />
<style>
  .stat-card { border: 0; border-radius: 0.75rem; transition: transform 0.15s; }
  .stat-card:hover { transform: translateY(-2px); }
  .stat-card__icon { width: 48px; height: 48px; border-radius: 0.75rem; display: inline-flex; align-items: center; justify-content: center; font-size: 1.1rem; color: #fff; flex-shrink: 0; }
  .stat-card__value { font-size: 1.4rem; font-weight: 700; color: #344767; display: block; line-height: 1.2; }
  .stat-card__label { font-size: 0.72rem; text-transform: uppercase; letter-spacing: 0.03em; color: #94a3b8; font-weight: 600; }
  .usage-bar { height: 8px; border-radius: 4px; background: #f1f5f9; overflow: hidden; }
  .usage-bar__fill { height: 100%; border-radius: 4px; transition: width 0.4s ease; }
  .type-badge { display: inline-flex; align-items: center; gap: 0.4rem; padding: 0.35rem 0.65rem; border-radius: 0.4rem; background: #f8fafc; font-size: 0.75rem; font-weight: 600; }
</style>
@endpush

@section('content')
  <x-admin.page-header
    icon="fa-chart-pie"
    icon-gradient="info"
    title="Drive Admin Panel"
    description="Pantau penggunaan storage, file, dan aktivitas semua user."
  >
    <a href="{{ route('admin.drive.index') }}" class="btn btn-outline-primary btn-sm mb-0">
      <i class="fa fa-hard-drive me-1"></i> Buka Drive Saya
    </a>
  </x-admin.page-header>

  {{-- Stats Cards --}}
  <div class="row g-3 mb-4">
    <div class="col-xl-2 col-md-4 col-6">
      <div class="card stat-card shadow-sm">
        <div class="card-body p-3 d-flex align-items-center gap-3">
          <span class="stat-card__icon bg-gradient-primary"><i class="fa fa-file"></i></span>
          <div>
            <span class="stat-card__value">{{ number_format($stats['total_files']) }}</span>
            <span class="stat-card__label">Total File</span>
          </div>
        </div>
      </div>
    </div>
    <div class="col-xl-2 col-md-4 col-6">
      <div class="card stat-card shadow-sm">
        <div class="card-body p-3 d-flex align-items-center gap-3">
          <span class="stat-card__icon bg-gradient-warning"><i class="fa fa-folder"></i></span>
          <div>
            <span class="stat-card__value">{{ number_format($stats['total_folders']) }}</span>
            <span class="stat-card__label">Total Folder</span>
          </div>
        </div>
      </div>
    </div>
    <div class="col-xl-2 col-md-4 col-6">
      <div class="card stat-card shadow-sm">
        <div class="card-body p-3 d-flex align-items-center gap-3">
          <span class="stat-card__icon bg-gradient-success"><i class="fa fa-database"></i></span>
          <div>
            <span class="stat-card__value">{{ formatDriveBytes($stats['total_storage']) }}</span>
            <span class="stat-card__label">Total Storage</span>
          </div>
        </div>
      </div>
    </div>
    <div class="col-xl-2 col-md-4 col-6">
      <div class="card stat-card shadow-sm">
        <div class="card-body p-3 d-flex align-items-center gap-3">
          <span class="stat-card__icon bg-gradient-info"><i class="fa fa-share-nodes"></i></span>
          <div>
            <span class="stat-card__value">{{ number_format($stats['total_shares']) }}</span>
            <span class="stat-card__label">Total Share</span>
          </div>
        </div>
      </div>
    </div>
    <div class="col-xl-2 col-md-4 col-6">
      <div class="card stat-card shadow-sm">
        <div class="card-body p-3 d-flex align-items-center gap-3">
          <span class="stat-card__icon bg-gradient-danger"><i class="fa fa-trash"></i></span>
          <div>
            <span class="stat-card__value">{{ number_format($stats['total_trashed']) }}</span>
            <span class="stat-card__label">Di Sampah</span>
          </div>
        </div>
      </div>
    </div>
    <div class="col-xl-2 col-md-4 col-6">
      <div class="card stat-card shadow-sm">
        <div class="card-body p-3 d-flex align-items-center gap-3">
          <span class="stat-card__icon bg-gradient-dark"><i class="fa fa-users"></i></span>
          <div>
            <span class="stat-card__value">{{ number_format($stats['total_users']) }}</span>
            <span class="stat-card__label">User Aktif</span>
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="row g-4">
    {{-- Storage per User --}}
    <div class="col-lg-6">
      <div class="card border-0 shadow-sm h-100">
        <div class="card-header bg-transparent border-0 pb-0">
          <h6 class="mb-0 fw-bold"><i class="fa fa-users me-2 text-primary"></i> Penggunaan per User</h6>
          <small class="text-muted">Top 10 user berdasarkan storage</small>
        </div>
        <div class="card-body">
          @if ($usagePerUser->isEmpty())
            <p class="text-muted text-center py-3">Belum ada data.</p>
          @else
            @php
              $maxStorage = (int) ($siteSetting->drive_max_storage ?? 5368709120);
              $topUserSize = max(1, (int) ($usagePerUser->max('total_size') ?? 0));
            @endphp
            @foreach ($usagePerUser as $u)
              @php
                $isUnlimited = $maxStorage === 0;
                $pct = $isUnlimited
                  ? min(100, round(($u->total_size / $topUserSize) * 100, 1))
                  : min(100, round(($u->total_size / $maxStorage) * 100, 1));
              @endphp
              <div class="mb-3">
                <div class="d-flex justify-content-between align-items-center mb-1">
                  <div>
                    <a href="{{ route('admin.drive.admin-panel.user-files', $u->id) }}" class="fw-bold text-sm text-dark text-decoration-none">
                      {{ $u->name }}
                    </a>
                    <span class="text-muted text-xs ms-1">({{ $u->file_count }} file)</span>
                  </div>
                  <span class="text-sm fw-bold">{{ formatDriveBytes($u->total_size) }}</span>
                </div>
                <div class="usage-bar">
                  <div class="usage-bar__fill bg-{{ $isUnlimited ? 'primary' : ($pct > 90 ? 'danger' : ($pct > 70 ? 'warning' : 'primary')) }}" style="width: {{ $pct }}%;"></div>
                </div>
                <div class="text-end">
                  <small class="text-muted">
                    @if ($isUnlimited)
                      Kuota: Unlimited
                    @else
                      {{ $pct }}% dari {{ formatDriveBytes($maxStorage) }}
                    @endif
                  </small>
                </div>
              </div>
            @endforeach
          @endif
        </div>
      </div>
    </div>

    {{-- File Type Distribution --}}
    <div class="col-lg-6">
      <div class="card border-0 shadow-sm h-100">
        <div class="card-header bg-transparent border-0 pb-0">
          <h6 class="mb-0 fw-bold"><i class="fa fa-chart-pie me-2 text-info"></i> Distribusi Tipe File</h6>
          <small class="text-muted">Berdasarkan ukuran total</small>
        </div>
        <div class="card-body">
          @if ($typeDistribution->isEmpty())
            <p class="text-muted text-center py-3">Belum ada data.</p>
          @else
            <div class="table-responsive">
              <table class="table table-sm align-middle mb-0">
                <thead>
                  <tr>
                    <th class="text-xs text-uppercase text-muted fw-bold">Ekstensi</th>
                    <th class="text-xs text-uppercase text-muted fw-bold text-center">Jumlah</th>
                    <th class="text-xs text-uppercase text-muted fw-bold text-end">Ukuran</th>
                  </tr>
                </thead>
                <tbody>
                  @foreach ($typeDistribution as $type)
                    @php
                      $ext = $type->extension ?: 'tanpa ekstensi';
                      $color = match(true) {
                        in_array($ext, ['jpg','jpeg','png','gif','webp','svg']) => 'info',
                        in_array($ext, ['pdf']) => 'danger',
                        in_array($ext, ['doc','docx']) => 'primary',
                        in_array($ext, ['xls','xlsx']) => 'success',
                        in_array($ext, ['mp4','avi','mov','mkv']) => 'warning',
                        in_array($ext, ['zip','rar','7z']) => 'secondary',
                        default => 'dark',
                      };
                    @endphp
                    <tr>
                      <td><span class="badge bg-gradient-{{ $color }}">{{ strtoupper($ext) }}</span></td>
                      <td class="text-center text-sm">{{ number_format($type->count) }}</td>
                      <td class="text-end text-sm fw-bold">{{ formatDriveBytes($type->total_size) }}</td>
                    </tr>
                  @endforeach
                </tbody>
              </table>
            </div>
          @endif
        </div>
      </div>
    </div>
  </div>

  {{-- Upload Chart --}}
  <div class="row g-4 mt-1">
    <div class="col-12">
      <div class="card border-0 shadow-sm">
        <div class="card-header bg-transparent border-0 pb-0">
          <h6 class="mb-0 fw-bold"><i class="fa fa-chart-line me-2 text-success"></i> Upload 30 Hari Terakhir</h6>
        </div>
        <div class="card-body">
          <canvas id="uploadChart" height="80"></canvas>
        </div>
      </div>
    </div>
  </div>

  {{-- Recent Files --}}
  <div class="row g-4 mt-1">
    <div class="col-12">
      <div class="card border-0 shadow-sm">
        <div class="card-header bg-transparent border-0 pb-0">
          <h6 class="mb-0 fw-bold"><i class="fa fa-clock me-2 text-warning"></i> File Terbaru Diupload</h6>
        </div>
        <div class="card-body p-0">
          <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
              <thead>
                <tr>
                  <th class="text-xs text-uppercase text-muted fw-bold ps-3">File</th>
                  <th class="text-xs text-uppercase text-muted fw-bold">User</th>
                  <th class="text-xs text-uppercase text-muted fw-bold">Ukuran</th>
                  <th class="text-xs text-uppercase text-muted fw-bold">Tanggal</th>
                  <th class="text-xs text-uppercase text-muted fw-bold text-end pe-3">Aksi</th>
                </tr>
              </thead>
              <tbody>
                @foreach ($recentFiles as $file)
                  <tr>
                    <td class="ps-3">
                      <div class="d-flex align-items-center gap-2">
                        <i class="fa {{ $file->icon }} {{ $file->icon_color }}"></i>
                        <span class="text-sm fw-bold" style="max-width:200px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;display:inline-block;" title="{{ $file->name }}">{{ $file->name }}</span>
                      </div>
                    </td>
                    <td>
                      <a href="{{ route('admin.drive.admin-panel.user-files', $file->user_id) }}" class="text-sm text-decoration-none">
                        {{ $file->user->name ?? '-' }}
                      </a>
                    </td>
                    <td class="text-sm">{{ $file->human_size }}</td>
                    <td class="text-sm text-muted">{{ $file->created_at->format('d M Y, H:i') }}</td>
                    <td class="text-end pe-3">
                      <a href="{{ route('admin.drive.download', $file) }}" class="btn btn-sm btn-link text-primary p-0 me-1" title="Download">
                        <i class="fa fa-download"></i>
                      </a>
                      <button class="btn btn-sm btn-link text-danger p-0 btn-admin-delete" data-id="{{ $file->id }}" data-name="{{ $file->name }}" title="Hapus">
                        <i class="fa fa-trash"></i>
                      </button>
                    </td>
                  </tr>
                @endforeach
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
  // Upload Chart
  var ctx = document.getElementById('uploadChart');
  if (ctx && typeof Chart !== 'undefined') {
    var dailyData = @json($dailyUploads);
    var labels = dailyData.map(function(d) { return d.date; });
    var counts = dailyData.map(function(d) { return d.count; });

    new Chart(ctx, {
      type: 'line',
      data: {
        labels: labels,
        datasets: [{
          label: 'File diupload',
          data: counts,
          borderColor: '#5e72e4',
          backgroundColor: 'rgba(94, 114, 228, 0.1)',
          fill: true,
          tension: 0.4,
          pointRadius: 3,
          pointBackgroundColor: '#5e72e4',
        }]
      },
      options: {
        responsive: true,
        plugins: { legend: { display: false } },
        scales: {
          x: { grid: { display: false } },
          y: { beginAtZero: true, ticks: { stepSize: 1 } }
        }
      }
    });
  }

  // Admin delete
  document.querySelectorAll('.btn-admin-delete').forEach(function(btn) {
    btn.addEventListener('click', function() {
      var id = this.getAttribute('data-id');
      var name = this.getAttribute('data-name');
      Swal.fire({
        title: 'Hapus "' + name + '"?',
        text: 'File akan dihapus permanen dari server.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonText: 'Batal',
        confirmButtonText: 'Ya, hapus permanen'
      }).then(function(result) {
        if (result.isConfirmed) {
          fetch('{{ url("/admin/drive/admin-panel/file") }}/' + id, {
            method: 'DELETE',
            headers: {
              'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
              'Accept': 'application/json'
            }
          }).then(function(r) { return r.json(); }).then(function(data) {
            Swal.fire({ icon: 'success', title: 'Berhasil', text: data.message, timer: 2000, showConfirmButton: false });
            setTimeout(function() { window.location.reload(); }, 1500);
          }).catch(function() {
            Swal.fire({ icon: 'error', title: 'Gagal', text: 'Tidak bisa menghapus file.' });
          });
        }
      });
    });
  });
});
</script>
@endpush
