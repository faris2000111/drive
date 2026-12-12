@extends('admin.template.main')

@section('title', 'Berbintang - Drive')
@section('page_title', 'Berbintang')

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
          <h6 class="mb-0 fw-bold"><i class="fa fa-star text-warning me-2"></i> File Berbintang</h6>
        </div>
        <div class="drive-toolbar__right">
          <div class="drive-search">
            <i class="fa fa-search drive-search__icon"></i>
            <input type="text" id="driveSearchInput" class="form-control drive-search__input" placeholder="Cari...">
          </div>
        </div>
      </div>

      @if ($items->isEmpty())
        <div class="card border-0 shadow-sm">
          <div class="card-body drive-empty">
            <div class="drive-empty__icon">
              <i class="fa fa-star"></i>
            </div>
            <h6 class="fw-bold mb-2">Belum ada file berbintang</h6>
            <p class="text-sm text-muted">Tandai file dengan bintang untuk akses cepat.</p>
          </div>
        </div>
      @else
        <div class="drive-grid">
          @foreach ($items as $item)
            <div class="drive-item drive-item--{{ $item->type }} drive-searchable" data-id="{{ $item->id }}" data-name="{{ $item->name }}">
              <div class="drive-item__link {{ $item->isFile() ? 'btn-preview' : '' }}"
                @if ($item->isFile())
                  data-id="{{ $item->id }}" data-name="{{ $item->name }}" data-ext="{{ $item->extension }}"
                  data-mime="{{ $item->mime_type }}" data-size="{{ $item->human_size }}"
                  data-date="{{ $item->created_at->format('d M Y, H:i') }}"
                  data-url="{{ route('admin.drive.preview', $item) }}"
                  data-download="{{ route('admin.drive.download', $item) }}"
                @endif>
                @if ($item->isFolder())
                  <a href="{{ route('admin.drive.index', ['folder' => $item->id]) }}" class="stretched-link"></a>
                @endif
                <div class="drive-item__icon">
                  @if ($item->isFile() && in_array($item->extension, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg']))
                    <img src="{{ route('admin.drive.preview', $item) }}" alt="{{ $item->name }}" class="drive-item__thumb" loading="lazy">
                  @else
                    <i class="fa {{ $item->icon }} {{ $item->icon_color }} fa-2x"></i>
                  @endif
                </div>
                <div class="drive-item__name" title="{{ $item->name }}">{{ $item->name }}</div>
                @if ($item->isFile())
                  <div class="drive-item__meta">{{ $item->human_size }}</div>
                @endif
              </div>
              <div class="drive-item__actions">
                <button class="btn btn-sm btn-link p-0 btn-star" data-id="{{ $item->id }}">
                  <i class="fas fa-star text-warning"></i>
                </button>
                @if ($item->isFile())
                  <a href="{{ route('admin.drive.download', $item) }}" class="btn btn-sm btn-link text-muted p-0" title="Download">
                    <i class="fa fa-download"></i>
                  </a>
                @endif
              </div>
            </div>
          @endforeach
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
