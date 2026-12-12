@extends('admin.template.main')

@section('title', 'Dibagikan - Drive')
@section('page_title', 'Dibagikan')

@push('styles')
<link href="{{ asset('admin/css/drive.css') }}" rel="stylesheet" />
@endpush

@section('content')
  <div class="row">
    <div class="col-lg-3 col-xl-2 mb-4">
      @include('admin.drive.partials.sidebar')
    </div>

    <div class="col-lg-9 col-xl-10">
      {{-- Shared by me --}}
      <div class="drive-toolbar">
        <div class="drive-toolbar__left">
          <h6 class="mb-0 fw-bold"><i class="fa fa-share-from-square text-primary me-2"></i> Dibagikan oleh saya</h6>
        </div>
      </div>

      @if ($sharedByMe->isEmpty())
        <div class="card border-0 shadow-sm mb-4">
          <div class="card-body text-center py-4">
            <p class="text-muted mb-0 text-sm">Belum ada file yang Anda bagikan.</p>
          </div>
        </div>
      @else
        <div class="card border-0 shadow-sm mb-4">
          <div class="card-body p-0">
            <div class="drive-list">
              <div class="drive-list-item" style="background: #f8fafc; border-bottom: 2px solid #e2e8f0;">
                <div class="drive-list-item__icon" style="visibility: hidden;"></div>
                <div class="drive-list-item__info"><span class="text-xs text-uppercase fw-bold text-muted">File</span></div>
                <div class="drive-list-item__size"><span class="text-xs text-uppercase fw-bold text-muted">Ke</span></div>
                <div class="drive-list-item__date"><span class="text-xs text-uppercase fw-bold text-muted">Tanggal</span></div>
                <div class="drive-list-item__actions"></div>
              </div>

              @foreach ($sharedByMe as $share)
                <div class="drive-list-item">
                  <div class="drive-list-item__icon">
                    <i class="fa {{ $share->file->icon ?? 'fa-file' }} {{ $share->file->icon_color ?? '' }}"></i>
                  </div>
                  <div class="drive-list-item__info">
                    <div class="drive-list-item__name">{{ $share->file->name ?? 'File dihapus' }}</div>
                    <div class="drive-list-item__detail">
                      <span class="badge bg-gradient-{{ $share->permission === 'edit' ? 'warning' : 'secondary' }}" style="font-size:0.6rem;">{{ $share->permission }}</span>
                    </div>
                  </div>
                  <div class="drive-list-item__size">
                    @if ($share->sharedWith)
                      <span class="text-sm">{{ $share->sharedWith->name }}</span>
                    @elseif ($share->token)
                      <span class="badge bg-gradient-info" style="font-size:0.6rem;">Link publik</span>
                    @endif
                  </div>
                  <div class="drive-list-item__date">{{ $share->created_at->diffForHumans() }}</div>
                  <div class="drive-list-item__actions">
                    @if ($share->token)
                      <button class="btn btn-sm btn-link text-primary p-0 me-2 btn-copy-share" data-url="{{ route('drive.shared.access', $share->token) }}" title="Copy link">
                        <i class="fa fa-copy"></i>
                      </button>
                    @endif
                    <button class="btn btn-sm btn-link text-danger p-0 btn-unshare" data-id="{{ $share->id }}" title="Hapus">
                      <i class="fa fa-times"></i>
                    </button>
                  </div>
                </div>
              @endforeach
            </div>
          </div>
        </div>
      @endif

      {{-- Shared with me --}}
      <div class="drive-toolbar">
        <div class="drive-toolbar__left">
          <h6 class="mb-0 fw-bold"><i class="fa fa-share-nodes text-success me-2"></i> Dibagikan kepada saya</h6>
        </div>
      </div>

      @if ($sharedWithMe->isEmpty())
        <div class="card border-0 shadow-sm">
          <div class="card-body text-center py-4">
            <p class="text-muted mb-0 text-sm">Belum ada file yang dibagikan kepada Anda.</p>
          </div>
        </div>
      @else
        <div class="card border-0 shadow-sm">
          <div class="card-body p-0">
            <div class="drive-list">
              <div class="drive-list-item" style="background: #f8fafc; border-bottom: 2px solid #e2e8f0;">
                <div class="drive-list-item__icon" style="visibility: hidden;"></div>
                <div class="drive-list-item__info"><span class="text-xs text-uppercase fw-bold text-muted">File</span></div>
                <div class="drive-list-item__size"><span class="text-xs text-uppercase fw-bold text-muted">Dari</span></div>
                <div class="drive-list-item__date"><span class="text-xs text-uppercase fw-bold text-muted">Permission</span></div>
                <div class="drive-list-item__actions"></div>
              </div>

              @foreach ($sharedWithMe as $share)
                <div class="drive-list-item">
                  <div class="drive-list-item__icon">
                    <i class="fa {{ $share->file->icon ?? 'fa-file' }} {{ $share->file->icon_color ?? '' }}"></i>
                  </div>
                  <div class="drive-list-item__info">
                    <div class="drive-list-item__name">{{ $share->file->name ?? 'File dihapus' }}</div>
                  </div>
                  <div class="drive-list-item__size"><span class="text-sm">{{ $share->sharedBy->name ?? '-' }}</span></div>
                  <div class="drive-list-item__date">
                    <span class="badge bg-gradient-{{ $share->permission === 'edit' ? 'warning' : 'secondary' }}" style="font-size:0.6rem;">{{ $share->permission }}</span>
                  </div>
                  <div class="drive-list-item__actions">
                    @if ($share->file && $share->file->isFile())
                      <a href="{{ route('admin.drive.download', $share->file) }}" class="btn btn-sm btn-link text-primary p-0" title="Download">
                        <i class="fa fa-download"></i>
                      </a>
                    @endif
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
