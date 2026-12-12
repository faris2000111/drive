<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>{{ $fileRequest->title }} - Upload File</title>
  <link href="https://fonts.googleapis.com/css?family=Inter:400,500,600,700" rel="stylesheet" />
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" />
  <style>
    * { margin: 0; padding: 0; box-sizing: border-box; }
    body { font-family: 'Inter', sans-serif; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 2rem 1rem; }
    .upload-card { background: #fff; border-radius: 1.5rem; padding: 2.5rem; max-width: 500px; width: 100%; box-shadow: 0 25px 50px rgba(0,0,0,0.15); }
    .upload-card__icon { width: 64px; height: 64px; border-radius: 1rem; background: linear-gradient(135deg, #667eea, #764ba2); display: flex; align-items: center; justify-content: center; margin: 0 auto 1.5rem; }
    .upload-card__icon i { font-size: 1.5rem; color: #fff; }
    .upload-card__title { font-size: 1.25rem; font-weight: 700; color: #1f2937; text-align: center; margin-bottom: 0.5rem; }
    .upload-card__desc { font-size: 0.85rem; color: #6b7280; text-align: center; margin-bottom: 2rem; line-height: 1.5; }
    .upload-zone { border: 2px dashed #d1d5db; border-radius: 1rem; padding: 2.5rem 1.5rem; text-align: center; cursor: pointer; transition: all 0.2s; }
    .upload-zone:hover, .upload-zone.dragover { border-color: #667eea; background: #f5f3ff; }
    .upload-zone__icon { font-size: 2.5rem; color: #9ca3af; margin-bottom: 0.75rem; }
    .upload-zone__text { font-size: 0.85rem; color: #6b7280; }
    .upload-zone__text strong { color: #667eea; }
    .file-list { margin-top: 1.5rem; }
    .file-item { display: flex; align-items: center; gap: 0.75rem; padding: 0.6rem 0; border-bottom: 1px solid #f3f4f6; font-size: 0.82rem; }
    .file-item__icon { color: #667eea; }
    .file-item__name { flex: 1; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; font-weight: 500; }
    .file-item__size { color: #9ca3af; font-size: 0.75rem; }
    .file-item__remove { color: #ef4444; cursor: pointer; border: none; background: none; }
    .btn-upload { display: block; width: 100%; padding: 0.75rem; border: none; border-radius: 0.75rem; background: linear-gradient(135deg, #667eea, #764ba2); color: #fff; font-weight: 600; font-size: 0.9rem; cursor: pointer; margin-top: 1.5rem; transition: transform 0.15s, box-shadow 0.15s; }
    .btn-upload:hover { transform: translateY(-1px); box-shadow: 0 8px 20px rgba(102, 126, 234, 0.35); }
    .btn-upload:disabled { opacity: 0.5; cursor: not-allowed; transform: none; box-shadow: none; }
    .upload-meta { display: flex; justify-content: center; gap: 1.5rem; margin-bottom: 1.5rem; font-size: 0.75rem; color: #9ca3af; }
    .progress-wrap { margin-top: 1.25rem; display: none; }
    .progress-bar-bg { width: 100%; height: 8px; background: #e5e7eb; border-radius: 999px; overflow: hidden; }
    .progress-bar-fill { width: 0%; height: 100%; background: linear-gradient(135deg, #667eea, #764ba2); transition: width 0.2s; }
    .progress-meta { display: flex; justify-content: space-between; font-size: 0.75rem; color: #6b7280; margin-top: 0.4rem; }
    .success-msg { text-align: center; padding: 2rem; }
    .success-msg i { font-size: 3rem; color: #10b981; margin-bottom: 1rem; }
    .success-msg h3 { color: #1f2937; margin-bottom: 0.5rem; }
    .success-msg p { color: #6b7280; font-size: 0.85rem; }
  </style>
</head>
<body>
  <div class="upload-card">
    <div id="uploadForm">
      <div class="upload-card__icon"><i class="fa fa-cloud-arrow-up"></i></div>
      <div class="upload-card__title">{{ $fileRequest->title }}</div>
      @if ($fileRequest->description)
        <div class="upload-card__desc">{{ $fileRequest->description }}</div>
      @endif
      <div class="upload-meta">
        <span><i class="fa fa-file me-1"></i> Maks {{ $fileRequest->max_files }} file</span>
        <span>
          <i class="fa fa-weight-hanging me-1"></i>
          @if ($fileRequest->max_file_size > 0)
            Maks {{ round($fileRequest->max_file_size / 1024, 0) }} MB/file
          @else
            Tanpa batas ukuran
          @endif
        </span>
      </div>

      <div class="upload-zone" id="dropZone">
        <div class="upload-zone__icon"><i class="fa fa-cloud-arrow-up"></i></div>
        <div class="upload-zone__text">Drag & drop file di sini atau <strong>klik untuk pilih</strong></div>
        <input type="file" id="fileInput" multiple style="display:none">
      </div>

      <div class="file-list" id="fileList"></div>
      <div class="progress-wrap" id="progressWrap">
        <div class="progress-bar-bg"><div class="progress-bar-fill" id="progressFill"></div></div>
        <div class="progress-meta">
          <span id="progressLabel">Mengupload...</span>
          <span id="progressPct">0%</span>
        </div>
      </div>
      <button class="btn-upload" id="btnSubmit" disabled>
        <i class="fa fa-paper-plane me-2"></i> Upload File
      </button>
    </div>

    <div id="successMsg" class="success-msg" style="display:none;">
      <i class="fa fa-circle-check"></i>
      <h3>Upload Berhasil!</h3>
      <p id="successText"></p>
    </div>
  </div>

  @php
    $parseIniBytes = static function ($val): int {
        $val = trim((string) $val);
        if ($val === '' || $val === '-1') return 0;
        $unit = strtolower(substr($val, -1));
        $num = (float) $val;
        return match ($unit) {
            'g' => (int) ($num * 1073741824),
            'm' => (int) ($num * 1048576),
            'k' => (int) ($num * 1024),
            default => (int) $num,
        };
    };
    $phpUp = $parseIniBytes(ini_get('upload_max_filesize'));
    $phpPost = $parseIniBytes(ini_get('post_max_size'));
    $phpEff = ($phpUp > 0 && $phpPost > 0) ? min($phpUp, $phpPost) : max($phpUp, $phpPost);
    $frChunkSize = 20 * 1024 * 1024;
    if ($phpEff > 0) {
        $frChunkSize = max(512 * 1024, min($frChunkSize, (int) floor($phpEff * 0.7)));
    }
  @endphp
  <script>
    var CHUNK_SIZE = {{ $frChunkSize }};
    var CHUNK_CONCURRENCY = 6;
    var selectedFiles = [];
    var dropZone = document.getElementById('dropZone');
    var fileInput = document.getElementById('fileInput');
    var fileList = document.getElementById('fileList');
    var btnSubmit = document.getElementById('btnSubmit');
    var progressWrap = document.getElementById('progressWrap');
    var progressFill = document.getElementById('progressFill');
    var progressLabel = document.getElementById('progressLabel');
    var progressPct = document.getElementById('progressPct');
    var maxFiles = {{ $fileRequest->max_files }};
    var maxFileSizeBytes = {{ $fileRequest->max_file_size > 0 ? $fileRequest->max_file_size * 1024 : 0 }};
    var chunkEndpoint = '{{ route("drive.file-request.upload-chunk", $fileRequest->token) }}';
    var completeEndpoint = '{{ route("drive.file-request.upload-chunk.complete", $fileRequest->token) }}';
    var csrfToken = document.querySelector('meta[name="csrf-token"]').content;

    function formatSize(bytes) {
      if (!bytes || bytes <= 0) return '0 B';
      var units = ['B', 'KB', 'MB', 'GB', 'TB'];
      var i = 0;
      while (bytes >= 1024 && i < units.length - 1) { bytes /= 1024; i++; }
      return bytes.toFixed(i >= 2 ? 2 : 1) + ' ' + units[i];
    }

    function makeUploadId() {
      if (window.crypto && typeof window.crypto.randomUUID === 'function') {
        return window.crypto.randomUUID().replace(/-/g, '');
      }
      return 'fr' + Date.now().toString(36) + Math.random().toString(36).slice(2, 12);
    }

    dropZone.addEventListener('click', function() { fileInput.click(); });
    dropZone.addEventListener('dragover', function(e) { e.preventDefault(); this.classList.add('dragover'); });
    dropZone.addEventListener('dragleave', function() { this.classList.remove('dragover'); });
    dropZone.addEventListener('drop', function(e) {
      e.preventDefault(); this.classList.remove('dragover');
      addFiles(e.dataTransfer.files);
    });
    fileInput.addEventListener('change', function() { addFiles(this.files); this.value = ''; });

    function addFiles(files) {
      for (var i = 0; i < files.length && selectedFiles.length < maxFiles; i++) {
        if (maxFileSizeBytes > 0 && files[i].size > maxFileSizeBytes) {
          alert('File "' + files[i].name + '" melebihi batas ukuran (' + formatSize(maxFileSizeBytes) + ').');
          continue;
        }
        selectedFiles.push(files[i]);
      }
      renderFileList();
    }

    function renderFileList() {
      var html = '';
      selectedFiles.forEach(function(f, idx) {
        html += '<div class="file-item"><span class="file-item__icon"><i class="fa fa-file"></i></span><span class="file-item__name">' + f.name + '</span><span class="file-item__size">' + formatSize(f.size) + '</span><button class="file-item__remove" onclick="removeFile(' + idx + ')"><i class="fa fa-times"></i></button></div>';
      });
      fileList.innerHTML = html;
      btnSubmit.disabled = selectedFiles.length === 0;
    }

    function removeFile(idx) { selectedFiles.splice(idx, 1); renderFileList(); }

    function uploadRequest(endpoint, formData, onProgress, timeoutMs) {
      return new Promise(function(resolve, reject) {
        var xhr = new XMLHttpRequest();
        xhr.open('POST', endpoint);
        xhr.timeout = timeoutMs || 120000;
        xhr.setRequestHeader('X-CSRF-TOKEN', csrfToken);
        xhr.setRequestHeader('Accept', 'application/json');
        xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');

        xhr.upload.addEventListener('progress', function(e) {
          if (e.lengthComputable && onProgress) onProgress(e.loaded, e.total);
        });
        xhr.addEventListener('load', function() {
          if (xhr.status >= 200 && xhr.status < 300) {
            try { resolve(JSON.parse(xhr.responseText)); } catch (e) { reject({ retryable: false, message: 'Respons tidak valid.' }); }
          } else {
            var msg = 'Upload gagal.';
            try { msg = JSON.parse(xhr.responseText).message || msg; } catch (e) {}
            var retryable = [408, 429, 500, 502, 503, 504].indexOf(xhr.status) !== -1;
            reject({ retryable: retryable, message: msg });
          }
        });
        xhr.addEventListener('timeout', function() {
          reject({ retryable: true, message: 'Waktu tunggu server habis (timeout).' });
        });
        xhr.addEventListener('error', function() {
          reject({ retryable: true, message: 'Koneksi terputus.' });
        });
        xhr.send(formData);
      });
    }

    function uploadSingleFileChunked(file, onFileProgress) {
      var uploadId = makeUploadId();
      var totalSize = file.size;
      var totalChunks = Math.max(1, Math.ceil(totalSize / CHUNK_SIZE));
      var chunkLoaded = new Array(totalChunks).fill(0);
      var nextIdx = 0;
      var failedError = null;

      function emitProgress() {
        var sum = 0;
        for (var i = 0; i < totalChunks; i++) sum += chunkLoaded[i];
        onFileProgress(Math.min(totalSize, sum));
      }

      function sendOne(idx) {
        var start = idx * CHUNK_SIZE;
        var end = Math.min(totalSize, start + CHUNK_SIZE);
        var blob = file.slice(start, end);
        var chunkBytes = end - start;
        var attempt = 0;

        function attemptSend() {
          if (failedError) return Promise.reject(failedError);
          var fd = new FormData();
          fd.append('upload_id', uploadId);
          fd.append('chunk', blob, file.name);
          fd.append('chunk_index', String(idx));
          fd.append('chunk_offset', String(start));
          fd.append('total_chunks', String(totalChunks));
          fd.append('total_size', String(totalSize));

          return uploadRequest(chunkEndpoint, fd, function(loaded, total) {
            var ratio = total > 0 ? Math.min(1, loaded / total) : 1;
            chunkLoaded[idx] = Math.round(chunkBytes * ratio);
            emitProgress();
          }, 120000).catch(function(err) {
            chunkLoaded[idx] = 0;
            emitProgress();
            if (!failedError && err && err.retryable && attempt < 3) {
              attempt++;
              return new Promise(function(r) { setTimeout(r, attempt * 1500); }).then(attemptSend);
            }
            throw err;
          });
        }

        return attemptSend().then(function() {
          chunkLoaded[idx] = chunkBytes;
          emitProgress();
        });
      }

      function worker() {
        if (failedError || nextIdx >= totalChunks) return Promise.resolve();
        var idx = nextIdx++;
        return sendOne(idx).then(worker).catch(function(err) {
          if (!failedError) failedError = err;
        });
      }

      var workers = [];
      for (var w = 0; w < Math.min(CHUNK_CONCURRENCY, totalChunks); w++) {
        workers.push(worker());
      }

      return Promise.all(workers).then(function() {
        if (failedError) return Promise.reject(failedError);

        var completeFd = new FormData();
        completeFd.append('upload_id', uploadId);
        completeFd.append('total_chunks', String(totalChunks));
        completeFd.append('total_size', String(totalSize));
        completeFd.append('filename', file.name);
        completeFd.append('mime_type', file.type || 'application/octet-stream');

        return uploadRequest(completeEndpoint, completeFd, null, 600000);
      });
    }

    btnSubmit.addEventListener('click', function() {
      if (selectedFiles.length === 0) return;
      btnSubmit.disabled = true;
      btnSubmit.innerHTML = '<i class="fa fa-spinner fa-spin me-2"></i> Mengupload...';
      progressWrap.style.display = 'block';
      progressFill.style.width = '0%';

      var totalAll = selectedFiles.reduce(function(sum, f) { return sum + f.size; }, 0);
      var completedBefore = 0;
      var uploadedCount = 0;
      var chain = Promise.resolve();

      selectedFiles.forEach(function(file, idx) {
        chain = chain.then(function() {
          return uploadSingleFileChunked(file, function(fileLoaded) {
            var overall = completedBefore + fileLoaded;
            var pct = totalAll > 0 ? Math.min(100, Math.round((overall / totalAll) * 100)) : 100;
            progressFill.style.width = pct + '%';
            progressPct.textContent = pct + '%';
            progressLabel.textContent = (selectedFiles.length > 1 ? '(' + (idx + 1) + '/' + selectedFiles.length + ') ' : '') +
              file.name + ' (' + formatSize(overall) + ' / ' + formatSize(totalAll) + ')';
          }).then(function() {
            completedBefore += file.size;
            uploadedCount++;
          });
        });
      });

      chain.then(function() {
        document.getElementById('uploadForm').style.display = 'none';
        document.getElementById('successMsg').style.display = 'block';
        document.getElementById('successText').textContent = uploadedCount + ' file berhasil diupload. Terima kasih!';
      }).catch(function(err) {
        alert((err && err.message) ? err.message : 'Upload gagal.');
        progressWrap.style.display = 'none';
        btnSubmit.disabled = false;
        btnSubmit.innerHTML = '<i class="fa fa-paper-plane me-2"></i> Upload File';
      });
    });
  </script>
</body>
</html>
