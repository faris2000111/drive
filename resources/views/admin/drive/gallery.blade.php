@extends('admin.template.main')

@section('title', 'Gallery - Drive')
@section('page_title', 'Gallery')

@push('styles')
<link href="{{ asset('admin/css/drive.css') }}?v={{ filemtime(public_path('admin/css/drive.css')) }}" rel="stylesheet" />
<style>
  .gallery-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 0.75rem; }
  .gallery-item { position: relative; border-radius: 0.75rem; overflow: hidden; aspect-ratio: 1; cursor: pointer; transition: transform 0.2s, box-shadow 0.2s; }
  .gallery-item:hover { transform: scale(1.02); box-shadow: 0 8px 24px rgba(0,0,0,0.15); }
  .gallery-item img { width: 100%; height: 100%; object-fit: cover; }
  .gallery-item__overlay { position: absolute; inset: 0; background: linear-gradient(transparent 60%, rgba(0,0,0,0.7)); display: flex; align-items: flex-end; padding: 0.75rem; opacity: 0; transition: opacity 0.2s; }
  .gallery-item:hover .gallery-item__overlay { opacity: 1; }
  .gallery-item__name { color: #fff; font-size: 0.75rem; font-weight: 600; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
  .gallery-item__size { color: rgba(255,255,255,0.7); font-size: 0.65rem; }

  /* Lightbox */
  .lightbox { position: fixed; inset: 0; z-index: 99999; background: rgba(0,0,0,0.95); display: none; align-items: center; justify-content: center; flex-direction: column; }
  .lightbox.active { display: flex; }
  .lightbox__img { max-width: 90vw; max-height: 80vh; object-fit: contain; border-radius: 0.5rem; }
  .lightbox__close { position: absolute; top: 1rem; right: 1rem; color: #fff; font-size: 1.5rem; cursor: pointer; background: rgba(255,255,255,0.1); border: 0; width: 40px; height: 40px; border-radius: 50%; display: flex; align-items: center; justify-content: center; }
  .lightbox__close:hover { background: rgba(255,255,255,0.2); }
  .lightbox__nav { position: absolute; top: 50%; transform: translateY(-50%); color: #fff; font-size: 1.5rem; cursor: pointer; background: rgba(255,255,255,0.1); border: 0; width: 48px; height: 48px; border-radius: 50%; display: flex; align-items: center; justify-content: center; }
  .lightbox__nav:hover { background: rgba(255,255,255,0.2); }
  .lightbox__nav--prev { left: 1rem; }
  .lightbox__nav--next { right: 1rem; }
  .lightbox__info { position: absolute; bottom: 1.5rem; color: #fff; text-align: center; }
  .lightbox__info-name { font-weight: 600; font-size: 0.9rem; }
  .lightbox__info-meta { font-size: 0.75rem; opacity: 0.7; }
</style>
@endpush

@section('content')
  <div class="row g-3 drive-layout">
    <div class="col-lg-3 col-xl-2 mb-3 mb-lg-0">
      @include('admin.drive.partials.sidebar')
    </div>

    <div class="col-lg-9 col-xl-10">
      <div class="drive-toolbar">
        <div class="drive-toolbar__left">
          <h6 class="drive-toolbar-title"><i class="fa fa-images text-info"></i> Gallery</h6>
          @if ($currentFolder)
            <span class="drive-toolbar-subtitle">— {{ $currentFolder->name }}</span>
          @else
            <span class="drive-toolbar-subtitle">— Semua gambar</span>
          @endif
        </div>
        <div class="drive-toolbar__right">
          <a href="{{ route('admin.drive.index', $currentFolder ? ['folder' => $currentFolder->id] : []) }}" class="btn drive-btn drive-btn--ghost text-decoration-none">
            <i class="fa fa-arrow-left"></i> Kembali
          </a>
        </div>
      </div>

      @if ($images->isEmpty())
        <div class="drive-empty-card">
          <div class="drive-empty">
            <div class="drive-empty__icon">
              <i class="fa fa-images"></i>
            </div>
            <div class="drive-empty__title">Tidak ada gambar</div>
            <p class="drive-empty__text mb-0">Upload gambar ke Drive untuk melihatnya di gallery.</p>
          </div>
        </div>
      @else
        <div class="gallery-grid">
          @foreach ($images as $idx => $image)
            <div class="gallery-item" data-index="{{ $idx }}" data-name="{{ $image->name }}" data-size="{{ $image->human_size }}" data-date="{{ $image->created_at->format('d M Y') }}" data-url="{{ route('admin.drive.preview', $image) }}" data-download="{{ route('admin.drive.download', $image) }}">
              <img src="{{ route('admin.drive.thumbnail', $image) }}" alt="{{ $image->name }}" loading="lazy">
              <div class="gallery-item__overlay">
                <div>
                  <div class="gallery-item__name">{{ $image->name }}</div>
                  <div class="gallery-item__size">{{ $image->human_size }}</div>
                </div>
              </div>
            </div>
          @endforeach
        </div>
      @endif
    </div>
  </div>

  {{-- Lightbox --}}
  <div class="lightbox" id="lightbox">
    <button class="lightbox__close" id="lightboxClose"><i class="fa fa-times"></i></button>
    <button class="lightbox__nav lightbox__nav--prev" id="lightboxPrev"><i class="fa fa-chevron-left"></i></button>
    <button class="lightbox__nav lightbox__nav--next" id="lightboxNext"><i class="fa fa-chevron-right"></i></button>
    <img class="lightbox__img" id="lightboxImg" src="" alt="">
    <div class="lightbox__info">
      <div class="lightbox__info-name" id="lightboxName"></div>
      <div class="lightbox__info-meta" id="lightboxMeta"></div>
    </div>
  </div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
  var items = document.querySelectorAll('.gallery-item');
  var lightbox = document.getElementById('lightbox');
  var lightboxImg = document.getElementById('lightboxImg');
  var lightboxName = document.getElementById('lightboxName');
  var lightboxMeta = document.getElementById('lightboxMeta');
  var currentIndex = 0;
  var imageData = [];

  items.forEach(function(item, idx) {
    imageData.push({
      url: item.getAttribute('data-url'),
      name: item.getAttribute('data-name'),
      size: item.getAttribute('data-size'),
      date: item.getAttribute('data-date'),
    });

    item.addEventListener('click', function() {
      currentIndex = idx;
      showImage(currentIndex);
      lightbox.classList.add('active');
      document.body.style.overflow = 'hidden';
    });
  });

  function showImage(idx) {
    var data = imageData[idx];
    lightboxImg.src = data.url;
    lightboxName.textContent = data.name;
    lightboxMeta.textContent = data.size + ' • ' + data.date;
  }

  document.getElementById('lightboxClose').addEventListener('click', closeLightbox);
  lightbox.addEventListener('click', function(e) { if (e.target === lightbox) closeLightbox(); });

  function closeLightbox() {
    lightbox.classList.remove('active');
    document.body.style.overflow = '';
  }

  document.getElementById('lightboxPrev').addEventListener('click', function(e) {
    e.stopPropagation();
    currentIndex = (currentIndex - 1 + imageData.length) % imageData.length;
    showImage(currentIndex);
  });

  document.getElementById('lightboxNext').addEventListener('click', function(e) {
    e.stopPropagation();
    currentIndex = (currentIndex + 1) % imageData.length;
    showImage(currentIndex);
  });

  document.addEventListener('keydown', function(e) {
    if (!lightbox.classList.contains('active')) return;
    if (e.key === 'Escape') closeLightbox();
    if (e.key === 'ArrowLeft') { currentIndex = (currentIndex - 1 + imageData.length) % imageData.length; showImage(currentIndex); }
    if (e.key === 'ArrowRight') { currentIndex = (currentIndex + 1) % imageData.length; showImage(currentIndex); }
  });
});
</script>
@endpush
