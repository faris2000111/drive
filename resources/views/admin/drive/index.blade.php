@extends('admin.template.main')

@section('title', 'Drive')
@section('page_title', 'Drive')

@push('styles')
<link href="{{ asset('admin/css/drive.css') }}?v={{ filemtime(public_path('admin/css/drive.css')) }}" rel="stylesheet" />
@endpush

@section('content')
  <div class="row g-3 drive-layout">
    {{-- Sidebar Navigation --}}
    <div class="col-lg-3 col-xl-2 mb-3 mb-lg-0">
      @include('admin.drive.partials.sidebar')
    </div>

    {{-- Main Content --}}
    <div class="col-lg-9 col-xl-10">
      {{-- Breadcrumbs --}}
      <div class="drive-breadcrumb-bar">
        <nav aria-label="breadcrumb">
          <ol class="breadcrumb drive-breadcrumb">
            <li class="breadcrumb-item {{ empty($breadcrumbs) ? 'active' : '' }}">
              @if (empty($breadcrumbs))
                <i class="fa fa-hard-drive me-1"></i> Drive Saya
              @else
                <a href="{{ route('admin.drive.index') }}">
                  <i class="fa fa-hard-drive me-1"></i> Drive Saya
                </a>
              @endif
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
        <span class="drive-breadcrumb__count">{{ $items->count() }} item</span>
      </div>

      {{-- Toolbar --}}
      <div class="drive-toolbar">
        <div class="drive-toolbar__left">
          <div class="drive-search">
            <i class="fa fa-search drive-search__icon"></i>
            <input type="search" id="driveSearchInput" class="form-control drive-search__input" placeholder="Cari file atau folder..." autocomplete="new-password" readonly onfocus="this.removeAttribute('readonly');">
          </div>
        </div>
        <div class="drive-toolbar__right">
          {{-- View Toggle --}}
          <div class="drive-view-toggle" role="group" aria-label="Mode tampilan">
            <button type="button" class="btn active" id="btnViewGrid" title="Tampilan Grid">
              <i class="fa fa-table-cells-large"></i>
            </button>
            <button type="button" class="btn" id="btnViewList" title="Tampilan List">
              <i class="fa fa-list"></i>
            </button>
          </div>

          <button type="button" class="btn drive-btn drive-btn--ghost" data-bs-toggle="modal" data-bs-target="#newFolderModal">
            <i class="fa fa-folder-plus text-warning"></i>
            <span class="d-none d-sm-inline">Folder Baru</span>
          </button>

          {{-- More Actions Dropdown --}}
          <div class="dropdown">
            <button type="button" class="btn drive-btn drive-btn--ghost dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
              <i class="fa fa-plus"></i>
              <span class="d-none d-md-inline">Lainnya</span>
            </button>
            <ul class="dropdown-menu dropdown-menu-end drive-dropdown-menu">
              <li>
                <a class="dropdown-item" href="#" data-bs-toggle="modal" data-bs-target="#newTextFileModal">
                  <i class="fa fa-file-lines text-primary"></i>File Teks Baru
                </a>
              </li>
              <li>
                <a class="dropdown-item" href="#" data-bs-toggle="modal" data-bs-target="#uploadUrlModal">
                  <i class="fa fa-link text-info"></i>Upload dari URL
                </a>
              </li>
              <li>
                <a class="dropdown-item" href="#" data-bs-toggle="modal" data-bs-target="#fileRequestModal">
                  <i class="fa fa-inbox text-success"></i>Buat Upload Link
                </a>
              </li>
              <li><hr class="dropdown-divider"></li>
              <li>
                <a class="dropdown-item" href="#" data-bs-toggle="modal" data-bs-target="#batchRenameModal">
                  <i class="fa fa-pen text-warning"></i>Batch Rename
                </a>
              </li>
            </ul>
          </div>

          <button type="button" class="btn drive-btn drive-btn--primary" id="btnUpload">
            <i class="fa fa-cloud-arrow-up"></i>
            <span>Upload</span>
          </button>
          <input type="file" id="fileInput" multiple class="d-none">
        </div>
      </div>

      {{-- Upload Progress --}}
      <div id="uploadProgress" class="d-none mb-3">
        <div class="drive-upload-card">
          <div class="drive-upload-card__top">
            <div class="drive-upload-card__identity">
              <div class="drive-upload-card__icon">
                <i class="fa fa-cloud-arrow-up fa-fade"></i>
              </div>
              <div class="min-w-0 flex-grow-1">
                <div id="uploadText" class="drive-upload-card__title">Mengupload...</div>
              </div>
            </div>
            <button type="button" class="btn drive-btn drive-btn--danger-soft" id="btnCancelUpload" style="height: 32px; padding: 0 0.75rem; font-size: 0.75rem;">
              <i class="fa fa-xmark"></i>
              <span>Batal</span>
            </button>
          </div>
          <div class="drive-upload-card__bar">
            <div class="drive-upload-card__fill" id="uploadBar" style="width: 0%;"></div>
          </div>
          <div class="drive-upload-card__footer">
            <span id="uploadSubText" class="drive-upload-card__sub"></span>
            <span id="uploadSpeedText" class="drive-upload-card__speed"></span>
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
        <div class="drive-empty-card">
          <div class="drive-empty">
            <div class="drive-empty__icon">
              <i class="fa fa-folder-open"></i>
            </div>
            <div class="drive-empty__title">Folder ini masih kosong</div>
            <p class="drive-empty__text">Drag &amp; drop file ke sini, atau klik tombol di bawah untuk mulai mengupload.</p>
            <div class="d-flex gap-2 justify-content-center flex-wrap">
              <button type="button" class="btn drive-btn drive-btn--ghost" data-bs-toggle="modal" data-bs-target="#newFolderModal">
                <i class="fa fa-folder-plus text-warning"></i> Folder Baru
              </button>
              <button type="button" class="btn drive-btn drive-btn--primary" id="btnUploadEmpty">
                <i class="fa fa-cloud-arrow-up"></i> Upload File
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
            <div class="drive-folder-grid mb-4">
              @foreach ($folders as $folder)
                <div class="drive-folder-card drive-item--folder drive-searchable" data-id="{{ $folder->id }}" data-name="{{ $folder->name }}">
                  <a href="{{ route('admin.drive.index', ['folder' => $folder->id]) }}" class="drive-folder-card__link">
                    <div class="drive-folder-card__icon" @if($folder->folder_color) style="background: {{ $folder->folder_color }}22;" @endif>
                      @if ($folder->folder_emoji)
                        <span>{{ $folder->folder_emoji }}</span>
                      @else
                        <i class="fa fa-folder" style="color: {{ $folder->folder_color ?: '#d97706' }};"></i>
                      @endif
                    </div>
                    <div class="drive-folder-card__info">
                      <div class="drive-folder-card__name" title="{{ $folder->name }}">{{ $folder->name }}</div>
                      <div class="drive-folder-card__meta">{{ $folder->children->count() ?? 0 }} item</div>
                    </div>
                  </a>
                  <div class="drive-folder-card__actions">
                    <button type="button" class="drive-icon-btn btn-star" data-id="{{ $folder->id }}" title="Bintang">
                      <i class="fa{{ $folder->is_starred ? 's' : 'r' }} fa-star {{ $folder->is_starred ? 'text-warning' : '' }}"></i>
                    </button>
                    <div class="dropdown">
                      <button type="button" class="drive-icon-btn" data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="fa fa-ellipsis-vertical"></i>
                      </button>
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
                @php
                  $isImg = in_array($file->extension, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg']);
                  $isVid = in_array($file->extension, ['mp4', 'webm', 'ogg', 'm4v', 'mov', 'mkv', 'avi']);
                @endphp
                <div class="drive-item drive-item--file drive-searchable" data-id="{{ $file->id }}" data-name="{{ $file->name }}">
                  <div class="drive-item__link btn-preview" data-id="{{ $file->id }}" data-name="{{ $file->name }}" data-ext="{{ $file->extension }}" data-mime="{{ $file->mime_type }}" data-size="{{ $file->human_size }}" data-date="{{ $file->created_at->format('d M Y, H:i') }}" data-url="{{ route('admin.drive.preview', $file) }}" data-download="{{ route('admin.drive.download', $file) }}">
                    <div class="drive-item__preview">
                      @if ($isImg)
                        <img src="{{ route('admin.drive.preview', $file) }}" alt="{{ $file->name }}" class="drive-item__thumb" loading="lazy">
                      @else
                        <i class="fa {{ $file->icon }} {{ $file->icon_color }} fa-2x"></i>
                      @endif
                      @if ($isVid)
                        <span class="drive-item__play-badge"><i class="fa fa-play"></i></span>
                      @endif
                      @if ($file->extension)
                        <span class="drive-item__ext-badge">{{ $file->extension }}</span>
                      @endif
                    </div>
                    <div class="drive-item__body">
                      <div class="drive-item__name" title="{{ $file->name }}">{{ $file->name }}</div>
                      <div class="drive-item__meta">{{ $file->human_size }} &middot; {{ $file->updated_at->format('d M Y') }}</div>
                    </div>
                  </div>
                  <div class="drive-item__actions">
                    <button type="button" class="drive-icon-btn btn-star" data-id="{{ $file->id }}" title="Bintang">
                      <i class="fa{{ $file->is_starred ? 's' : 'r' }} fa-star {{ $file->is_starred ? 'text-warning' : '' }}"></i>
                    </button>
                    <div class="d-flex align-items-center gap-1">
                      <a href="{{ route('admin.drive.download', $file) }}" class="drive-icon-btn" title="Download">
                        <i class="fa fa-download"></i>
                      </a>
                      <div class="dropdown">
                        <button type="button" class="drive-icon-btn" data-bs-toggle="dropdown" aria-expanded="false">
                          <i class="fa fa-ellipsis-vertical"></i>
                        </button>
                        @include('admin.drive.partials.context-menu', ['item' => $file])
                      </div>
                    </div>
                  </div>
                </div>
              @endforeach
            </div>
          @endif
        </div>

        {{-- === LIST VIEW === --}}
        <div id="viewList" class="d-none">
          <div class="drive-list-card">
            <div class="drive-list">
              <div class="drive-list-header">
                <div class="drive-list-item__icon" style="visibility: hidden;"></div>
                <div class="drive-list-item__info">Nama</div>
                <div class="drive-list-item__size">Ukuran</div>
                <div class="drive-list-item__date">Diubah</div>
                <div class="drive-list-item__actions"></div>
              </div>

              @foreach ($items as $item)
                <div class="drive-list-item drive-searchable" data-name="{{ $item->name }}">
                  <div class="drive-list-item__icon {{ $item->isFolder() ? 'drive-list-item__icon--folder' : '' }}" @if($item->isFolder() && $item->folder_color) style="background: {{ $item->folder_color }}22;" @endif>
                    @if ($item->isFile() && in_array($item->extension, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg']))
                      <img src="{{ route('admin.drive.preview', $item) }}" alt="{{ $item->name }}" loading="lazy">
                    @elseif ($item->isFolder() && $item->folder_emoji)
                      <span style="font-size: 1.1rem;">{{ $item->folder_emoji }}</span>
                    @elseif ($item->isFolder())
                      <i class="fa fa-folder" style="color: {{ $item->folder_color ?: '#d97706' }};"></i>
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
                    <button type="button" class="drive-icon-btn btn-star" data-id="{{ $item->id }}" title="Bintang">
                      <i class="fa{{ $item->is_starred ? 's' : 'r' }} fa-star {{ $item->is_starred ? 'text-warning' : '' }}"></i>
                    </button>
                    <div class="dropdown">
                      <button type="button" class="drive-icon-btn" data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="fa fa-ellipsis-vertical"></i>
                      </button>
                      @include('admin.drive.partials.context-menu', ['item' => $item])
                    </div>
                  </div>
                </div>
              @endforeach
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
              <button type="button" class="btn btn-sm btn-primary w-100" id="btnCreateLink">
                <i class="fa fa-link me-1"></i> Buat Link Berbagi
              </button>
              <div id="shareLinkResult" class="mt-3 d-none">
                <div class="input-group input-group-sm">
                  <input type="text" id="shareLinkUrl" class="form-control" readonly onclick="this.select()">
                  <button class="btn btn-primary" id="btnCopyLink" type="button" title="Salin Link">
                    <i class="fa fa-copy me-1"></i>Salin
                  </button>
                  <a href="#" class="btn btn-outline-secondary" id="btnOpenShareLink" target="_blank" rel="noopener" title="Buka di tab baru">
                    <i class="fa fa-arrow-up-right-from-square"></i>
                  </a>
                </div>
                <small class="text-success mt-1 d-block"><i class="fa fa-check-circle me-1"></i>Siap dibagikan — publik bisa langsung melihat/menonton tanpa login</small>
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
            <div id="versionUploadProgress" class="d-none mt-2">
              <div class="progress" style="height: 5px; border-radius: 3px;">
                <div class="progress-bar bg-primary" id="versionUploadBar" style="width: 0%; transition: width 0.2s;"></div>
              </div>
              <small id="versionUploadText" class="text-muted" style="font-size: 0.72rem;">Mengupload... 0%</small>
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

  {{-- QR Code Modal --}}
  <div class="modal fade" id="qrCodeModal" tabindex="-1">
    <div class="modal-dialog modal-sm modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-header border-0 pb-0">
          <h6 class="modal-title fw-bold"><i class="fa fa-qrcode me-2"></i>QR Code</h6>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body text-center">
          <div id="qrCodeContainer" class="mb-3"></div>
          <div class="input-group input-group-sm">
            <input type="text" id="qrCodeUrl" class="form-control" readonly>
            <button class="btn btn-outline-primary" id="btnCopyQrUrl"><i class="fa fa-copy"></i></button>
          </div>
        </div>
      </div>
    </div>
  </div>

  {{-- Text Editor Modal --}}
  <div class="modal fade" id="editorModal" tabindex="-1">
    <div class="modal-dialog modal-xl modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-header border-0 pb-0">
          <h6 class="modal-title fw-bold"><i class="fa fa-pen-to-square me-2 text-primary"></i>Editor: <span id="editorFileName" class="text-primary"></span></h6>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body p-0">
          <textarea id="editorContent" style="width:100%;min-height:500px;border:none;padding:1.5rem;font-family:'JetBrains Mono',monospace,Consolas;font-size:0.82rem;resize:vertical;outline:none;background:#1e293b;color:#e2e8f0;border-radius:0 0 0.5rem 0.5rem;"></textarea>
        </div>
        <div class="modal-footer border-0">
          <button type="button" class="btn btn-sm btn-light" data-bs-dismiss="modal">Batal</button>
          <button type="button" class="btn btn-sm btn-primary" id="btnSaveEditor"><i class="fa fa-save me-1"></i>Simpan</button>
        </div>
      </div>
    </div>
  </div>

  {{-- Folder Appearance Modal --}}
  <div class="modal fade" id="folderAppearanceModal" tabindex="-1">
    <div class="modal-dialog modal-sm modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-header border-0 pb-0">
          <h6 class="modal-title fw-bold"><i class="fa fa-palette me-2 text-info"></i>Tampilan Folder</h6>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label text-sm fw-bold">Warna Folder</label>
            <div class="d-flex flex-wrap gap-2" id="folderColorPicker">
              <button class="btn p-0 folder-color-opt" data-color="" style="width:28px;height:28px;border-radius:50%;border:2px solid #e5e7eb;background:#f59e0b;" title="Default"></button>
              <button class="btn p-0 folder-color-opt" data-color="#ef4444" style="width:28px;height:28px;border-radius:50%;border:2px solid transparent;background:#ef4444;"></button>
              <button class="btn p-0 folder-color-opt" data-color="#f59e0b" style="width:28px;height:28px;border-radius:50%;border:2px solid transparent;background:#f59e0b;"></button>
              <button class="btn p-0 folder-color-opt" data-color="#10b981" style="width:28px;height:28px;border-radius:50%;border:2px solid transparent;background:#10b981;"></button>
              <button class="btn p-0 folder-color-opt" data-color="#3b82f6" style="width:28px;height:28px;border-radius:50%;border:2px solid transparent;background:#3b82f6;"></button>
              <button class="btn p-0 folder-color-opt" data-color="#8b5cf6" style="width:28px;height:28px;border-radius:50%;border:2px solid transparent;background:#8b5cf6;"></button>
              <button class="btn p-0 folder-color-opt" data-color="#ec4899" style="width:28px;height:28px;border-radius:50%;border:2px solid transparent;background:#ec4899;"></button>
              <button class="btn p-0 folder-color-opt" data-color="#6b7280" style="width:28px;height:28px;border-radius:50%;border:2px solid transparent;background:#6b7280;"></button>
            </div>
          </div>
          <div class="mb-2">
            <label class="form-label text-sm fw-bold">Emoji</label>
            <div class="d-flex flex-wrap gap-2" id="folderEmojiPicker">
              <button class="btn btn-sm btn-outline-secondary folder-emoji-opt" data-emoji="">Tanpa</button>
              <button class="btn btn-sm btn-outline-secondary folder-emoji-opt" data-emoji="📁">📁</button>
              <button class="btn btn-sm btn-outline-secondary folder-emoji-opt" data-emoji="🏠">🏠</button>
              <button class="btn btn-sm btn-outline-secondary folder-emoji-opt" data-emoji="💼">💼</button>
              <button class="btn btn-sm btn-outline-secondary folder-emoji-opt" data-emoji="🎨">🎨</button>
              <button class="btn btn-sm btn-outline-secondary folder-emoji-opt" data-emoji="📷">📷</button>
              <button class="btn btn-sm btn-outline-secondary folder-emoji-opt" data-emoji="🎵">🎵</button>
              <button class="btn btn-sm btn-outline-secondary folder-emoji-opt" data-emoji="📝">📝</button>
              <button class="btn btn-sm btn-outline-secondary folder-emoji-opt" data-emoji="⭐">⭐</button>
              <button class="btn btn-sm btn-outline-secondary folder-emoji-opt" data-emoji="🔒">🔒</button>
              <button class="btn btn-sm btn-outline-secondary folder-emoji-opt" data-emoji="❤️">❤️</button>
              <button class="btn btn-sm btn-outline-secondary folder-emoji-opt" data-emoji="🚀">🚀</button>
            </div>
          </div>
        </div>
        <div class="modal-footer border-0 pt-0">
          <button type="button" class="btn btn-sm btn-primary" id="btnSaveFolderAppearance">Simpan</button>
        </div>
      </div>
    </div>
  </div>

  {{-- Expiry Modal --}}
  <div class="modal fade" id="expiryModal" tabindex="-1">
    <div class="modal-dialog modal-sm modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-header border-0 pb-0">
          <h6 class="modal-title fw-bold"><i class="fa fa-hourglass-half me-2 text-warning"></i>Set Kadaluarsa</h6>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <p class="text-sm text-muted">File akan otomatis dihapus setelah tanggal ini.</p>
          <input type="datetime-local" id="expiryInput" class="form-control form-control-sm">
        </div>
        <div class="modal-footer border-0 pt-0">
          <button type="button" class="btn btn-sm btn-outline-danger" id="btnRemoveExpiry">Hapus Kadaluarsa</button>
          <button type="button" class="btn btn-sm btn-primary" id="btnSetExpiry">Simpan</button>
        </div>
      </div>
    </div>
  </div>

  {{-- Batch Rename Modal --}}
  <div class="modal fade" id="batchRenameModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-header border-0 pb-0">
          <h6 class="modal-title fw-bold"><i class="fa fa-pen me-2 text-primary"></i>Batch Rename</h6>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label text-sm fw-bold">Pattern</label>
            <input type="text" id="batchRenamePattern" class="form-control form-control-sm" placeholder="Foto Liburan - {N}">
            <small class="text-muted">{n} = nomor, {N} = nomor 3 digit, {name} = nama asli, {ext} = ekstensi</small>
          </div>
          <div class="mb-3">
            <label class="form-label text-sm fw-bold">Mulai dari nomor</label>
            <input type="number" id="batchRenameStart" class="form-control form-control-sm" value="1" min="0">
          </div>
        </div>
        <div class="modal-footer border-0 pt-0">
          <button type="button" class="btn btn-sm btn-light" data-bs-dismiss="modal">Batal</button>
          <button type="button" class="btn btn-sm btn-primary" id="btnBatchRename">Rename</button>
        </div>
      </div>
    </div>
  </div>

  {{-- File Request Modal --}}
  <div class="modal fade" id="fileRequestModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-header border-0 pb-0">
          <h6 class="modal-title fw-bold"><i class="fa fa-inbox me-2 text-success"></i>File Request (Upload Link)</h6>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label text-sm fw-bold">Judul</label>
            <input type="text" id="fileRequestTitle" class="form-control form-control-sm" placeholder="Kirim dokumen ke saya">
          </div>
          <div class="mb-3">
            <label class="form-label text-sm fw-bold">Deskripsi (opsional)</label>
            <textarea id="fileRequestDesc" class="form-control form-control-sm" rows="2" placeholder="Instruksi untuk pengirim..."></textarea>
          </div>
          <div class="row">
            <div class="col-6 mb-3">
              <label class="form-label text-sm fw-bold">Maks file</label>
              <input type="number" id="fileRequestMaxFiles" class="form-control form-control-sm" value="10" min="1" max="100">
            </div>
            <div class="col-6 mb-3">
              <label class="form-label text-sm fw-bold">Maks ukuran (MB)</label>
              <input type="number" id="fileRequestMaxSize" class="form-control form-control-sm" value="0" min="0" placeholder="0 = Unlimited">
              <small class="text-muted" style="font-size:0.7rem;">0 = tanpa batas ukuran</small>
            </div>
          </div>
          <button class="btn btn-sm btn-primary w-100" id="btnCreateFileRequest"><i class="fa fa-plus me-1"></i>Buat Upload Link</button>
          <hr>
          <div id="fileRequestsList" style="max-height:200px;overflow-y:auto;">
            <p class="text-muted text-sm text-center">Memuat...</p>
          </div>
        </div>
      </div>
    </div>
  </div>

  {{-- New Text File Modal --}}
  <div class="modal fade" id="newTextFileModal" tabindex="-1">
    <div class="modal-dialog modal-sm modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-header border-0 pb-0">
          <h6 class="modal-title fw-bold"><i class="fa fa-file-lines me-2 text-primary"></i>File Baru</h6>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <input type="text" id="newTextFileName" class="form-control form-control-sm" placeholder="catatan.md">
          <small class="text-muted">Ekstensi: .txt, .md, .json, .html, .css, .js, dll</small>
        </div>
        <div class="modal-footer border-0 pt-0">
          <button type="button" class="btn btn-sm btn-light" data-bs-dismiss="modal">Batal</button>
          <button type="button" class="btn btn-sm btn-primary" id="btnCreateTextFile">Buat</button>
        </div>
      </div>
    </div>
  </div>
@endsection

@push('scripts')
<script src="{{ asset('admin/js/drive.js') }}?v={{ filemtime(public_path('admin/js/drive.js')) }}"></script>
@endpush
