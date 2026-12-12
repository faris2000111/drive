@extends('admin.template.main')

@section('title', 'Terakhir Diakses - Drive')
@section('page_title', 'Terakhir Diakses')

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
          <h6 class="mb-0 fw-bold"><i class="fa fa-clock text-primary me-2"></i> Terakhir Diakses</h6>
        </div>
      </div>

      @if ($items->isEmpty())
        <div class="card border-0 shadow-sm">
          <div class="card-body drive-empty">
            <div class="drive-empty__icon">
              <i class="fa fa-clock"></i>
            </div>
            <h6 class="fw-bold mb-2">Belum ada riwayat</h6>
            <p class="text-sm text-muted">File yang Anda buka atau download akan muncul di sini.</p>
          </div>
        </div>
      @else
        <div class="card border-0 shadow-sm">
          <div class="card-body p-0">
            <div class="drive-list">
              <div class="drive-list-item" style="background: #f8fafc; border-bottom: 2px solid #e2e8f0;">
                <div class="drive-list-item__icon" style="visibility: hidden;"></div>
                <div class="drive-list-item__info"><span class="text-xs text-uppercase fw-bold text-muted">Nama</span></div>
                <div class="drive-list-item__size"><span class="text-xs text-uppercase fw-bold text-muted">Ukuran</span></div>
                <div class="drive-list-item__date"><span class="text-xs text-uppercase fw-bold text-muted">Tipe</span></div>
                <div class="drive-list-item__actions"></div>
              </div>

              @foreach ($items as $item)
                <div class="drive-list-item">
                  <div class="drive-list-item__icon">
                    @if ($item->isImage())
                      <img src="{{ route('admin.drive.thumbnail', $item) }}" alt="{{ $item->name }}" loading="lazy">
                    @else
                      <i class="fa {{ $item->icon }} {{ $item->icon_color }}"></i>
                    @endif
                  </div>
                  <div class="drive-list-item__info">
                    <span class="drive-list-item__name btn-preview" style="cursor:pointer"
                      data-id="{{ $item->id }}" data-name="{{ $item->name }}" data-ext="{{ $item->extension }}"
                      data-mime="{{ $item->mime_type }}" data-size="{{ $item->human_size }}"
                      data-date="{{ $item->created_at->format('d M Y, H:i') }}"
                      data-url="{{ route('admin.drive.preview', $item) }}"
                      data-download="{{ route('admin.drive.download', $item) }}">{{ $item->name }}</span>
                  </div>
                  <div class="drive-list-item__size">{{ $item->human_size }}</div>
                  <div class="drive-list-item__date"><span class="badge bg-gradient-secondary" style="font-size:0.6rem;">{{ strtoupper($item->extension) }}</span></div>
                  <div class="drive-list-item__actions">
                    <a href="{{ route('admin.drive.download', $item) }}" class="btn btn-sm btn-link text-primary p-0" title="Download">
                      <i class="fa fa-download"></i>
                    </a>
                  </div>
                </div>
              @endforeach
            </div>
          </div>
        </div>
      @endif
    </div>
  </div>

  {{-- Preview Modal --}}
  <div class="modal fade drive-preview-modal" id="previewModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-header border-0">
          <h6 class="modal-title fw-bold" id="previewFileName"></h6>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body" id="previewContent"></div>
        <div class="modal-footer">
          <div class="drive-preview-info">
            <span id="previewFileSize"></span> &middot; <span id="previewFileDate"></span>
          </div>
          <a href="#" id="previewDownloadBtn" class="btn btn-sm btn-primary">
            <i class="fa fa-download me-1"></i> Download
          </a>
        </div>
      </div>
    </div>
  </div>
@endsection

@push('scripts')
<script src="{{ asset('admin/js/drive.js') }}?v={{ filemtime(public_path('admin/js/drive.js')) }}"></script>
@endpush
