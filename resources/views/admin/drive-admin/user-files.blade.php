@php
if (!function_exists('formatDriveAdminBytes')) {
    function formatDriveAdminBytes($bytes, $precision = 2) {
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

@section('title', 'File ' . $user->name . ' - Drive Admin')
@section('page_title', 'Drive Admin')

@push('styles')
<link href="{{ asset('admin/css/drive.css') }}" rel="stylesheet" />
@endpush

@section('content')
  <x-admin.page-header
    icon="fa-user"
    icon-gradient="primary"
    title="File milik: {{ $user->name }}"
    description="Kelola file user ini. Total storage: {{ formatDriveAdminBytes($userStorage) }}"
  >
    <a href="{{ route('admin.drive.admin-panel.index') }}" class="btn btn-outline-secondary btn-sm mb-0">
      <i class="fa fa-arrow-left me-1"></i> Kembali
    </a>
  </x-admin.page-header>

  {{-- Breadcrumbs --}}
  <nav aria-label="breadcrumb" class="mb-3">
    <ol class="breadcrumb mb-0">
      <li class="breadcrumb-item">
        <a href="{{ route('admin.drive.admin-panel.user-files', $user) }}" class="text-dark fw-bold">
          <i class="fa fa-hard-drive me-1"></i> Root
        </a>
      </li>
      @foreach ($breadcrumbs as $crumb)
        @if ($loop->last)
          <li class="breadcrumb-item active">{{ $crumb->name }}</li>
        @else
          <li class="breadcrumb-item">
            <a href="{{ route('admin.drive.admin-panel.user-files', ['user' => $user->id, 'folder' => $crumb->id]) }}">{{ $crumb->name }}</a>
          </li>
        @endif
      @endforeach
    </ol>
  </nav>

  @if ($items->isEmpty())
    <div class="card border-0 shadow-sm">
      <div class="card-body text-center py-5">
        <i class="fa fa-folder-open fa-3x text-muted mb-3"></i>
        <h6 class="text-muted">Folder ini kosong</h6>
      </div>
    </div>
  @else
    <div class="card border-0 shadow-sm">
      <div class="card-body p-0">
        <div class="table-responsive">
          <table class="table table-sm align-middle mb-0">
            <thead>
              <tr>
                <th class="text-xs text-uppercase text-muted fw-bold ps-3">Nama</th>
                <th class="text-xs text-uppercase text-muted fw-bold">Tipe</th>
                <th class="text-xs text-uppercase text-muted fw-bold">Ukuran</th>
                <th class="text-xs text-uppercase text-muted fw-bold">Tanggal</th>
                <th class="text-xs text-uppercase text-muted fw-bold text-end pe-3">Aksi</th>
              </tr>
            </thead>
            <tbody>
              @foreach ($items as $item)
                <tr>
                  <td class="ps-3">
                    <div class="d-flex align-items-center gap-2">
                      <i class="fa {{ $item->icon }} {{ $item->icon_color }}"></i>
                      @if ($item->isFolder())
                        <a href="{{ route('admin.drive.admin-panel.user-files', ['user' => $user->id, 'folder' => $item->id]) }}" class="fw-bold text-sm text-decoration-none">
                          {{ $item->name }}
                        </a>
                      @else
                        <span class="text-sm fw-bold">{{ $item->name }}</span>
                      @endif
                      @if ($item->is_starred)
                        <i class="fas fa-star text-warning" style="font-size:0.6rem;"></i>
                      @endif
                    </div>
                  </td>
                  <td class="text-sm">{{ $item->isFolder() ? 'Folder' : strtoupper($item->extension ?? '-') }}</td>
                  <td class="text-sm">{{ $item->human_size }}</td>
                  <td class="text-sm text-muted">{{ $item->created_at->format('d M Y, H:i') }}</td>
                  <td class="text-end pe-3">
                    @if ($item->isFile())
                      <a href="{{ route('admin.drive.download', $item) }}" class="btn btn-sm btn-link text-primary p-0 me-1" title="Download">
                        <i class="fa fa-download"></i>
                      </a>
                    @endif
                    <button class="btn btn-sm btn-link text-danger p-0 btn-admin-delete" data-id="{{ $item->id }}" data-name="{{ $item->name }}" title="Hapus permanen">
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
  @endif
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
  document.querySelectorAll('.btn-admin-delete').forEach(function(btn) {
    btn.addEventListener('click', function() {
      var id = this.getAttribute('data-id');
      var name = this.getAttribute('data-name');
      Swal.fire({
        title: 'Hapus "' + name + '"?',
        text: 'File/folder akan dihapus permanen dari server.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonText: 'Batal',
        confirmButtonText: 'Ya, hapus'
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
            Swal.fire({ icon: 'error', title: 'Gagal', text: 'Tidak bisa menghapus.' });
          });
        }
      });
    });
  });
});
</script>
@endpush
