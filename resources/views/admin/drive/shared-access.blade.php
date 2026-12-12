<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>{{ $file->name }} — Public Drive</title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" />
  <style>
    * { margin: 0; padding: 0; box-sizing: border-box; }
    :root {
      --bg: #0b1120;
      --surface: #111827;
      --surface-elevated: #1e293b;
      --border: rgba(255, 255, 255, 0.1);
      --text: #f8fafc;
      --text-muted: #94a3b8;
      --primary: #6366f1;
      --primary-hover: #4f46e5;
    }
    body {
      font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
      background: var(--bg);
      color: var(--text);
      min-height: 100vh;
      display: flex;
      flex-direction: column;
    }

    /* ─── Top Bar (Google Drive Viewer Style) ─── */
    .viewer-topbar {
      position: sticky;
      top: 0;
      z-index: 50;
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 1rem;
      padding: 0.85rem 1.5rem;
      background: rgba(17, 24, 39, 0.88);
      backdrop-filter: blur(12px);
      -webkit-backdrop-filter: blur(12px);
      border-bottom: 1px solid var(--border);
    }
    .viewer-topbar__left {
      display: flex;
      align-items: center;
      gap: 0.85rem;
      min-width: 0;
      flex: 1;
    }
    .viewer-topbar__back {
      width: 36px;
      height: 36px;
      border-radius: 0.6rem;
      background: rgba(255, 255, 255, 0.08);
      color: var(--text);
      display: inline-flex;
      align-items: center;
      justify-content: center;
      text-decoration: none;
      flex-shrink: 0;
      transition: background 0.15s;
    }
    .viewer-topbar__back:hover { background: rgba(255, 255, 255, 0.16); }
    .viewer-topbar__icon {
      width: 38px;
      height: 38px;
      border-radius: 0.65rem;
      background: rgba(99, 102, 241, 0.16);
      display: inline-flex;
      align-items: center;
      justify-content: center;
      font-size: 1.05rem;
      flex-shrink: 0;
    }
    .viewer-topbar__meta {
      min-width: 0;
      flex: 1;
    }
    .viewer-topbar__name {
      font-size: 0.94rem;
      font-weight: 600;
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis;
    }
    .viewer-topbar__sub {
      font-size: 0.74rem;
      color: var(--text-muted);
      margin-top: 2px;
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis;
    }
    .viewer-topbar__actions {
      display: flex;
      align-items: center;
      gap: 0.55rem;
      flex-shrink: 0;
    }
    .v-btn {
      height: 38px;
      padding: 0 0.95rem;
      border-radius: 0.6rem;
      font-size: 0.82rem;
      font-weight: 600;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 0.45rem;
      border: 1px solid transparent;
      cursor: pointer;
      text-decoration: none;
      transition: all 0.15s ease;
      font-family: inherit;
    }
    .v-btn--ghost {
      background: rgba(255, 255, 255, 0.08);
      border-color: var(--border);
      color: var(--text);
    }
    .v-btn--ghost:hover { background: rgba(255, 255, 255, 0.15); }
    .v-btn--primary {
      background: linear-gradient(135deg, #4f46e5 0%, #6366f1 100%);
      color: #ffffff;
      box-shadow: 0 4px 14px rgba(99, 102, 241, 0.35);
    }
    .v-btn--primary:hover { filter: brightness(1.08); transform: translateY(-1px); }

    /* ─── Stage (File Preview Area) ─── */
    .viewer-stage {
      flex: 1;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 1.5rem;
      width: 100%;
    }
    .viewer-video-wrap {
      width: 100%;
      max-width: 1120px;
      background: #000;
      border-radius: 0.9rem;
      overflow: hidden;
      box-shadow: 0 24px 60px rgba(0, 0, 0, 0.6);
      border: 1px solid var(--border);
    }
    .viewer-video-wrap video {
      display: block;
      width: 100%;
      max-height: calc(100vh - 130px);
      background: #000;
      outline: none;
    }
    .viewer-image-wrap {
      max-width: 96vw;
      text-align: center;
    }
    .viewer-image-wrap img {
      max-width: 100%;
      max-height: calc(100vh - 130px);
      border-radius: 0.75rem;
      box-shadow: 0 20px 50px rgba(0, 0, 0, 0.5);
      cursor: zoom-in;
      transition: transform 0.2s ease;
    }
    .viewer-image-wrap img.is-zoomed {
      max-height: none;
      max-width: none;
      cursor: zoom-out;
    }
    .viewer-pdf-wrap {
      width: 100%;
      max-width: 1120px;
      height: calc(100vh - 120px);
      border-radius: 0.85rem;
      overflow: hidden;
      border: 1px solid var(--border);
      background: #1e293b;
    }
    .viewer-pdf-wrap iframe {
      width: 100%;
      height: 100%;
      border: 0;
    }
    .viewer-audio-card {
      width: 100%;
      max-width: 520px;
      background: var(--surface);
      border: 1px solid var(--border);
      border-radius: 1.25rem;
      padding: 2.5rem 2rem;
      text-align: center;
      box-shadow: 0 24px 50px rgba(0, 0, 0, 0.4);
    }
    .viewer-audio-card__disc {
      width: 88px;
      height: 88px;
      border-radius: 50%;
      background: linear-gradient(135deg, #4f46e5, #8b5cf6);
      display: inline-flex;
      align-items: center;
      justify-content: center;
      font-size: 2rem;
      color: #fff;
      margin-bottom: 1.25rem;
      box-shadow: 0 12px 30px rgba(99, 102, 241, 0.4);
    }
    .viewer-audio-card audio {
      width: 100%;
      margin-top: 1.5rem;
    }
    .viewer-text-wrap {
      width: 100%;
      max-width: 1000px;
      background: var(--surface);
      border: 1px solid var(--border);
      border-radius: 0.9rem;
      overflow: hidden;
      box-shadow: 0 20px 50px rgba(0, 0, 0, 0.4);
    }
    .viewer-text-wrap pre {
      padding: 1.5rem;
      max-height: calc(100vh - 150px);
      overflow: auto;
      font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
      font-size: 0.84rem;
      line-height: 1.65;
      color: #e2e8f0;
      white-space: pre-wrap;
      word-break: break-word;
    }
    .viewer-fallback-card {
      width: 100%;
      max-width: 460px;
      background: var(--surface);
      border: 1px solid var(--border);
      border-radius: 1.25rem;
      padding: 2.75rem 2rem;
      text-align: center;
      box-shadow: 0 24px 50px rgba(0, 0, 0, 0.4);
    }
    .viewer-fallback-card__icon {
      width: 82px;
      height: 82px;
      border-radius: 1.25rem;
      background: rgba(99, 102, 241, 0.14);
      display: inline-flex;
      align-items: center;
      justify-content: center;
      font-size: 2.2rem;
      margin-bottom: 1.25rem;
    }
    .viewer-fallback-card h2 {
      font-size: 1.05rem;
      font-weight: 700;
      margin-bottom: 0.45rem;
      word-break: break-word;
    }
    .viewer-fallback-card p {
      font-size: 0.84rem;
      color: var(--text-muted);
      margin-bottom: 1.5rem;
    }

    /* ─── Shared Folder View ─── */
    .folder-wrap {
      width: 100%;
      max-width: 960px;
      align-self: flex-start;
      margin: 0 auto;
    }
    .folder-list {
      background: var(--surface);
      border: 1px solid var(--border);
      border-radius: 1rem;
      overflow: hidden;
      box-shadow: 0 20px 50px rgba(0, 0, 0, 0.35);
    }
    .folder-list__item {
      display: flex;
      align-items: center;
      gap: 0.9rem;
      padding: 0.9rem 1.25rem;
      border-bottom: 1px solid var(--border);
      text-decoration: none;
      color: var(--text);
      transition: background 0.15s;
    }
    .folder-list__item:last-child { border-bottom: none; }
    .folder-list__item:hover { background: var(--surface-elevated); }
    .folder-list__icon {
      width: 40px;
      height: 40px;
      border-radius: 0.65rem;
      background: rgba(255, 255, 255, 0.06);
      display: inline-flex;
      align-items: center;
      justify-content: center;
      font-size: 1.1rem;
      flex-shrink: 0;
    }
    .folder-list__info { flex: 1; min-width: 0; }
    .folder-list__name {
      font-size: 0.88rem;
      font-weight: 600;
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis;
    }
    .folder-list__meta { font-size: 0.74rem; color: var(--text-muted); margin-top: 2px; }
    .folder-list__actions { display: flex; align-items: center; gap: 0.5rem; }

    /* Colors */
    .text-warning { color: #f59e0b; }
    .text-danger { color: #ef4444; }
    .text-primary { color: #6366f1; }
    .text-success { color: #10b981; }
    .text-info { color: #38bdf8; }
    .text-purple { color: #a78bfa; }
    .text-secondary, .text-muted { color: #94a3b8; }

    /* Toast */
    .v-toast {
      position: fixed;
      bottom: 1.5rem;
      left: 50%;
      transform: translateX(-50%) translateY(20px);
      background: #1e293b;
      color: #fff;
      border: 1px solid rgba(255,255,255,0.15);
      padding: 0.6rem 1.1rem;
      border-radius: 999px;
      font-size: 0.82rem;
      font-weight: 500;
      opacity: 0;
      pointer-events: none;
      transition: all 0.2s ease;
      z-index: 999;
      box-shadow: 0 10px 25px rgba(0,0,0,0.4);
    }
    .v-toast.show { opacity: 1; transform: translateX(-50%) translateY(0); }

    @media (max-width: 640px) {
      .viewer-topbar { padding: 0.7rem 0.9rem; }
      .v-btn span { display: none; }
      .v-btn { padding: 0 0.7rem; }
      .viewer-stage { padding: 0.75rem; }
    }
  </style>
</head>
<body>
  @php
    $ext = strtolower((string) $file->extension);
    $isVideo = $file->isFile() && in_array($ext, ['mp4', 'webm', 'ogg', 'm4v', 'mov', 'mkv']);
    $isAudio = $file->isFile() && in_array($ext, ['mp3', 'wav', 'ogg', 'flac', 'm4a', 'aac']);
    $isImage = $file->isFile() && in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg', 'bmp']);
    $isPdf   = $file->isFile() && $ext === 'pdf';
    $isText  = $file->isFile() && $textPreview !== null;

    $fileParam = ($file->id !== $rootFile->id) ? ['token' => $share->token, 'fileId' => $file->id] : ['token' => $share->token];
    $streamUrl = $file->isFile() ? route('drive.shared.stream', $fileParam) : null;
    $downloadUrl = $file->isFile() ? route('drive.shared.download', $fileParam) : null;
  @endphp

  {{-- Top Bar --}}
  <header class="viewer-topbar">
    <div class="viewer-topbar__left">
      @if ($file->id !== $rootFile->id)
        <a href="{{ route('drive.shared.access', ['token' => $share->token, 'file' => $file->parent_id !== $rootFile->id ? $file->parent_id : null]) }}" class="viewer-topbar__back" title="Kembali ke folder">
          <i class="fa fa-arrow-left"></i>
        </a>
      @endif
      <div class="viewer-topbar__icon {{ $file->icon_color }}">
        <i class="fa {{ $file->icon }}"></i>
      </div>
      <div class="viewer-topbar__meta">
        <div class="viewer-topbar__name" title="{{ $file->name }}">{{ $file->name }}</div>
        <div class="viewer-topbar__sub">
          @if ($file->isFile())
            {{ $file->human_size }} &middot;
          @else
            {{ $items->count() }} item &middot;
          @endif
          Dibagikan oleh {{ $share->sharedBy->name ?? 'Pemilik' }}
        </div>
      </div>
    </div>

    <div class="viewer-topbar__actions">
      <button type="button" class="v-btn v-btn--ghost" id="btnCopyPublicUrl" title="Salin link ini">
        <i class="fa fa-link"></i>
        <span>Salin Link</span>
      </button>
      @if ($downloadUrl)
        <a href="{{ $downloadUrl }}" class="v-btn v-btn--primary">
          <i class="fa fa-download"></i>
          <span>Download</span>
        </a>
      @endif
    </div>
  </header>

  {{-- Main Content --}}
  <main class="viewer-stage">
    @if ($file->isFolder())
      <div class="folder-wrap">
        @if ($items->isEmpty())
          <div class="viewer-fallback-card" style="margin: 2rem auto;">
            <div class="viewer-fallback-card__icon text-warning"><i class="fa fa-folder-open"></i></div>
            <h2>Folder ini kosong</h2>
            <p class="mb-0">Belum ada file di dalam folder yang dibagikan ini.</p>
          </div>
        @else
          <div class="folder-list">
            @foreach ($items as $item)
              <div class="folder-list__item">
                <a href="{{ route('drive.shared.access', ['token' => $share->token, 'file' => $item->id]) }}" style="display:flex;align-items:center;gap:0.9rem;flex:1;min-width:0;text-decoration:none;color:inherit;">
                  <div class="folder-list__icon {{ $item->icon_color }}">
                    <i class="fa {{ $item->icon }}"></i>
                  </div>
                  <div class="folder-list__info">
                    <div class="folder-list__name">{{ $item->name }}</div>
                    <div class="folder-list__meta">
                      {{ $item->isFolder() ? 'Folder' : ($item->human_size . ' • ' . strtoupper($item->extension)) }}
                    </div>
                  </div>
                </a>
                <div class="folder-list__actions">
                  @if ($item->isFile())
                    <a href="{{ route('drive.shared.access', ['token' => $share->token, 'file' => $item->id]) }}" class="v-btn v-btn--ghost" style="height:34px;padding:0 0.7rem;font-size:0.76rem;" title="Lihat">
                      <i class="fa fa-eye"></i>
                    </a>
                    <a href="{{ route('drive.shared.download', ['token' => $share->token, 'fileId' => $item->id]) }}" class="v-btn v-btn--primary" style="height:34px;padding:0 0.7rem;font-size:0.76rem;" title="Download">
                      <i class="fa fa-download"></i>
                    </a>
                  @else
                    <a href="{{ route('drive.shared.access', ['token' => $share->token, 'file' => $item->id]) }}" class="v-btn v-btn--ghost" style="height:34px;padding:0 0.7rem;font-size:0.76rem;">
                      <i class="fa fa-chevron-right"></i>
                    </a>
                  @endif
                </div>
              </div>
            @endforeach
          </div>
        @endif
      </div>
    @elseif ($isVideo)
      <div class="viewer-video-wrap">
        <video controls playsinline preload="metadata">
          <source src="{{ $streamUrl }}" type="{{ $file->mime_type ?: 'video/mp4' }}">
          Browser Anda tidak mendukung pemutaran video ini. <a href="{{ $downloadUrl }}" style="color:#818cf8;">Download video</a>.
        </video>
      </div>
    @elseif ($isImage)
      <div class="viewer-image-wrap">
        <img src="{{ $streamUrl }}" alt="{{ $file->name }}" id="publicImagePreview" title="Klik untuk perbesar / perkecil">
      </div>
    @elseif ($isAudio)
      <div class="viewer-audio-card">
        <div class="viewer-audio-card__disc"><i class="fa fa-music"></i></div>
        <h2 style="font-size:1.05rem;font-weight:700;word-break:break-word;">{{ $file->name }}</h2>
        <p style="font-size:0.8rem;color:var(--text-muted);margin-top:0.3rem;">{{ $file->human_size }}</p>
        <audio controls preload="metadata">
          <source src="{{ $streamUrl }}" type="{{ $file->mime_type ?: 'audio/mpeg' }}">
        </audio>
      </div>
    @elseif ($isPdf)
      <div class="viewer-pdf-wrap">
        <iframe src="{{ $streamUrl }}" title="{{ $file->name }}"></iframe>
      </div>
    @elseif ($isText)
      <div class="viewer-text-wrap">
        <pre>{{ $textPreview }}</pre>
      </div>
    @else
      <div class="viewer-fallback-card">
        <div class="viewer-fallback-card__icon {{ $file->icon_color }}">
          <i class="fa {{ $file->icon }}"></i>
        </div>
        <h2>{{ $file->name }}</h2>
        <p>{{ $file->human_size }} &middot; {{ strtoupper($file->extension ?: 'FILE') }}<br>Preview langsung belum tersedia untuk tipe file ini.</p>
        <a href="{{ $downloadUrl }}" class="v-btn v-btn--primary" style="width:100%;height:42px;">
          <i class="fa fa-download"></i>
          <span>Download File</span>
        </a>
      </div>
    @endif
  </main>

  <div class="v-toast" id="vToast">Link disalin ke clipboard!</div>

  <script>
    (function () {
      var img = document.getElementById('publicImagePreview');
      if (img) {
        img.addEventListener('click', function () {
          img.classList.toggle('is-zoomed');
        });
      }

      var toast = document.getElementById('vToast');
      function showToast(msg) {
        toast.textContent = msg;
        toast.classList.add('show');
        setTimeout(function () { toast.classList.remove('show'); }, 2200);
      }

      function copyText(text) {
        if (navigator.clipboard && window.isSecureContext) {
          return navigator.clipboard.writeText(text).catch(fallback);
        }
        return fallback();
        function fallback() {
          return new Promise(function (resolve, reject) {
            var ta = document.createElement('textarea');
            ta.value = text;
            ta.setAttribute('readonly', '');
            ta.style.position = 'fixed';
            ta.style.left = '-9999px';
            document.body.appendChild(ta);
            ta.select();
            var ok = false;
            try { ok = document.execCommand('copy'); } catch (e) {}
            document.body.removeChild(ta);
            ok ? resolve() : reject();
          });
        }
      }

      var copyBtn = document.getElementById('btnCopyPublicUrl');
      if (copyBtn) {
        copyBtn.addEventListener('click', function () {
          copyText(window.location.href)
            .then(function () { showToast('Link publik disalin!'); })
            .catch(function () { showToast('Gagal menyalin link.'); });
        });
      }
    })();
  </script>
</body>
</html>
