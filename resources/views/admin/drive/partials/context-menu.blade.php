<ul class="dropdown-menu dropdown-menu-end shadow-sm">
  @if ($item->isFile())
    <li>
      <a class="dropdown-item btn-preview" href="#"
         data-id="{{ $item->id }}" data-name="{{ $item->name }}" data-ext="{{ $item->extension }}"
         data-mime="{{ $item->mime_type }}" data-size="{{ $item->human_size }}"
         data-date="{{ $item->created_at->format('d M Y, H:i') }}"
         data-url="{{ route('admin.drive.preview', $item) }}"
         data-download="{{ route('admin.drive.download', $item) }}">
        <i class="fa fa-eye me-2 text-info"></i>Preview
      </a>
    </li>
    <li>
      <a class="dropdown-item" href="{{ route('admin.drive.download', $item) }}">
        <i class="fa fa-download me-2 text-success"></i>Download
      </a>
    </li>
    <li><hr class="dropdown-divider"></li>
  @endif
  <li>
    <a class="dropdown-item btn-rename" href="#" data-id="{{ $item->id }}" data-name="{{ $item->name }}">
      <i class="fa fa-pen me-2 text-primary"></i>Rename
    </a>
  </li>
  <li>
    <a class="dropdown-item btn-move" href="#" data-id="{{ $item->id }}">
      <i class="fa fa-up-down-left-right me-2 text-secondary"></i>Pindahkan
    </a>
  </li>
  @if ($item->isFile())
    <li>
      <a class="dropdown-item btn-copy-item" href="#" data-id="{{ $item->id }}">
        <i class="fa fa-copy me-2 text-secondary"></i>Duplikat
      </a>
    </li>
  @endif
  <li>
    <a class="dropdown-item btn-share-item" href="#" data-id="{{ $item->id }}" data-name="{{ $item->name }}">
      <i class="fa fa-share-nodes me-2 text-purple"></i>Bagikan
    </a>
  </li>
  @if ($item->isFile())
    <li><hr class="dropdown-divider"></li>
    <li>
      <a class="dropdown-item btn-versions" href="#" data-id="{{ $item->id }}" data-name="{{ $item->name }}">
        <i class="fa fa-code-branch me-2 text-info"></i>Riwayat Versi
      </a>
    </li>
    <li>
      <a class="dropdown-item btn-comments" href="#" data-id="{{ $item->id }}" data-name="{{ $item->name }}">
        <i class="fa fa-comment me-2 text-primary"></i>Komentar
      </a>
    </li>
    <li>
      <a class="dropdown-item btn-file-tags" href="#" data-id="{{ $item->id }}" data-name="{{ $item->name }}">
        <i class="fa fa-tags me-2 text-success"></i>Tags
      </a>
    </li>
    <li>
      <a class="dropdown-item btn-activity" href="#" data-id="{{ $item->id }}" data-name="{{ $item->name }}">
        <i class="fa fa-clock-rotate-left me-2 text-warning"></i>Aktivitas
      </a>
    </li>
  @endif
  @if ($item->isFolder())
    <li><hr class="dropdown-divider"></li>
    <li>
      <a class="dropdown-item btn-folder-password" href="#" data-id="{{ $item->id }}" data-name="{{ $item->name }}" data-protected="{{ $item->isPasswordProtected() ? '1' : '0' }}">
        <i class="fa fa-lock me-2 text-warning"></i>{{ $item->isPasswordProtected() ? 'Ubah/Hapus Password' : 'Set Password' }}
      </a>
    </li>
    <li>
      <a class="dropdown-item btn-folder-size" href="#" data-id="{{ $item->id }}" data-name="{{ $item->name }}">
        <i class="fa fa-calculator me-2 text-info"></i>Hitung Ukuran
      </a>
    </li>
  @endif
  <li><hr class="dropdown-divider"></li>
  <li>
    <a class="dropdown-item text-danger btn-trash" href="#" data-id="{{ $item->id }}" data-name="{{ $item->name }}">
      <i class="fa fa-trash me-2"></i>Hapus
    </a>
  </li>
</ul>
