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
        <span><i class="fa fa-weight-hanging me-1"></i> Maks {{ round($fileRequest->max_file_size / 1024, 0) }} MB/file</span>
      </div>

      <div class="upload-zone" id="dropZone">
        <div class="upload-zone__icon"><i class="fa fa-cloud-arrow-up"></i></div>
        <div class="upload-zone__text">Drag & drop file di sini atau <strong>klik untuk pilih</strong></div>
        <input type="file" id="fileInput" multiple style="display:none">
      </div>

      <div class="file-list" id="fileList"></div>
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

  <script>
    var selectedFiles = [];
    var dropZone = document.getElementById('dropZone');
    var fileInput = document.getElementById('fileInput');
    var fileList = document.getElementById('fileList');
    var btnSubmit = document.getElementById('btnSubmit');
    var maxFiles = {{ $fileRequest->max_files }};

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
        selectedFiles.push(files[i]);
      }
      renderFileList();
    }

    function renderFileList() {
      var html = '';
      selectedFiles.forEach(function(f, idx) {
        var size = f.size < 1024*1024 ? (f.size/1024).toFixed(1) + ' KB' : (f.size/1024/1024).toFixed(1) + ' MB';
        html += '<div class="file-item"><span class="file-item__icon"><i class="fa fa-file"></i></span><span class="file-item__name">' + f.name + '</span><span class="file-item__size">' + size + '</span><button class="file-item__remove" onclick="removeFile(' + idx + ')"><i class="fa fa-times"></i></button></div>';
      });
      fileList.innerHTML = html;
      btnSubmit.disabled = selectedFiles.length === 0;
    }

    function removeFile(idx) { selectedFiles.splice(idx, 1); renderFileList(); }

    btnSubmit.addEventListener('click', function() {
      if (selectedFiles.length === 0) return;
      btnSubmit.disabled = true;
      btnSubmit.innerHTML = '<i class="fa fa-spinner fa-spin me-2"></i> Mengupload...';

      var formData = new FormData();
      selectedFiles.forEach(function(f) { formData.append('files[]', f); });

      fetch('{{ route("drive.file-request.upload", $fileRequest->token) }}', {
        method: 'POST',
        headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content, 'Accept': 'application/json' },
        body: formData
      }).then(function(r) { return r.json(); }).then(function(data) {
        if (data.success) {
          document.getElementById('uploadForm').style.display = 'none';
          document.getElementById('successMsg').style.display = 'block';
          document.getElementById('successText').textContent = data.message;
        } else {
          alert(data.message || 'Upload gagal.');
          btnSubmit.disabled = false;
          btnSubmit.innerHTML = '<i class="fa fa-paper-plane me-2"></i> Upload File';
        }
      }).catch(function() {
        alert('Terjadi kesalahan.');
        btnSubmit.disabled = false;
        btnSubmit.innerHTML = '<i class="fa fa-paper-plane me-2"></i> Upload File';
      });
    });
  </script>
</body>
</html>
