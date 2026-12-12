/**
 * Drive File Manager - JavaScript
 */
(function () {
  'use strict';

  var csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;
  var driveBaseUrl = (function () {
    var path = window.location.pathname || '';
    if (path.indexOf('/admin/drive') !== -1) {
      return path.replace(/\/admin\/drive(?:\/.*)?$/, '') + '/admin/drive';
    }
    var meta = document.querySelector('meta[name="drive-base-url"]')?.content;
    return (meta || '/admin/drive').replace(/\/+$/, '');
  })();

  function driveUrl(suffix) {
    return driveBaseUrl + (suffix.charAt(0) === '/' ? suffix : '/' + suffix);
  }

  var currentRenameId = null;
  var currentMoveId = null;
  var currentShareId = null;
  var selectedMoveTarget = null;

  // ─── Helpers ───

  function ajax(url, options) {
    options = options || {};
    options.headers = Object.assign({
      'X-CSRF-TOKEN': csrfToken,
      'Accept': 'application/json',
      'X-Requested-With': 'XMLHttpRequest'
    }, options.headers || {});

    return fetch(url, options).then(function (r) {
      if (!r.ok) throw new Error('Request failed: ' + r.status);
      return r.json();
    });
  }

  function showToast(message, type) {
    type = type || 'success';
    Swal.fire({
      toast: true,
      position: 'top-end',
      icon: type,
      title: message,
      showConfirmButton: false,
      timer: 3000,
      timerProgressBar: true
    });
  }

  function copyToClipboard(text) {
    if (!text) return Promise.reject(new Error('Teks kosong'));

    function fallbackCopy() {
      return new Promise(function (resolve, reject) {
        var textarea = document.createElement('textarea');
        textarea.value = text;
        textarea.setAttribute('readonly', '');
        textarea.style.position = 'fixed';
        textarea.style.top = '0';
        textarea.style.left = '-9999px';
        textarea.style.opacity = '0';

        // Mount inside active Bootstrap modal if one is open (avoids modal focus-trap blocking select/copy)
        var container = document.querySelector('.modal.show') || document.body;
        container.appendChild(textarea);
        textarea.focus();
        textarea.select();
        textarea.setSelectionRange(0, textarea.value.length);

        var ok = false;
        try {
          ok = document.execCommand('copy');
        } catch (e) {
          ok = false;
        }
        container.removeChild(textarea);
        if (ok) resolve();
        else reject(new Error('Clipboard blocked'));
      });
    }

    if (navigator.clipboard && window.isSecureContext) {
      return navigator.clipboard.writeText(text).catch(fallbackCopy);
    }
    return fallbackCopy();
  }

  // ─── View Toggle ───

  function initViewToggle() {
    var btnGrid = document.getElementById('btnViewGrid');
    var btnList = document.getElementById('btnViewList');
    var viewGrid = document.getElementById('viewGrid');
    var viewList = document.getElementById('viewList');

    if (!btnGrid || !btnList) return;

    // Restore preference
    var saved = localStorage.getItem('drive_view') || 'grid';
    if (saved === 'list') {
      btnList.click();
    }

    btnGrid.addEventListener('click', function () {
      btnGrid.classList.add('active');
      btnList.classList.remove('active');
      if (viewGrid) viewGrid.classList.remove('d-none');
      if (viewList) viewList.classList.add('d-none');
      localStorage.setItem('drive_view', 'grid');
    });

    btnList.addEventListener('click', function () {
      btnList.classList.add('active');
      btnGrid.classList.remove('active');
      if (viewList) viewList.classList.remove('d-none');
      if (viewGrid) viewGrid.classList.add('d-none');
      localStorage.setItem('drive_view', 'list');
    });

    // Apply saved preference on load
    if (saved === 'list' && viewGrid && viewList) {
      btnList.classList.add('active');
      btnGrid.classList.remove('active');
      viewList.classList.remove('d-none');
      viewGrid.classList.add('d-none');
    }
  }

  // ─── Search ───

  function initSearch() {
    var input = document.getElementById('driveSearchInput');
    if (!input) return;

    // Nuclear option: force clear after browser autofill kicks in
    input.value = '';
    setTimeout(function () { input.value = ''; }, 50);
    setTimeout(function () { input.value = ''; }, 200);
    setTimeout(function () { input.value = ''; }, 500);

    input.addEventListener('input', function () {
      var q = this.value.toLowerCase().trim();
      document.querySelectorAll('.drive-searchable').forEach(function (el) {
        var name = (el.getAttribute('data-name') || '').toLowerCase();
        el.style.display = name.includes(q) ? '' : 'none';
      });
    });
  }

  // ─── Upload (Parallel Chunked for maximum speed & unlimited file size) ───

  var metaChunkSize = parseInt(document.querySelector('meta[name="drive-chunk-size"]')?.content || '', 10);
  var CHUNK_SIZE = (metaChunkSize && metaChunkSize >= 262144) ? metaChunkSize : (8 * 1024 * 1024);
  var CHUNK_CONCURRENCY = 6;
  var MAX_CHUNK_RETRIES = 3;
  var CHUNK_TIMEOUT_MS = 180000;
  var COMPLETE_TIMEOUT_MS = 600000;
  var activeUploadController = null;

  function formatFileSize(bytes) {
    if (!bytes || bytes <= 0) return '0 B';
    var units = ['B', 'KB', 'MB', 'GB', 'TB'];
    var i = 0;
    var val = bytes;
    while (val >= 1024 && i < units.length - 1) {
      val /= 1024;
      i++;
    }
    return val.toFixed(i >= 2 ? 2 : 1) + ' ' + units[i];
  }

  function generateUploadId() {
    if (window.crypto && typeof window.crypto.randomUUID === 'function') {
      return window.crypto.randomUUID().replace(/-/g, '');
    }
    return 'u' + Date.now().toString(36) + Math.random().toString(36).slice(2, 12);
  }

  function parseErrorResponse(xhr, fallback) {
    try {
      var json = JSON.parse(xhr.responseText);
      if (json.message) return json.message;
      if (json.errors) {
        var firstKey = Object.keys(json.errors)[0];
        if (firstKey && json.errors[firstKey][0]) return json.errors[firstKey][0];
      }
    } catch (e) {}
    return fallback + (xhr.status ? ' (HTTP ' + xhr.status + ')' : '');
  }

  function sendChunkRequest(endpoint, formData, controller, onChunkProgress, timeoutMs) {
    return new Promise(function (resolve, reject) {
      if (controller && controller.aborted) {
        return reject({ aborted: true });
      }

      var xhr = new XMLHttpRequest();
      if (controller) {
        if (!controller.activeXhrs) controller.activeXhrs = [];
        controller.activeXhrs.push(xhr);
      }

      function detachXhr() {
        if (controller && controller.activeXhrs) {
          var pos = controller.activeXhrs.indexOf(xhr);
          if (pos !== -1) controller.activeXhrs.splice(pos, 1);
        }
      }

      xhr.open('POST', endpoint);
      xhr.timeout = timeoutMs || CHUNK_TIMEOUT_MS;
      xhr.setRequestHeader('X-CSRF-TOKEN', csrfToken);
      xhr.setRequestHeader('Accept', 'application/json');
      xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');

      xhr.upload.addEventListener('progress', function (e) {
        if (e.lengthComputable && typeof onChunkProgress === 'function') {
          onChunkProgress(e.loaded, e.total);
        }
      });

      xhr.addEventListener('load', function () {
        detachXhr();
        if (xhr.status >= 200 && xhr.status < 300) {
          try {
            resolve(JSON.parse(xhr.responseText));
          } catch (e) {
            console.error('[Drive Upload] Invalid JSON response:', xhr.status, xhr.responseText?.slice(0, 300));
            reject({ retryable: false, message: 'Respons server tidak valid (bukan JSON).' });
          }
        } else {
          console.error('[Drive Upload] HTTP error:', xhr.status, endpoint, xhr.responseText?.slice(0, 300));
          var retryable = [408, 429, 500, 502, 503, 504].indexOf(xhr.status) !== -1;
          reject({ retryable: retryable, message: parseErrorResponse(xhr, 'Upload gagal') });
        }
      });

      xhr.addEventListener('timeout', function () {
        detachXhr();
        console.error('[Drive Upload] Request timed out:', endpoint);
        reject({ retryable: true, message: 'Waktu tunggu server habis (timeout).' });
      });

      xhr.addEventListener('error', function () {
        detachXhr();
        console.error('[Drive Upload] Network error:', endpoint);
        reject({ retryable: true, message: 'Koneksi terputus saat mengupload.' });
      });

      xhr.addEventListener('abort', function () {
        detachXhr();
        reject({ aborted: true });
      });

      xhr.send(formData);
    });
  }

  function uploadFileInChunks(file, chunkEndpoint, completeEndpoint, cancelEndpoint, extraFields, controller, onProgress, onMerging) {
    var uploadId = generateUploadId();
    var totalSize = file.size;
    var totalChunks = Math.max(1, Math.ceil(totalSize / CHUNK_SIZE));
    var chunkLoaded = new Array(totalChunks).fill(0);
    var completedChunks = 0;
    var nextChunkIdx = 0;
    var failedError = null;

    if (controller) {
      controller.activeUploadId = uploadId;
      controller.cancelEndpoint = cancelEndpoint;
    }

    function reportProgress() {
      if (typeof onProgress !== 'function') return;
      var sum = 0;
      for (var i = 0; i < totalChunks; i++) sum += chunkLoaded[i];
      onProgress(Math.min(totalSize, sum), totalSize, completedChunks, totalChunks);
    }

    function uploadSingleChunk(idx) {
      var start = idx * CHUNK_SIZE;
      var end = Math.min(totalSize, start + CHUNK_SIZE);
      var blob = file.slice(start, end);
      var chunkBytes = end - start;
      var attempt = 0;

      function tryUpload() {
        if (failedError || (controller && controller.aborted)) {
          return Promise.reject(failedError || { aborted: true });
        }

        var formData = new FormData();
        formData.append('upload_id', uploadId);
        formData.append('chunk', blob, file.name);
        formData.append('chunk_index', String(idx));
        formData.append('total_chunks', String(totalChunks));

        return sendChunkRequest(chunkEndpoint, formData, controller, function (loaded, total) {
          var ratio = total > 0 ? Math.min(1, loaded / total) : 1;
          chunkLoaded[idx] = Math.round(chunkBytes * ratio);
          reportProgress();
        }, CHUNK_TIMEOUT_MS).catch(function (err) {
          chunkLoaded[idx] = 0;
          reportProgress();
          if (err && err.aborted) throw err;
          if (!failedError && err && err.retryable && attempt < MAX_CHUNK_RETRIES) {
            attempt++;
            var delayMs = attempt * 1500;
            return new Promise(function (res) { setTimeout(res, delayMs); }).then(tryUpload);
          }
          throw err;
        });
      }

      return tryUpload().then(function () {
        chunkLoaded[idx] = chunkBytes;
        completedChunks++;
        reportProgress();
      });
    }

    function worker() {
      if (failedError || (controller && controller.aborted)) {
        return Promise.resolve();
      }
      if (nextChunkIdx >= totalChunks) {
        return Promise.resolve();
      }
      var idx = nextChunkIdx++;
      return uploadSingleChunk(idx).then(worker).catch(function (err) {
        if (!failedError) {
          failedError = err;
          if (controller && controller.activeXhrs) {
            controller.activeXhrs.slice().forEach(function (x) { try { x.abort(); } catch (e) {} });
          }
        }
      });
    }

    var workerCount = Math.min(CHUNK_CONCURRENCY, totalChunks);
    var workers = [];
    for (var w = 0; w < workerCount; w++) {
      workers.push(worker());
    }

    return Promise.all(workers).then(function () {
      if (controller && controller.aborted) {
        return Promise.reject({ aborted: true });
      }
      if (failedError) {
        return Promise.reject(failedError);
      }

      if (typeof onMerging === 'function') onMerging();

      var completeData = new FormData();
      completeData.append('upload_id', uploadId);
      completeData.append('total_chunks', String(totalChunks));
      completeData.append('total_size', String(totalSize));
      completeData.append('filename', file.name);
      completeData.append('mime_type', file.type || 'application/octet-stream');

      if (extraFields) {
        Object.keys(extraFields).forEach(function (key) {
          if (extraFields[key] !== null && extraFields[key] !== undefined && extraFields[key] !== '') {
            completeData.append(key, String(extraFields[key]));
          }
        });
      }

      return sendChunkRequest(completeEndpoint, completeData, controller, null, COMPLETE_TIMEOUT_MS).then(function (data) {
        if (controller && controller.activeUploadId === uploadId) {
          controller.activeUploadId = null;
        }
        return data;
      });
    });
  }

  function initUpload() {
    var btnUpload = document.getElementById('btnUpload');
    var btnUploadEmpty = document.getElementById('btnUploadEmpty');
    var btnSidebarUpload = document.getElementById('btnSidebarUpload');
    var btnCancelUpload = document.getElementById('btnCancelUpload');
    var fileInput = document.getElementById('fileInput');
    var dropZone = document.getElementById('dropZone');

    if (btnUpload) btnUpload.addEventListener('click', function () { fileInput.click(); });
    if (btnUploadEmpty) btnUploadEmpty.addEventListener('click', function () { fileInput.click(); });
    if (btnSidebarUpload) btnSidebarUpload.addEventListener('click', function () { fileInput.click(); });

    if (btnCancelUpload) {
      btnCancelUpload.addEventListener('click', function () {
        if (!activeUploadController) return;
        activeUploadController.aborted = true;
        if (activeUploadController.activeXhrs) {
          activeUploadController.activeXhrs.slice().forEach(function (x) {
            try { x.abort(); } catch (e) {}
          });
        }
        if (activeUploadController.activeUploadId && activeUploadController.cancelEndpoint) {
          var fd = new FormData();
          fd.append('upload_id', activeUploadController.activeUploadId);
          fetch(activeUploadController.cancelEndpoint, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' },
            body: fd
          }).catch(function () {});
        }
      });
    }

    if (fileInput) {
      fileInput.addEventListener('change', function () {
        if (this.files.length > 0) uploadFiles(this.files);
        this.value = '';
      });
    }

    // Drag & Drop
    if (dropZone) {
      var dragCounter = 0;

      document.addEventListener('dragenter', function (e) {
        e.preventDefault();
        dragCounter++;
        if (e.dataTransfer && e.dataTransfer.types.indexOf('Files') !== -1) {
          dropZone.classList.remove('d-none');
        }
      });

      document.addEventListener('dragleave', function (e) {
        e.preventDefault();
        dragCounter--;
        if (dragCounter <= 0) {
          dragCounter = 0;
          dropZone.classList.add('d-none');
        }
      });

      document.addEventListener('dragover', function (e) { e.preventDefault(); });

      dropZone.addEventListener('drop', function (e) {
        e.preventDefault();
        dragCounter = 0;
        dropZone.classList.add('d-none');
        if (e.dataTransfer.files.length > 0) uploadFiles(e.dataTransfer.files);
      });
    }
  }

  function uploadFiles(fileList) {
    if (activeUploadController) {
      showToast('Masih ada proses upload yang berjalan.', 'warning');
      return;
    }

    var files = Array.prototype.slice.call(fileList);
    if (files.length === 0) return;

    var progressEl = document.getElementById('uploadProgress');
    var progressBar = document.getElementById('uploadBar');
    var progressText = document.getElementById('uploadText');
    var progressSubText = document.getElementById('uploadSubText');
    var progressSpeedText = document.getElementById('uploadSpeedText');

    var totalBytesAll = files.reduce(function (sum, f) { return sum + f.size; }, 0);
    var completedBytesBefore = 0;
    var startedAt = Date.now();

    var urlParams = new URLSearchParams(window.location.search);
    var folderId = urlParams.get('folder');
    var extraFields = folderId ? { parent_id: folderId } : {};

    var controller = { aborted: false, activeXhrs: [], activeUploadId: null, cancelEndpoint: null };
    activeUploadController = controller;

    if (progressEl) progressEl.classList.remove('d-none');
    if (progressBar) progressBar.style.width = '0%';
    if (progressText) progressText.textContent = 'Menyiapkan upload...';
    if (progressSubText) progressSubText.textContent = '0 B / ' + formatFileSize(totalBytesAll);
    if (progressSpeedText) progressSpeedText.textContent = '';

    var speedSamples = [{ time: startedAt, bytes: 0 }];
    var lastSpeedRender = 0;
    var uploadedCount = 0;
    var chain = Promise.resolve();

    files.forEach(function (file, idx) {
      chain = chain.then(function () {
        if (controller.aborted) return Promise.reject({ aborted: true });

        return uploadFileInChunks(
          file,
          driveUrl('/upload-chunk'),
          driveUrl('/upload-chunk/complete'),
          driveUrl('/upload-chunk/cancel'),
          extraFields,
          controller,
          function (fileLoaded, fileTotal, partDone, partTotal) {
            var overallLoaded = completedBytesBefore + fileLoaded;
            var pct = totalBytesAll > 0 ? Math.min(100, Math.round((overallLoaded / totalBytesAll) * 100)) : 100;
            var prefix = files.length > 1 ? '(' + (idx + 1) + '/' + files.length + ') ' : '';

            if (progressBar) progressBar.style.width = pct + '%';
            if (progressText) progressText.textContent = prefix + file.name + ' — ' + pct + '%';
            if (progressSubText) {
              progressSubText.textContent = formatFileSize(overallLoaded) + ' / ' + formatFileSize(totalBytesAll) +
                (partTotal > 1 ? ' (bagian ' + partDone + '/' + partTotal + ')' : '');
            }

            var now = Date.now();
            if (progressSpeedText && now - lastSpeedRender >= 400) {
              lastSpeedRender = now;
              speedSamples.push({ time: now, bytes: overallLoaded });
              while (speedSamples.length > 2 && now - speedSamples[0].time > 4000) {
                speedSamples.shift();
              }
              var oldest = speedSamples[0];
              var dt = (now - oldest.time) / 1000;
              var db = overallLoaded - oldest.bytes;
              if (dt > 0.3 && db > 0) {
                var bytesPerSec = db / dt;
                var remainingBytes = Math.max(0, totalBytesAll - overallLoaded);
                var etaSec = bytesPerSec > 0 ? Math.ceil(remainingBytes / bytesPerSec) : 0;
                var etaLabel = etaSec >= 60
                  ? Math.floor(etaSec / 60) + 'm ' + (etaSec % 60) + 'd'
                  : etaSec + 'd';
                progressSpeedText.textContent = formatFileSize(bytesPerSec) + '/s' + (etaSec > 0 ? ' • sisa ~' + etaLabel : '');
              }
            }
          },
          function () {
            if (progressText) progressText.textContent = file.name + ' — Menyimpan di server...';
            if (progressSpeedText) progressSpeedText.textContent = 'Menggabungkan file...';
          }
        ).then(function () {
          completedBytesBefore += file.size;
          uploadedCount++;
        });
      });
    });

    chain.then(function () {
      activeUploadController = null;
      if (progressEl) progressEl.classList.add('d-none');
      showToast(uploadedCount + ' file berhasil diupload.');
      setTimeout(function () { window.location.reload(); }, 800);
    }).catch(function (err) {
      activeUploadController = null;
      if (progressEl) progressEl.classList.add('d-none');
      if (err && err.aborted) {
        showToast('Upload dibatalkan.', 'info');
      } else {
        showToast((err && err.message) ? err.message : 'Upload gagal.', 'error');
      }
      if (uploadedCount > 0) {
        setTimeout(function () { window.location.reload(); }, 1200);
      }
    });
  }

  // ─── Star Toggle ───

  function initStar() {
    document.addEventListener('click', function (e) {
      var btn = e.target.closest('.btn-star');
      if (!btn) return;
      e.preventDefault();
      e.stopPropagation();

      var id = btn.getAttribute('data-id');
      var icon = btn.querySelector('i');

      ajax(driveUrl('/' + id + '/star'), { method: 'POST' })
        .then(function (data) {
          icon.className = data.starred ? 'fas fa-star text-warning' : 'far fa-star';
          showToast(data.message);
        })
        .catch(function () { showToast('Gagal.', 'error'); });
    });
  }

  // ─── Rename ───

  function initRename() {
    document.addEventListener('click', function (e) {
      var btn = e.target.closest('.btn-rename');
      if (!btn) return;
      e.preventDefault();

      currentRenameId = btn.getAttribute('data-id');
      document.getElementById('renameInput').value = btn.getAttribute('data-name');
      new bootstrap.Modal(document.getElementById('renameModal')).show();
    });

    var btnConfirm = document.getElementById('btnRenameConfirm');
    if (btnConfirm) {
      btnConfirm.addEventListener('click', function () {
        var newName = document.getElementById('renameInput').value.trim();
        if (!newName || !currentRenameId) return;

        ajax(driveUrl('/' + currentRenameId + '/rename'), {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ name: newName })
        }).then(function (data) {
          showToast(data.message);
          bootstrap.Modal.getInstance(document.getElementById('renameModal')).hide();
          setTimeout(function () { window.location.reload(); }, 600);
        }).catch(function () { showToast('Gagal rename.', 'error'); });
      });
    }
  }

  // ─── Move ───

  function initMove() {
    document.addEventListener('click', function (e) {
      var btn = e.target.closest('.btn-move');
      if (!btn) return;
      e.preventDefault();

      currentMoveId = btn.getAttribute('data-id');
      selectedMoveTarget = null;
      loadFolderTree();
      new bootstrap.Modal(document.getElementById('moveModal')).show();
    });

    var btnMoveConfirm = document.getElementById('btnMoveConfirm');
    if (btnMoveConfirm) {
      btnMoveConfirm.addEventListener('click', function () {
        if (!currentMoveId) return;

        ajax(driveUrl('/' + currentMoveId + '/move'), {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ parent_id: selectedMoveTarget })
        }).then(function (data) {
          showToast(data.message);
          bootstrap.Modal.getInstance(document.getElementById('moveModal')).hide();
          setTimeout(function () { window.location.reload(); }, 600);
        }).catch(function () { showToast('Gagal memindahkan.', 'error'); });
      });
    }
  }

  function loadFolderTree() {
    var container = document.getElementById('folderTree');
    if (!container) return;

    container.innerHTML = '<div class="text-center py-3"><div class="spinner-border spinner-border-sm"></div></div>';

    ajax(driveUrl('/folders/tree')).then(function (folders) {
      var html = '<a href="#" class="list-group-item list-group-item-action folder-option active" data-id="">' +
        '<i class="fa fa-hard-drive me-2 text-primary"></i> Drive Saya (Root)</a>';

      folders.forEach(function (f) {
        if (String(f.id) === String(currentMoveId)) return;
        html += '<a href="#" class="list-group-item list-group-item-action folder-option" data-id="' + f.id + '">' +
          '<i class="fa fa-folder text-warning me-2"></i> ' + f.name + '</a>';
      });

      container.innerHTML = html;
      selectedMoveTarget = null;

      container.querySelectorAll('.folder-option').forEach(function (opt) {
        opt.addEventListener('click', function (e) {
          e.preventDefault();
          container.querySelectorAll('.folder-option').forEach(function (o) { o.classList.remove('active'); });
          this.classList.add('active');
          selectedMoveTarget = this.getAttribute('data-id') || null;
        });
      });
    });
  }

  // ─── Duplicate/Copy ───

  function initCopy() {
    document.addEventListener('click', function (e) {
      var btn = e.target.closest('.btn-copy-item');
      if (!btn) return;
      e.preventDefault();

      var id = btn.getAttribute('data-id');
      ajax(driveUrl('/' + id + '/copy'), { method: 'POST' })
        .then(function (data) {
          showToast(data.message);
          setTimeout(function () { window.location.reload(); }, 600);
        })
        .catch(function () { showToast('Gagal menduplikat.', 'error'); });
    });
  }

  // ─── Trash ───

  function initTrash() {
    document.addEventListener('click', function (e) {
      var btn = e.target.closest('.btn-trash');
      if (!btn) return;
      e.preventDefault();

      var id = btn.getAttribute('data-id');
      var name = btn.getAttribute('data-name');

      Swal.fire({
        title: 'Hapus "' + name + '"?',
        text: 'File akan dipindahkan ke sampah.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonText: 'Batal',
        confirmButtonText: 'Ya, hapus'
      }).then(function (result) {
        if (result.isConfirmed) {
          ajax(driveUrl('/' + id + '/trash'), { method: 'POST' })
            .then(function (data) {
              showToast(data.message);
              setTimeout(function () { window.location.reload(); }, 600);
            })
            .catch(function () { showToast('Gagal menghapus.', 'error'); });
        }
      });
    });
  }

  // ─── Share ───

  function showShareLinkBox(url) {
    var input = document.getElementById('shareLinkUrl');
    var result = document.getElementById('shareLinkResult');
    var openBtn = document.getElementById('btnOpenShareLink');
    if (input) input.value = url;
    if (openBtn) openBtn.href = url;
    if (result) result.classList.remove('d-none');
  }

  function initShare() {
    document.addEventListener('click', function (e) {
      var btn = e.target.closest('.btn-share-item');
      if (!btn) return;
      e.preventDefault();

      currentShareId = btn.getAttribute('data-id');
      document.getElementById('shareFileName').textContent = btn.getAttribute('data-name');
      document.getElementById('shareLinkResult').classList.add('d-none');
      loadShareUsers();

      // Load existing active public share link if one already exists
      ajax(driveUrl('/' + currentShareId + '/share-link'))
        .then(function (data) {
          if (data && data.exists && data.url) {
            showShareLinkBox(data.url);
            var permSel = document.getElementById('shareLinkPermission');
            if (permSel && data.permission) permSel.value = data.permission;
          }
        })
        .catch(function () {});

      new bootstrap.Modal(document.getElementById('shareModal')).show();
    });

    var btnCreateLink = document.getElementById('btnCreateLink');
    if (btnCreateLink) {
      btnCreateLink.addEventListener('click', function () {
        if (!currentShareId) return;
        var permission = document.getElementById('shareLinkPermission').value;
        btnCreateLink.disabled = true;

        ajax(driveUrl('/' + currentShareId + '/share'), {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ type: 'link', permission: permission })
        }).then(function (data) {
          showShareLinkBox(data.url);
          copyToClipboard(data.url)
            .then(function () { showToast('Link dibuat & otomatis disalin ke clipboard!'); })
            .catch(function () { showToast(data.message || 'Link berbagi berhasil dibuat.'); });
        }).catch(function () {
          showToast('Gagal membuat link.', 'error');
        }).finally(function () {
          btnCreateLink.disabled = false;
        });
      });
    }

    var btnCopyLink = document.getElementById('btnCopyLink');
    if (btnCopyLink) {
      btnCopyLink.addEventListener('click', function () {
        var input = document.getElementById('shareLinkUrl');
        var url = input ? input.value : '';
        if (!url) return;

        copyToClipboard(url).then(function () {
          var originalHtml = btnCopyLink.innerHTML;
          btnCopyLink.innerHTML = '<i class="fa fa-check me-1"></i>Tersalin';
          setTimeout(function () { btnCopyLink.innerHTML = originalHtml; }, 1600);
          showToast('Link disalin ke clipboard.');
        }).catch(function () {
          if (input) { input.focus(); input.select(); }
          showToast('Gagal menyalin otomatis. Tekan Ctrl+C untuk menyalin.', 'warning');
        });
      });
    }

    var btnShareUser = document.getElementById('btnShareUser');
    if (btnShareUser) {
      btnShareUser.addEventListener('click', function () {
        if (!currentShareId) return;
        var userId = document.getElementById('shareUserSelect').value;
        var permission = document.getElementById('shareUserPermission').value;

        if (!userId) { showToast('Pilih user terlebih dahulu.', 'warning'); return; }

        ajax(driveUrl('/' + currentShareId + '/share'), {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ type: 'user', shared_with: userId, permission: permission })
        }).then(function (data) { showToast(data.message); })
          .catch(function () { showToast('Gagal membagikan.', 'error'); });
      });
    }

    // Unshare buttons (shared page)
    document.querySelectorAll('.btn-unshare').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var id = this.getAttribute('data-id');
        Swal.fire({
          title: 'Hapus berbagi?',
          icon: 'warning',
          showCancelButton: true,
          confirmButtonColor: '#d33',
          cancelButtonText: 'Batal',
          confirmButtonText: 'Ya, hapus'
        }).then(function (result) {
          if (result.isConfirmed) {
            ajax(driveUrl('/share/' + id), { method: 'DELETE' })
              .then(function (data) {
                showToast(data.message);
                setTimeout(function () { window.location.reload(); }, 600);
              }).catch(function () { showToast('Gagal.', 'error'); });
          }
        });
      });
    });

    // Copy share link (shared page)
    document.querySelectorAll('.btn-copy-share').forEach(function (btn) {
      btn.addEventListener('click', function () {
        copyToClipboard(this.getAttribute('data-url')).then(function () {
          showToast('Link disalin.');
        }).catch(function () {
          showToast('Gagal menyalin link.', 'error');
        });
      });
    });
  }

  function loadShareUsers() {
    var select = document.getElementById('shareUserSelect');
    if (!select) return;

    ajax(driveUrl('/users/list')).then(function (users) {
      var html = '<option value="">-- Pilih user --</option>';
      users.forEach(function (u) {
        html += '<option value="' + u.id + '">' + u.name + ' (' + (u.email || u.username) + ')</option>';
      });
      select.innerHTML = html;
    });
  }

  // ─── File Preview ───

  function initPreview() {
    document.addEventListener('click', function (e) {
      // Don't trigger preview if clicking on dropdown, actions, or other interactive elements
      if (e.target.closest('.dropdown') || e.target.closest('.btn-star') || e.target.closest('.drive-item__actions')) return;

      var btn = e.target.closest('.btn-preview');
      if (!btn) return;
      e.preventDefault();

      var name = btn.getAttribute('data-name');
      var ext = btn.getAttribute('data-ext');
      var mime = btn.getAttribute('data-mime') || '';
      var size = btn.getAttribute('data-size');
      var date = btn.getAttribute('data-date');
      var url = btn.getAttribute('data-url');
      var downloadUrl = btn.getAttribute('data-download');

      document.getElementById('previewFileName').textContent = name;
      document.getElementById('previewFileSize').textContent = size;
      document.getElementById('previewFileDate').textContent = date;
      document.getElementById('previewDownloadBtn').href = downloadUrl;

      var content = document.getElementById('previewContent');

      if (['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg'].includes(ext)) {
        content.innerHTML = '<img src="' + url + '" alt="' + name + '" style="max-width:100%;max-height:80vh;">';
      } else if (['mp4', 'webm', 'ogg', 'm4v', 'mov'].includes(ext)) {
        content.innerHTML = '<video controls autoplay preload="metadata" style="max-width:100%;max-height:80vh;"><source src="' + url + '" type="' + mime + '"></video>';
      } else if (['mp3', 'wav', 'ogg', 'flac'].includes(ext)) {
        content.innerHTML = '<div style="padding:3rem;width:100%;text-align:center;"><i class="fa fa-music fa-3x text-white mb-3" style="display:block;"></i><audio controls autoplay style="width:100%;max-width:400px;"><source src="' + url + '" type="' + mime + '"></audio></div>';
      } else if (ext === 'pdf') {
        content.innerHTML = '<iframe src="' + url + '" style="width:100%;height:80vh;border:0;"></iframe>';
      } else if (['txt', 'md', 'log', 'json', 'csv', 'xml', 'html', 'css', 'js', 'php', 'py'].includes(ext)) {
        content.innerHTML = '<div style="padding:2rem;width:100%;"><pre style="color:#e2e8f0;white-space:pre-wrap;word-break:break-word;max-height:70vh;overflow:auto;margin:0;">Memuat...</pre></div>';
        fetch(url).then(function (r) { return r.text(); }).then(function (text) {
          content.querySelector('pre').textContent = text.substring(0, 50000);
        });
      } else {
        content.innerHTML = '<div style="padding:3rem;text-align:center;"><i class="fa fa-file fa-4x text-white mb-3" style="display:block;opacity:0.5;"></i><p style="color:#94a3b8;">Preview tidak tersedia untuk file ini.</p><a href="' + downloadUrl + '" class="btn btn-sm btn-primary"><i class="fa fa-download me-1"></i>Download</a></div>';
      }

      new bootstrap.Modal(document.getElementById('previewModal')).show();
    });
  }

  // ─── Versions ───

  var currentVersionFileId = null;

  function initVersions() {
    document.addEventListener('click', function (e) {
      var btn = e.target.closest('.btn-versions');
      if (!btn) return;
      e.preventDefault();

      currentVersionFileId = btn.getAttribute('data-id');
      document.getElementById('versionsFileName').textContent = btn.getAttribute('data-name');
      loadVersions(currentVersionFileId);
      new bootstrap.Modal(document.getElementById('versionsModal')).show();
    });

    var btnUploadVersion = document.getElementById('btnUploadVersion');
    if (btnUploadVersion) {
      btnUploadVersion.addEventListener('click', function () {
        var fileInput = document.getElementById('versionFileInput');
        if (!fileInput.files.length || !currentVersionFileId) return;

        var file = fileInput.files[0];
        var vProgress = document.getElementById('versionUploadProgress');
        var vBar = document.getElementById('versionUploadBar');
        var vText = document.getElementById('versionUploadText');
        var vController = { aborted: false, activeXhrs: [], activeUploadId: null, cancelEndpoint: null };

        btnUploadVersion.disabled = true;
        if (vProgress) vProgress.classList.remove('d-none');
        if (vBar) vBar.style.width = '0%';
        if (vText) vText.textContent = 'Mengupload... 0%';

        uploadFileInChunks(
          file,
          driveUrl('/' + currentVersionFileId + '/versions/upload-chunk'),
          driveUrl('/' + currentVersionFileId + '/versions/upload-chunk/complete'),
          driveUrl('/upload-chunk/cancel'),
          null,
          vController,
          function (loaded, total) {
            var pct = total > 0 ? Math.min(100, Math.round((loaded / total) * 100)) : 100;
            if (vBar) vBar.style.width = pct + '%';
            if (vText) vText.textContent = 'Mengupload... ' + pct + '% (' + formatFileSize(loaded) + ' / ' + formatFileSize(total) + ')';
          },
          function () {
            if (vText) vText.textContent = 'Menyimpan versi di server...';
          }
        ).then(function (data) {
          showToast(data.message || 'Versi baru berhasil diupload.');
          fileInput.value = '';
          loadVersions(currentVersionFileId);
        }).catch(function (err) {
          showToast((err && err.message) ? err.message : 'Gagal upload versi.', 'error');
        }).finally(function () {
          btnUploadVersion.disabled = false;
          if (vProgress) vProgress.classList.add('d-none');
        });
      });
    }
  }

  function loadVersions(fileId) {
    var container = document.getElementById('versionsListContainer');
    container.innerHTML = '<div class="text-center py-3"><div class="spinner-border spinner-border-sm"></div></div>';

    ajax(driveUrl('/' + fileId + '/versions')).then(function (data) {
      var html = '<div class="mb-2 p-2 rounded" style="background:#f0fdf4;"><div class="d-flex justify-content-between align-items-center"><div><strong class="text-sm">Versi Saat Ini</strong><br><small class="text-muted">' + data.current.size + ' • ' + data.current.updated_at + '</small></div><span class="badge bg-success">Aktif</span></div></div>';

      if (data.versions.length === 0) {
        html += '<p class="text-muted text-sm text-center mt-3">Belum ada riwayat versi.</p>';
      } else {
        data.versions.forEach(function (v) {
          html += '<div class="d-flex justify-content-between align-items-center py-2 border-bottom">';
          html += '<div><strong class="text-sm">Versi ' + v.version_number + '</strong><br><small class="text-muted">' + v.size + ' • ' + v.created_at + ' • ' + v.user + '</small>';
          if (v.note) html += '<br><small class="text-info">' + v.note + '</small>';
          html += '</div><div class="d-flex gap-1">';
          html += '<a href="' + driveUrl('/' + fileId + '/versions/' + v.id + '/download') + '" class="btn btn-sm btn-outline-primary" title="Download"><i class="fa fa-download"></i></a>';
          html += '<button class="btn btn-sm btn-outline-success btn-restore-version" data-version-id="' + v.id + '" title="Restore"><i class="fa fa-rotate-left"></i></button>';
          html += '</div></div>';
        });
      }

      container.innerHTML = html;

      // Bind restore buttons
      container.querySelectorAll('.btn-restore-version').forEach(function (btn) {
        btn.addEventListener('click', function () {
          var versionId = this.getAttribute('data-version-id');
          Swal.fire({
            title: 'Restore versi ini?',
            text: 'File saat ini akan disimpan sebagai versi baru.',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Ya, restore',
            cancelButtonText: 'Batal'
          }).then(function (result) {
            if (result.isConfirmed) {
              ajax(driveUrl('/' + fileId + '/versions/' + versionId + '/restore'), { method: 'POST' })
                .then(function (data) {
                  showToast(data.message);
                  loadVersions(fileId);
                }).catch(function () { showToast('Gagal restore.', 'error'); });
            }
          });
        });
      });
    });
  }

  // ─── Activity Timeline ───

  function initActivity() {
    document.addEventListener('click', function (e) {
      var btn = e.target.closest('.btn-activity');
      if (!btn) return;
      e.preventDefault();

      var fileId = btn.getAttribute('data-id');
      document.getElementById('activityFileName').textContent = btn.getAttribute('data-name');
      loadActivity(fileId);
      new bootstrap.Modal(document.getElementById('activityModal')).show();
    });
  }

  function loadActivity(fileId) {
    var container = document.getElementById('activityListContainer');
    container.innerHTML = '<div class="text-center py-3"><div class="spinner-border spinner-border-sm"></div></div>';

    ajax(driveUrl('/' + fileId + '/activity')).then(function (activities) {
      if (activities.length === 0) {
        container.innerHTML = '<p class="text-muted text-sm text-center py-3">Belum ada aktivitas.</p>';
        return;
      }

      var html = '<div class="timeline">';
      activities.forEach(function (a) {
        html += '<div class="d-flex gap-2 py-2 border-bottom align-items-start">';
        html += '<div style="width:28px;height:28px;border-radius:50%;background:#f8fafc;display:flex;align-items:center;justify-content:center;flex-shrink:0;"><i class="fa ' + a.action_icon + '" style="font-size:0.7rem;"></i></div>';
        html += '<div><div class="text-sm"><strong>' + a.user + '</strong> ' + a.action_label.toLowerCase() + '</div>';
        if (a.description) html += '<div class="text-xs text-muted">' + a.description + '</div>';
        html += '<div class="text-xs text-muted">' + a.time_ago + '</div>';
        html += '</div></div>';
      });
      html += '</div>';

      container.innerHTML = html;
    });
  }

  // ─── Bulk Operations ───

  function initBulk() {
    // Bulk operations are triggered via keyboard shortcuts or future UI
    // Ctrl+A to select all, then bulk toolbar appears
    // For now, bulk download is available via the toolbar
  }

  // ─── Empty Trash (trash page) ───

  function initEmptyTrash() {
    var btn = document.getElementById('btnEmptyTrash');
    if (btn) {
      btn.addEventListener('click', function () {
        Swal.fire({
          title: 'Kosongkan sampah?',
          text: 'Semua file di sampah akan dihapus permanen.',
          icon: 'warning',
          showCancelButton: true,
          confirmButtonColor: '#d33',
          cancelButtonText: 'Batal',
          confirmButtonText: 'Ya, kosongkan'
        }).then(function (result) {
          if (result.isConfirmed) document.getElementById('emptyTrashForm').submit();
        });
      });
    }
  }

  // ─── Comments ───

  var currentCommentsFileId = null;

  function initComments() {
    document.addEventListener('click', function (e) {
      var btn = e.target.closest('.btn-comments');
      if (!btn) return;
      e.preventDefault();

      currentCommentsFileId = btn.getAttribute('data-id');
      document.getElementById('commentsFileName').textContent = btn.getAttribute('data-name');
      loadComments(currentCommentsFileId);
      new bootstrap.Modal(document.getElementById('commentsModal')).show();
    });

    var btnAdd = document.getElementById('btnAddComment');
    if (btnAdd) {
      btnAdd.addEventListener('click', submitComment);
    }

    var input = document.getElementById('commentInput');
    if (input) {
      input.addEventListener('keydown', function (e) {
        if (e.key === 'Enter') submitComment();
      });
    }
  }

  function submitComment() {
    var input = document.getElementById('commentInput');
    var body = input.value.trim();
    if (!body || !currentCommentsFileId) return;

    ajax(driveUrl('/' + currentCommentsFileId + '/comments'), {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ body: body })
    }).then(function (data) {
      input.value = '';
      loadComments(currentCommentsFileId);
      showToast(data.message);
    }).catch(function () { showToast('Gagal menambah komentar.', 'error'); });
  }

  function loadComments(fileId) {
    var container = document.getElementById('commentsListContainer');
    container.innerHTML = '<div class="text-center py-2"><div class="spinner-border spinner-border-sm"></div></div>';

    ajax(driveUrl('/' + fileId + '/comments')).then(function (comments) {
      if (comments.length === 0) {
        container.innerHTML = '<p class="text-muted text-sm text-center py-2">Belum ada komentar.</p>';
        return;
      }

      var html = '';
      comments.forEach(function (c) {
        html += '<div class="d-flex gap-2 py-2 border-bottom">';
        html += '<div style="width:28px;height:28px;border-radius:50%;background:#5e72e4;color:#fff;display:flex;align-items:center;justify-content:center;font-size:0.65rem;font-weight:700;flex-shrink:0;">' + c.user.charAt(0).toUpperCase() + '</div>';
        html += '<div class="flex-1"><div class="d-flex justify-content-between"><strong class="text-sm">' + c.user + '</strong><small class="text-muted">' + c.time_ago + '</small></div>';
        html += '<p class="text-sm mb-0 mt-1">' + c.body + '</p>';
        if (c.is_mine) {
          html += '<button class="btn btn-link btn-sm text-danger p-0 mt-1 btn-delete-comment" data-comment-id="' + c.id + '" style="font-size:0.7rem;">Hapus</button>';
        }
        html += '</div></div>';
      });

      container.innerHTML = html;

      container.querySelectorAll('.btn-delete-comment').forEach(function (btn) {
        btn.addEventListener('click', function () {
          var commentId = this.getAttribute('data-comment-id');
          ajax(driveUrl('/' + currentCommentsFileId + '/comments/' + commentId), { method: 'DELETE' })
            .then(function () { loadComments(currentCommentsFileId); });
        });
      });
    });
  }

  // ─── Tags ───

  var currentTagsFileId = null;

  function initTags() {
    document.addEventListener('click', function (e) {
      var btn = e.target.closest('.btn-file-tags');
      if (!btn) return;
      e.preventDefault();

      currentTagsFileId = btn.getAttribute('data-id');
      document.getElementById('tagsFileName').textContent = btn.getAttribute('data-name');
      loadTagsForFile(currentTagsFileId);
      new bootstrap.Modal(document.getElementById('tagsModal')).show();
    });

    var btnCreate = document.getElementById('btnCreateTag');
    if (btnCreate) {
      btnCreate.addEventListener('click', function () {
        var name = document.getElementById('newTagName').value.trim();
        var color = document.getElementById('newTagColor').value;
        if (!name) return;

        ajax(driveUrl('/tags'), {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ name: name, color: color })
        }).then(function (data) {
          document.getElementById('newTagName').value = '';
          showToast('Tag "' + name + '" dibuat.');
          if (currentTagsFileId) loadTagsForFile(currentTagsFileId);
        }).catch(function () { showToast('Gagal membuat tag.', 'error'); });
      });
    }
  }

  function loadTagsForFile(fileId) {
    var container = document.getElementById('tagsListContainer');
    container.innerHTML = '<div class="text-center py-2"><div class="spinner-border spinner-border-sm"></div></div>';

    // Load all user tags and file's current tags
    Promise.all([
      ajax(driveUrl('/tags')),
      ajax(driveUrl('/' + fileId + '/tags'))
    ]).then(function (results) {
      var allTags = results[0];
      var fileTags = results[1];
      var fileTagIds = fileTags.map(function (t) { return t.id; });

      if (allTags.length === 0) {
        container.innerHTML = '<p class="text-muted text-sm text-center">Belum ada tag. Buat tag baru di bawah.</p>';
        return;
      }

      var html = '<div class="d-flex flex-wrap gap-2">';
      allTags.forEach(function (tag) {
        var isActive = fileTagIds.includes(tag.id);
        html += '<button class="btn btn-sm tag-toggle-btn' + (isActive ? ' active' : '') + '" data-tag-id="' + tag.id + '" style="border:2px solid ' + tag.color + ';color:' + (isActive ? '#fff' : tag.color) + ';background:' + (isActive ? tag.color : 'transparent') + ';border-radius:1rem;font-size:0.75rem;font-weight:600;">' + tag.name + '</button>';
      });
      html += '</div>';

      container.innerHTML = html;

      container.querySelectorAll('.tag-toggle-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
          var tagId = this.getAttribute('data-tag-id');
          ajax(driveUrl('/' + fileId + '/tags'), {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ tag_id: tagId })
          }).then(function (data) {
            showToast(data.message);
            loadTagsForFile(fileId);
          });
        });
      });
    });
  }

  // ─── Folder Password ───

  var currentFolderPasswordId = null;

  function initFolderPassword() {
    document.addEventListener('click', function (e) {
      var btn = e.target.closest('.btn-folder-password');
      if (!btn) return;
      e.preventDefault();

      currentFolderPasswordId = btn.getAttribute('data-id');
      var isProtected = btn.getAttribute('data-protected') === '1';
      var info = document.getElementById('folderPasswordInfo');
      info.textContent = isProtected ? 'Folder ini sudah dilindungi. Masukkan password baru atau kosongkan untuk menghapus.' : 'Set password untuk melindungi folder ini.';
      document.getElementById('folderPasswordInput').value = '';
      new bootstrap.Modal(document.getElementById('folderPasswordModal')).show();
    });

    var btnSet = document.getElementById('btnSetFolderPassword');
    if (btnSet) {
      btnSet.addEventListener('click', function () {
        if (!currentFolderPasswordId) return;
        var password = document.getElementById('folderPasswordInput').value;

        ajax(driveUrl('/' + currentFolderPasswordId + '/folder-password'), {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ password: password || null })
        }).then(function (data) {
          showToast(data.message);
          bootstrap.Modal.getInstance(document.getElementById('folderPasswordModal')).hide();
          setTimeout(function () { window.location.reload(); }, 800);
        }).catch(function () { showToast('Gagal. Password minimal 4 karakter.', 'error'); });
      });
    }
  }

  // ─── Folder Size ───

  function initFolderSize() {
    document.addEventListener('click', function (e) {
      var btn = e.target.closest('.btn-folder-size');
      if (!btn) return;
      e.preventDefault();

      var id = btn.getAttribute('data-id');
      var name = btn.getAttribute('data-name');

      Swal.fire({ title: 'Menghitung...', text: 'Menghitung ukuran folder "' + name + '"', allowOutsideClick: false, didOpen: function () { Swal.showLoading(); } });

      ajax(driveUrl('/' + id + '/folder-size')).then(function (data) {
        Swal.fire({
          icon: 'info',
          title: 'Ukuran Folder',
          html: '<strong>' + name + '</strong><br><br>Ukuran: <strong>' + data.human_size + '</strong><br>Total item: <strong>' + data.file_count + '</strong>',
          confirmButtonText: 'OK'
        });
      }).catch(function () { Swal.fire({ icon: 'error', title: 'Gagal', text: 'Tidak bisa menghitung ukuran.' }); });
    });
  }

  // ─── Upload from URL ───

  function initUploadUrl() {
    var btn = document.getElementById('btnUploadUrl');
    if (!btn) return;

    btn.addEventListener('click', function () {
      var url = document.getElementById('uploadUrlInput').value.trim();
      if (!url) { showToast('Masukkan URL terlebih dahulu.', 'warning'); return; }

      btn.disabled = true;
      btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Downloading...';

      var urlParams = new URLSearchParams(window.location.search);
      var folderId = urlParams.get('folder');

      ajax(driveUrl('/upload-url'), {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ url: url, parent_id: folderId })
      }).then(function (data) {
        showToast(data.message);
        bootstrap.Modal.getInstance(document.getElementById('uploadUrlModal')).hide();
        document.getElementById('uploadUrlInput').value = '';
        setTimeout(function () { window.location.reload(); }, 1000);
      }).catch(function () {
        showToast('Gagal mendownload dari URL.', 'error');
      }).finally(function () {
        btn.disabled = false;
        btn.innerHTML = '<i class="fa fa-download me-1"></i>Download & Simpan';
      });
    });
  }

  // ─── QR Code ───

  function initQrCode() {
    document.addEventListener('click', function (e) {
      var btn = e.target.closest('.btn-qr-code');
      if (!btn) return;
      e.preventDefault();

      var id = btn.getAttribute('data-id');
      document.getElementById('qrCodeContainer').innerHTML = '<div class="spinner-border spinner-border-sm"></div>';

      ajax(driveUrl('/' + id + '/qr-code')).then(function (data) {
        document.getElementById('qrCodeContainer').innerHTML = data.qr_svg;
        document.getElementById('qrCodeUrl').value = data.url;
        new bootstrap.Modal(document.getElementById('qrCodeModal')).show();
      }).catch(function () { showToast('Gagal generate QR.', 'error'); });
    });

    var btnCopy = document.getElementById('btnCopyQrUrl');
    if (btnCopy) {
      btnCopy.addEventListener('click', function () {
        copyToClipboard(document.getElementById('qrCodeUrl').value).then(function () { showToast('Link disalin.'); });
      });
    }
  }

  // ─── Text Editor ───

  var currentEditorFileId = null;

  function initEditor() {
    document.addEventListener('click', function (e) {
      var btn = e.target.closest('.btn-edit-file');
      if (!btn) return;
      e.preventDefault();

      currentEditorFileId = btn.getAttribute('data-id');
      document.getElementById('editorFileName').textContent = btn.getAttribute('data-name');
      document.getElementById('editorContent').value = 'Memuat...';

      ajax(driveUrl('/' + currentEditorFileId + '/content')).then(function (data) {
        document.getElementById('editorContent').value = data.content;
        new bootstrap.Modal(document.getElementById('editorModal')).show();
      }).catch(function () { showToast('Gagal memuat file.', 'error'); });
    });

    var btnSave = document.getElementById('btnSaveEditor');
    if (btnSave) {
      btnSave.addEventListener('click', function () {
        if (!currentEditorFileId) return;
        var content = document.getElementById('editorContent').value;

        ajax(driveUrl('/' + currentEditorFileId + '/content'), {
          method: 'PUT',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ content: content })
        }).then(function (data) {
          showToast(data.message);
          bootstrap.Modal.getInstance(document.getElementById('editorModal')).hide();
        }).catch(function () { showToast('Gagal menyimpan.', 'error'); });
      });
    }
  }

  // ─── Folder Appearance ───

  var currentFolderAppearanceId = null;
  var selectedFolderColor = null;
  var selectedFolderEmoji = null;

  function initFolderAppearance() {
    document.addEventListener('click', function (e) {
      var btn = e.target.closest('.btn-folder-appearance');
      if (!btn) return;
      e.preventDefault();

      currentFolderAppearanceId = btn.getAttribute('data-id');
      selectedFolderColor = btn.getAttribute('data-color') || null;
      selectedFolderEmoji = btn.getAttribute('data-emoji') || null;
      new bootstrap.Modal(document.getElementById('folderAppearanceModal')).show();
    });

    document.querySelectorAll('.folder-color-opt').forEach(function (btn) {
      btn.addEventListener('click', function () {
        selectedFolderColor = this.getAttribute('data-color') || null;
        document.querySelectorAll('.folder-color-opt').forEach(function (b) { b.style.borderColor = 'transparent'; });
        this.style.borderColor = '#1f2937';
      });
    });

    document.querySelectorAll('.folder-emoji-opt').forEach(function (btn) {
      btn.addEventListener('click', function () {
        selectedFolderEmoji = this.getAttribute('data-emoji') || null;
        document.querySelectorAll('.folder-emoji-opt').forEach(function (b) { b.classList.remove('btn-primary'); b.classList.add('btn-outline-secondary'); });
        this.classList.remove('btn-outline-secondary');
        this.classList.add('btn-primary');
      });
    });

    var btnSave = document.getElementById('btnSaveFolderAppearance');
    if (btnSave) {
      btnSave.addEventListener('click', function () {
        if (!currentFolderAppearanceId) return;
        ajax(driveUrl('/' + currentFolderAppearanceId + '/folder-appearance'), {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ color: selectedFolderColor, emoji: selectedFolderEmoji })
        }).then(function (data) {
          showToast(data.message);
          bootstrap.Modal.getInstance(document.getElementById('folderAppearanceModal')).hide();
          setTimeout(function () { window.location.reload(); }, 600);
        }).catch(function () { showToast('Gagal.', 'error'); });
      });
    }
  }

  // ─── File Expiry ───

  var currentExpiryFileId = null;

  function initExpiry() {
    document.addEventListener('click', function (e) {
      var btn = e.target.closest('.btn-set-expiry');
      if (!btn) return;
      e.preventDefault();

      currentExpiryFileId = btn.getAttribute('data-id');
      var expires = btn.getAttribute('data-expires');
      document.getElementById('expiryInput').value = expires || '';
      new bootstrap.Modal(document.getElementById('expiryModal')).show();
    });

    var btnSet = document.getElementById('btnSetExpiry');
    if (btnSet) {
      btnSet.addEventListener('click', function () {
        if (!currentExpiryFileId) return;
        var val = document.getElementById('expiryInput').value;
        if (!val) { showToast('Pilih tanggal.', 'warning'); return; }

        ajax(driveUrl('/' + currentExpiryFileId + '/expiry'), {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ expires_at: val })
        }).then(function (data) {
          showToast(data.message);
          bootstrap.Modal.getInstance(document.getElementById('expiryModal')).hide();
        }).catch(function () { showToast('Gagal.', 'error'); });
      });
    }

    var btnRemove = document.getElementById('btnRemoveExpiry');
    if (btnRemove) {
      btnRemove.addEventListener('click', function () {
        if (!currentExpiryFileId) return;
        ajax(driveUrl('/' + currentExpiryFileId + '/expiry'), {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ expires_at: null })
        }).then(function (data) {
          showToast(data.message);
          bootstrap.Modal.getInstance(document.getElementById('expiryModal')).hide();
        }).catch(function () { showToast('Gagal.', 'error'); });
      });
    }
  }

  // ─── New Text File ───

  function initNewTextFile() {
    var btn = document.getElementById('btnCreateTextFile');
    if (!btn) return;

    btn.addEventListener('click', function () {
      var name = document.getElementById('newTextFileName').value.trim();
      if (!name) { showToast('Masukkan nama file.', 'warning'); return; }

      var urlParams = new URLSearchParams(window.location.search);
      var folderId = urlParams.get('folder');

      ajax(driveUrl('/create-text-file'), {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ name: name, content: '', parent_id: folderId })
      }).then(function (data) {
        showToast(data.message);
        bootstrap.Modal.getInstance(document.getElementById('newTextFileModal')).hide();
        setTimeout(function () { window.location.reload(); }, 600);
      }).catch(function () { showToast('Gagal membuat file.', 'error'); });
    });
  }

  // ─── File Request ───

  function initFileRequest() {
    var btnCreate = document.getElementById('btnCreateFileRequest');
    if (!btnCreate) return;

    btnCreate.addEventListener('click', function () {
      var title = document.getElementById('fileRequestTitle').value.trim();
      if (!title) { showToast('Masukkan judul.', 'warning'); return; }

      var urlParams = new URLSearchParams(window.location.search);
      var folderId = urlParams.get('folder');

      var maxSizeInput = parseInt(document.getElementById('fileRequestMaxSize').value, 10);
      var maxFileSizeKb = isNaN(maxSizeInput) || maxSizeInput <= 0 ? 0 : maxSizeInput * 1024;

      ajax(driveUrl('/file-requests'), {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          title: title,
          description: document.getElementById('fileRequestDesc').value,
          folder_id: folderId,
          max_files: parseInt(document.getElementById('fileRequestMaxFiles').value, 10) || 10,
          max_file_size: maxFileSizeKb,
        })
      }).then(function (data) {
        showToast(data.message);
        document.getElementById('fileRequestTitle').value = '';
        document.getElementById('fileRequestDesc').value = '';
        loadFileRequests();
        // Copy URL
        copyToClipboard(data.url).then(function () {
          showToast('Link disalin ke clipboard.');
        }).catch(function () {});
      }).catch(function () { showToast('Gagal.', 'error'); });
    });

    // Load on modal open
    var modal = document.getElementById('fileRequestModal');
    if (modal) {
      modal.addEventListener('shown.bs.modal', loadFileRequests);
    }
  }

  function loadFileRequests() {
    var container = document.getElementById('fileRequestsList');
    if (!container) return;

    ajax(driveUrl('/file-requests')).then(function (requests) {
      if (requests.length === 0) {
        container.innerHTML = '<p class="text-muted text-sm text-center">Belum ada file request.</p>';
        return;
      }
      var html = '';
      requests.forEach(function (r) {
        html += '<div class="d-flex justify-content-between align-items-center py-2 border-bottom">';
        html += '<div><strong class="text-sm">' + r.title + '</strong><br><small class="text-muted">→ ' + r.folder_name + '</small></div>';
        html += '<div class="d-flex gap-1">';
        html += '<button class="btn btn-sm btn-outline-primary btn-copy-fr-url" data-url="' + r.url + '" title="Copy link"><i class="fa fa-copy"></i></button>';
        html += '<button class="btn btn-sm btn-outline-danger btn-delete-fr" data-id="' + r.id + '" title="Hapus"><i class="fa fa-trash"></i></button>';
        html += '</div></div>';
      });
      container.innerHTML = html;

      container.querySelectorAll('.btn-copy-fr-url').forEach(function (btn) {
        btn.addEventListener('click', function () {
          copyToClipboard(this.getAttribute('data-url')).then(function () { showToast('Link disalin.'); });
        });
      });

      container.querySelectorAll('.btn-delete-fr').forEach(function (btn) {
        btn.addEventListener('click', function () {
          var id = this.getAttribute('data-id');
          ajax(driveUrl('/file-requests/' + id), { method: 'DELETE' }).then(function () {
            showToast('Dihapus.');
            loadFileRequests();
          });
        });
      });
    });
  }

  // ─── Batch Rename ───

  function initBatchRename() {
    var btn = document.getElementById('btnBatchRename');
    if (!btn) return;

    btn.addEventListener('click', function () {
      var pattern = document.getElementById('batchRenamePattern').value.trim();
      var startNum = parseInt(document.getElementById('batchRenameStart').value) || 1;
      if (!pattern) { showToast('Masukkan pattern.', 'warning'); return; }

      // Get all visible file IDs
      var ids = [];
      document.querySelectorAll('.drive-item--file.drive-searchable').forEach(function (el) {
        if (el.style.display !== 'none') ids.push(parseInt(el.getAttribute('data-id')));
      });

      if (ids.length === 0) { showToast('Tidak ada file.', 'warning'); return; }

      ajax(driveUrl('/batch-rename'), {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ ids: ids, pattern: pattern, start_number: startNum })
      }).then(function (data) {
        showToast(data.message);
        bootstrap.Modal.getInstance(document.getElementById('batchRenameModal')).hide();
        setTimeout(function () { window.location.reload(); }, 600);
      }).catch(function () { showToast('Gagal.', 'error'); });
    });
  }

  // ─── Init ───

  document.addEventListener('DOMContentLoaded', function () {
    initViewToggle();
    initSearch();
    initUpload();
    initStar();
    initRename();
    initMove();
    initCopy();
    initTrash();
    initShare();
    initPreview();
    initVersions();
    initActivity();
    initBulk();
    initEmptyTrash();
    initComments();
    initTags();
    initFolderPassword();
    initFolderSize();
    initUploadUrl();
    initQrCode();
    initEditor();
    initFolderAppearance();
    initExpiry();
    initNewTextFile();
    initFileRequest();
    initBatchRename();
  });
})();
