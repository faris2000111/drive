@extends('admin.template.main')

@section('title', 'Sampah - Drive')
@section('page_title', 'Sampah')

@push('styles')
<link href="{{ asset('admin/css/drive.css') }}" rel="stylesheet" />
@endpush

@section('content')
  <div class="row">
    <div class="col-lg-3 col-xl-2 mb-4">
      @include('admin.drive.partials.sidebar')
    </div>

    <div class="col-lg-9 col-xl-10">
      <div class="drive-toolbar">
        <div class="drive-toolbar__left">
          <h6 class="mb-0 fw-bold"><i class="fa fa-trash text-danger me-2"></i> Sampah</h6>
        </div>
        <div class="drive-toolbar__right">
          @if ($items->isNotEmpty())
            <form action="{{ route('admin.drive.trash.empty') }}" method="POST" id="emptyTrashForm">
              @csrf
              @method('DELETE')
              <button type="button" class="btn btn-sm btn-outline-danger" id="btnEmptyTrash">
                <i class="fa fa-trash me-1"></i> Kosongkan
              </button>
            </form>
          @endif
        </div>
      </div>

      @if ($items->isEmpty())
        <div class="card border-0 shadow-sm">
          <div class="card-body drive-empty">
            <div class="drive-empty__icon">
              <i class="fa fa-trash"></i>
            </div>
            <h6 class="fw-bold mb-2">Sampah kosong</h6>
            <p class="text-sm text-muted">File yang dihapus akan muncul di sini.</p>
          </div>
        </div>
      @else
        <div class="card border-0 shadow-sm">
          <div class="card-body p-0">
            <div class="drive-list">
              {{-- Header --}}
              <div class="drive-list-item" style="background: #f8fafc; border-bottom: 2px solid #e2e8f0;">
                <div class="drive-list-item__icon" style="visibility: hidden;"></div>
                <div class="drive-list-item__info"><span class="text-xs text-uppercase fw-bold text-muted">Nama</span></div>
                <div class="drive-list-item__size"><span class="text-xs text-uppercase fw-bold text-muted">Ukuran</span></div>
                <div class="drive-list-item__date"><span class="text-xs text-uppercase fw-bold text-muted">Dihapus</span></div>
                <div class="drive-list-item__actions"></div>
              </div>

              @foreach ($items as $item)
                <div class="drive-list-item">
                  <div class="drive-list-item__icon {{ $item->isFolder() ? 'drive-list-item__icon--folder' : '' }}">
                    <i class="fa {{ $item->icon }} {{ $item->icon_color }}"></i>
                  </div>
                  <div class="drive-list-item__info">
                    <div class="drive-list-item__name">{{ $item->name }}</div>
                    <div class="drive-list-item__detail">{{ $item->isFolder() ? 'Folder' : strtoupper($item->extension ?? '-') }}</div>
                  </div>
                  <div class="drive-list-item__size">{{ $item->human_size }}</div>
                  <div class="drive-list-item__date">{{ $item->trashed_at?->diffForHumans() ?? '-' }}</div>
                  <div class="drive-list-item__actions">
                    <form action="{{ route('admin.drive.restore', $item) }}" method="POST" class="d-inline">
                      @csrf
                      <button type="submit" class="btn btn-sm btn-link text-success p-0 me-2" title="Pulihkan">
                        <i class="fa fa-rotate-left"></i>
                      </button>
                    </form>
                    <form action="{{ route('admin.drive.force-delete', $item) }}" method="POST" class="d-inline">
                      @csrf
                      @method('DELETE')
                      <button type="button" class="btn btn-sm btn-link text-danger p-0 btn-delete-swal" data-title="Hapus permanen?" title="Hapus permanen">
                        <i class="fa fa-xmark"></i>
                      </button>
                    </form>
                  </div>
                </div>
              @endforeach
            </div>
          </div>
        </div>
      @endif
    </div>
  </div>
@endsection

@push('scripts')
<script src="{{ asset('admin/js/drive.js') }}?v={{ filemtime(public_path('admin/js/drive.js')) }}"></script>
@endpush
