@extends('admin.template.main')

@section('title', 'Drive')
@section('page_title', 'Drive')

@push('styles')
<link href="{{ asset('admin/css/drive.css') }}" rel="stylesheet" />
@endpush

@section('content')
  <div class="row">
    {{-- Sidebar Navigation --}}
    <div class="col-lg-3 col-xl-2 mb-4">
      @include('admin.drive.partials.sidebar')
    </div>

    {{-- Main Content --}}
    <div class="col-lg-9 col-xl-10">
      {{-- Breadcrumbs --}}
      <nav aria-label="breadcrumb" class="mb-3">
        <ol class="breadcrumb mb-0">
          <li class="breadcrumb-item">
            <a href="{{ route('admin.drive.index') }}" class="text-dark fw-bold">
              <i class="fa fa-hard-drive me-1"></i> Drive Saya
            </a>
          </li>
          @foreach ($breadcrumbs as $crumb)
            @if ($loop->last)
              <li class="breadcrumb-item active">{{ $crumb->name }}</li>
            @else
              <li class="breadcrumb-item">
                <a href="{{ route('admin.drive.index', ['folder' => $crumb->id]) }}">{{ $crumb->name }}</a>
              </li>
            @endif
          @endforeach
        </ol>
      </nav>

      {{-- Toolbar --}}
      <div class="drive-toolbar">
        <div class="drive-toolbar__left">
          <div class="drive-search">
            <i class="fa fa-search drive-search__icon"></i>
            <input type="search" id="driveSearchInput" name="drive_search_nofill" class="form-control drive-search__input" placeholder="Cari file atau folder..." autocomplete="off" autocorrect="off" spellcheck="false" data-form-type="other">
          </div>
        </div>
        <div class="drive-toolbar__right">
          {{-- View Toggle --}}
          <div class="btn-group drive-view-toggle" role="group">
            <button type="button" class="btn btn-sm active" id="btnViewGrid" title="Grid view">
              <i class="fa fa-grid-2"></i>
            </button>
            <button type="button" class="btn btn-sm" id="btnViewList" title="List view">
              <i class="fa fa-list"></i>
            </button>
          </div>
          <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#newFolderModal">
            <i class="fa fa-folder-plus me-1"></i> <span class="d-none d-md-inline">Folder Baru</span>
          </button>
          <button class="btn btn-sm btn-outline-info" data-bs-toggle="modal" data-bs-target="#uploadUrlModal">
            <i class="fa fa-link me-1"></i> <span class="d-none d-lg-inline">URL</span>
          </button>
          <button class="btn btn-sm btn-primary" id="btnUpload">
            <i class="fa fa-cloud-arrow-up me-1"></i> <span class="d-none d-md-inline">Upload</span>
          </button>
          <input type="file" id="fileInput" multiple class="d-none">
        </div>
      </div>

      {{-- Upload Progress --}}
      <div id="uploadProgress" class="d-none mb-3">
        <div class="card border-0 shadow-sm">
          <div class="card-body py-3">
            <div class="d-flex align-items-center">
              <div class="spinner-border spinner-border-sm text-primary me-2" role="status"></div>
              <span id="uploadText" class="text-sm">Mengupload...</span>
            </div>
            <div class="progress mt-2" style="height: 4px; border-radius: 2px;">
              <div class="progress-bar bg-primary" id="uploadBar" style="width: 0%; transition: width 0.3s;"></div>
            </div>
          </div>
        </div>
      </div>

      {{-- Drop Zone --}}
      <div id="dropZone" class="drive-dropzone d-none">
        <div class="drive-dropzone__content">
          <i class="fa fa-cloud-arrow-up fa-3x text-primary mb-3"></i>
          <p class="mb-1 fw-bold">Lepaskan file di sini</p>
          <p class="mb-0 text-sm text-muted">File akan diupload ke folder ini</p>
        </div>
      </div>

      {{-- Content --}}
      @if ($items->isEmpty())
        <div class="card border-0 shadow-sm">
          <div class="card-body drive-empty">
            <div class="drive-empty__icon">
              <i class="fa fa-folder-open"></i>
            </div>
            <h6 class="fw-bold mb-2">Folder ini kosong</h6>
            <p class="text-sm text-muted mb-3">Upload file atau buat folder baru untuk memulai.</p>
            <div class="d-flex gap-2 justify-content-center">
              <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#newFolderModal">
                <i class="fa fa-folder-plus me-1"></i> Folder Baru
              </button>
              <button class="btn btn-sm btn-primary" id="btnUploadEmpty">
                <i class="fa fa-cloud-arrow-up me-1"></i> Upload File
              </button>
            </div>
          </div>
        </div>
      @else
        @php
          $folders = $items->where('type', 'folder');
          $files = $items->where('type', 'file');
        @endphp

        {{-- === GRID VIEW === --}}
        <div id="viewGrid">
          @if ($folders->isNotEmpty())
            <div class="drive-section-header">Folder ({{ $folders->count() }})</div>
            <div class="drive-grid mb-4">
              @foreach ($folders as $folder)
                <div class="drive-item drive-item--folder drive-searchable" data-id="{{ $folder->id }}" data-name="{{ $folder->name }}">
                  <a href="{{ route('admin.drive.index', ['folder' => $folder->id]) }}" class="drive-item__link">
                    <div class="drive-item__icon">
                      <i class="fa fa-folder text-warning fa-2x"></i>
                    </div>
                    <div class="drive-item__name" title="{{ $folder->name }}">{{ $folder->name }}</div>
                    <div class="drive-item__meta">{{ $folder->children->count() ?? 0 }} item</div>
                  </a>
                  <div class="drive-item__actions">
                    <button class="btn btn-sm btn-link text-muted p-0 btn-star" data-id="{{ $folder->id }}" title="Bintang">
                      <i class="fa{{ $folder->is_starred ? 's' : 'r' }} fa-star {{ $folder->is_starred ? 'text-warning' : '' }}"></i>
                    </button>
                    <div class="dropdown">
                      <button class="btn btn-sm btn-link text-muted p-0" data-bs-toggle="dropdown"><i class="fa fa-ellipsis-vertical"></i></button>
                      @include('admin.drive.partials.context-menu', ['item' => $folder])
                    </div>
                  </div>
                </div>
              @endforeach
            </div>
          @endif

          @if ($files->isNotEmpty())
            <div class="drive-section-header">File ({{ $files->count() }})</div>
            <div class="drive-grid">
              @foreach ($files as $file)
                <div class="drive-item drive-item--file drive-searchable" data-id="{{ $file->id }}" data-name="{{ $file->name }}">
                  <div class="drive-item__link btn-preview" data-id="{{ $file->id }}" data-name="{{ $file->name }}" data-ext="{{ $file->extension }}" data-mime="{{ $file->mime_type }}" data-size="{{ $file->human_size }}" data-date="{{ $file->created_at->format('d M Y, H:i') }}" data-url="{{ route('admin.drive.preview', $file) }}" data-download="{{ route('admin.drive.download', $file) }}">
                    <div class="drive-item__icon">
                      @if (in_array($file->extension, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg']))
                        <img src="{{ route('admin.drive.preview', $file) }}" alt="{{ $file->name }}" class="drive-item__thumb" loading="lazy">
                      @else
                        <i class="fa {{ $file->icon }} {{ $file->icon_color }} fa-2x"></i>
                      @endif
                    </div>
                    <div class="drive-item__name" title="{{ $file->name }}">{{ $file->name }}</div>
                    <div class="drive-item__meta">{{ $file->human_size }}</div>
                  </div>
                  <div class="drive-item__actions">
                    <button class="btn btn-sm btn-link text-muted p-0 btn-star" data-id="{{ $file->id }}" title="Bintang">
                      <i class="fa{{ $file->is_starred ? 's' : 'r' }} fa-star {{ $file->is_starred ? 'text-warning' : '' }}"></i>
                    </button>
                    <div class="dropdown">
                      <button class="btn btn-sm btn-link text-muted p-0" data-bs-toggle="dropdown"><i class="fa fa-ellipsis-vertical"></i></button>
                      @include('admin.drive.partials.context-menu', ['item' => $file])
                    </div>
                  </div>
                </div>
              @endforeach
            </div>
          @endif
        </div>

        {{-- === LIST VIEW === --}}
        <div id="viewList" class="d-none">
          <div class="card border-0 shadow-sm">
            <div class="card-body p-0">
              {{-- List Header --}}
              <div class="drive-list">
                <div class="drive-list-item" style="background: #f8fafc; border-bottom: 2px solid #e2e8f0;">
                  <div class="drive-list-item__icon" style="visibility: hidden;"></div>
                  <div class="drive-list-item__info"><span class="text-xs text-uppercase fw-bold text-muted">Nama</span></div>
                  <div class="drive-list-item__size"><span class="text-xs text-uppercase fw-bold text-muted">Ukuran</span></div>
                  <div class="drive-list-item__date"><span class="text-xs text-uppercase fw-bold text-muted">Diubah</span></div>
                  <div class="drive-list-item__actions"></div>
                </div>

                @foreach ($items as $item)
                  <div class="drive-list-item drive-searchable" data-name="{{ $item->name }}">
                    <div class="drive-list-item__icon {{ $item->isFolder() ? 'drive-list-item__icon--folder' : '' }}">
                      @if ($item->isFile() && in_array($item->extension, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg']))
                        <img src="{{ route('admin.drive.preview', $item) }}" alt="{{ $item->name }}" loading="lazy">
                      @else
                        <i class="fa {{ $item->icon }} {{ $item->icon_color }}"></i>
                      @endif
                    </div>
                    <div class="drive-list-item__info">
                      @if ($item->isFolder())
                        <a href="{{ route('admin.drive.index', ['folder' => $item->id]) }}" class="drive-list-item__name text-decoration-none">{{ $item->name }}</a>
                      @else
                        <span class="drive-list-item__name btn-preview" style="cursor:pointer" data-id="{{ $item->id }}" data-name="{{ $item->name }}" data-ext="{{ $item->extension }}" data-mime="{{ $item->mime_type }}" data-size="{{ $item->human_size }}" data-date="{{ $item->created_at->format('d M Y, H:i') }}" data-url="{{ route('admin.drive.preview', $item) }}" data-download="{{ route('admin.drive.download', $item) }}">{{ $item->name }}</span>
                      @endif
                      <div class="drive-list-item__detail">{{ $item->isFolder() ? 'Folder' : strtoupper($item->extension) }}</div>
                    </div>
                    <div class="drive-list-item__size">{{ $item->human_size }}</div>
                    <div class="drive-list-item__date">{{ $item->updated_at->format('d M Y') }}</div>
                    <div class="drive-list-item__actions">
                      <button class="btn btn-sm btn-link text-muted p-0 btn-star" data-id="{{ $item->id }}">
                        <i class="fa{{ $item->is_starred ? 's' : 'r' }} fa-star {{ $item->is_starred ? 'text-warning' : '' }}"></i>
                      </button>
                      <div class="dropdown">
                        <button class="btn btn-sm btn-link text-muted p-0" data-bs-toggle="dropdown"><i class="fa fa-ellipsis-vertical"></i></button>
                        @include('admin.drive.partials.context-menu', ['item' => $item])
                      </div>
                    </div>
                  </div>
                @endforeach
              </div>
            </div>
          </div>
        </div>
      @endif
    </div>
  </div>

  {{-- ═══ MODALS ═══ --}}

  {{-- New Folder Modal --}}
  <div class="modal fade" id="newFolderModal" tabindex="-1">
    <div class="modal-dialog modal-sm modal-dialog-centered">
      <div class="modal-content">
        <form action="{{ route('admin.drive.folder.create') }}" method="POST">
          @csrf
          <input type="hidden" name="parent_id" value="{{ $currentFolder?->id }}">
          <div class="modal-header border-0 pb-0">
            <h6 class="modal-title fw-bold">Folder Baru</h6>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
          </div>
          <div class="modal-body">
            <input type="text" name="name" class="form-control" placeholder="Nama folder" required autofocus>
          </div>
          <div class="modal-footer border-0 pt-0">
            <button type="button" class="btn btn-sm btn-light" data-bs-dismiss="modal">Batal</button>
            <button type="submit" class="btn btn-sm btn-primary">Buat</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  {{-- Rename Modal --}}
  <div class="modal fade" id="renameModal" tabindex="-1">
    <div class="modal-dialog modal-sm modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-header border-0 pb-0">
          <h6 class="modal-title fw-bold">Rename</h6>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <input type="text" id="renameInput" class="form-control" placeholder="Nama baru" required>
        </div>
        <div class="modal-footer border-0 pt-0">
          <button type="button" class="btn btn-sm btn-light" data-bs-dismiss="modal">Batal</button>
          <button type="button" class="btn btn-sm btn-primary" id="btnRenameConfirm">Simpan</button>
        </div>
      </div>
    </div>
  </div>

  {{-- Move Modal --}}
  <div class="modal fade" id="moveModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-header border-0 pb-0">
          <h6 class="modal-title fw-bold">Pindahkan ke...</h6>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <div id="folderTreeContainer" style="max-height: 300px; overflow-y: auto;">
            <div class="list-group list-group-flush" id="folderTree">
              <a href="#" class="list-group-item list-group-item-action folder-option" data-id="">
                <i class="fa fa-hard-drive me-2 text-primary"></i> Drive Saya (Root)
              </a>
            </div>
          </div>
        </div>
        <div class="modal-footer border-0 pt-0">
          <button type="button" class="btn btn-sm btn-light" data-bs-dismiss="modal">Batal</button>
          <button type="button" class="btn btn-sm btn-primary" id="btnMoveConfirm">Pindahkan</button>
        </div>
      </div>
    </div>
  </div>

  {{-- Share Modal --}}
  <div class="modal fade" id="shareModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-header border-0 pb-0">
          <h6 class="modal-title fw-bold">Bagikan: <span id="shareFileName" class="text-primary"></span></h6>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <ul class="nav nav-pills nav-fill mb-3" role="tablist">
            <li class="nav-item"><a class="nav-link active" data-bs-toggle="tab" href="#shareLink"><i class="fa fa-link me-1"></i> Link Publik</a></li>
            <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#shareUser"><i class="fa fa-user me-1"></i> User</a></li>
          </ul>
          <div class="tab-content">
            <div class="tab-pane fade show active" id="shareLink">
              <div class="mb-3">
                <label class="form-label text-sm fw-bold">Permission</label>
                <select id="shareLinkPermission" class="form-select form-select-sm">
                  <option value="view">Lihat saja</option>
                  <option value="edit">Bisa edit</option>
                </select>
              </div>
              <button class="btn btn-sm btn-primary w-100" id="btnCreateLink">
                <i class="fa fa-link me-1"></i> Buat Link Berbagi
              </button>
              <div id="shareLinkResult" class="mt-3 d-none">
                <div class="input-group input-group-sm">
                  <input type="text" id="shareLinkUrl" class="form-control" readonly>
                  <button class="btn btn-outline-primary" id="btnCopyLink" type="button" title="Copy">
                    <i class="fa fa-copy"></i>
                  </button>
                </div>
                <small class="text-success mt-1 d-block"><i class="fa fa-check me-1"></i>Link siap dibagikan</small>
              </div>
            </div>
            <div class="tab-pane fade" id="shareUser">
              <div class="mb-3">
                <label class="form-label text-sm fw-bold">Pilih User</label>
                <select id="shareUserSelect" class="form-select form-select-sm">
                  <option value="">-- Pilih user --</option>
                </select>
              </div>
              <div class="mb-3">
                <label class="form-label text-sm fw-bold">Permission</label>
                <select id="shareUserPermission" class="form-select form-select-sm">
                  <option value="view">Lihat saja</option>
                  <option value="edit">Bisa edit</option>
                </select>
              </div>
              <button class="btn btn-sm btn-primary w-100" id="btnShareUser">
                <i class="fa fa-share me-1"></i> Bagikan ke User
              </button>
            </div>
          </div>
        </div>
      </div>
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
        <div class="modal-body" id="previewContent">
          {{-- Dynamic content --}}
        </div>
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

  {{-- Versions Modal --}}
  <div class="modal fade" id="versionsModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-header border-0 pb-0">
          <h6 class="modal-title fw-bold"><i class="fa fa-code-branch me-2 text-info"></i>Riwayat Versi: <span id="versionsFileName" class="text-primary"></span></h6>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label text-sm fw-bold">Upload Versi Baru</label>
            <div class="input-group input-group-sm">
              <input type="file" id="versionFileInput" class="form-control">
              <button class="btn btn-primary" id="btnUploadVersion" type="button">Upload</button>
            </div>
          </div>
          <hr>
          <div id="versionsListContainer" style="max-height:300px;overflow-y:auto;">
            <div class="text-center py-3"><div class="spinner-border spinner-border-sm"></div></div>
          </div>
        </div>
      </div>
    </div>
  </div>

  {{-- Activity Modal --}}
  <div class="modal fade" id="activityModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-header border-0 pb-0">
          <h6 class="modal-title fw-bold"><i class="fa fa-clock-rotate-left me-2 text-warning"></i>Aktivitas: <span id="activityFileName" class="text-primary"></span></h6>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body" style="max-height:400px;overflow-y:auto;">
          <div id="activityListContainer">
            <div class="text-center py-3"><div class="spinner-border spinner-border-sm"></div></div>
          </div>
        </div>
      </div>
    </div>
  </div>

  {{-- Comments Modal --}}
  <div class="modal fade" id="commentsModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-header border-0 pb-0">
          <h6 class="modal-title fw-bold"><i class="fa fa-comment me-2 text-primary"></i>Komentar: <span id="commentsFileName" class="text-primary"></span></h6>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <div id="commentsListContainer" style="max-height:250px;overflow-y:auto;margin-bottom:1rem;">
            <div class="text-center py-3"><div class="spinner-border spinner-border-sm"></div></div>
          </div>
          <hr>
          <div class="input-group input-group-sm">
            <input type="text" id="commentInput" class="form-control" placeholder="Tulis komentar...">
            <button class="btn btn-primary" id="btnAddComment" type="button"><i class="fa fa-paper-plane"></i></button>
          </div>
        </div>
      </div>
    </div>
  </div>

  {{-- Tags Modal --}}
  <div class="modal fade" id="tagsModal" tabindex="-1">
    <div class="modal-dialog modal-sm modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-header border-0 pb-0">
          <h6 class="modal-title fw-bold"><i class="fa fa-tags me-2 text-success"></i>Tags: <span id="tagsFileName" class="text-primary"></span></h6>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <div id="tagsListContainer" class="mb-3">
            <div class="text-center py-2"><div class="spinner-border spinner-border-sm"></div></div>
          </div>
          <hr>
          <div class="text-sm fw-bold mb-2">Buat Tag Baru</div>
          <div class="d-flex gap-2">
            <input type="text" id="newTagName" class="form-control form-control-sm" placeholder="Nama tag">
            <input type="color" id="newTagColor" class="form-control form-control-sm form-control-color" value="#5e72e4" style="width:40px;padding:2px;">
            <button class="btn btn-sm btn-primary" id="btnCreateTag"><i class="fa fa-plus"></i></button>
          </div>
        </div>
      </div>
    </div>
  </div>

  {{-- Folder Password Modal --}}
  <div class="modal fade" id="folderPasswordModal" tabindex="-1">
    <div class="modal-dialog modal-sm modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-header border-0 pb-0">
          <h6 class="modal-title fw-bold"><i class="fa fa-lock me-2 text-warning"></i>Password Folder</h6>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <p class="text-sm text-muted" id="folderPasswordInfo">Set password untuk melindungi folder ini.</p>
          <input type="password" id="folderPasswordInput" class="form-control form-control-sm mb-2" placeholder="Password baru (kosongkan untuk hapus)">
        </div>
        <div class="modal-footer border-0 pt-0">
          <button type="button" class="btn btn-sm btn-light" data-bs-dismiss="modal">Batal</button>
          <button type="button" class="btn btn-sm btn-primary" id="btnSetFolderPassword">Simpan</button>
        </div>
      </div>
    </div>
  </div>

  {{-- Upload URL Modal --}}
  <div class="modal fade" id="uploadUrlModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-header border-0 pb-0">
          <h6 class="modal-title fw-bold"><i class="fa fa-link me-2 text-info"></i>Upload dari URL</h6>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <input type="url" id="uploadUrlInput" class="form-control" placeholder="https://example.com/file.pdf">
          <small class="text-muted">Paste URL file, akan otomatis didownload dan disimpan ke drive.</small>
        </div>
        <div class="modal-footer border-0 pt-0">
          <button type="button" class="btn btn-sm btn-light" data-bs-dismiss="modal">Batal</button>
          <button type="button" class="btn btn-sm btn-primary" id="btnUploadUrl"><i class="fa fa-download me-1"></i>Download & Simpan</button>
        </div>
      </div>
    </div>
  </div>
@endsection

@push('scripts')
<script src="{{ asset('admin/js/drive.js') }}"></script>
@endpush
