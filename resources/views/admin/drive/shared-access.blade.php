<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>{{ $file->name }} - Shared File</title>
  <link href="https://fonts.googleapis.com/css?family=Open+Sans:300,400,600,700" rel="stylesheet" />
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" />
  <style>
    * { margin: 0; padding: 0; box-sizing: border-box; }
    body { font-family: 'Open Sans', sans-serif; background: #f8f9fa; min-height: 100vh; display: flex; flex-direction: column; align-items: center; padding: 2rem 1rem; }
    .shared-container { max-width: 800px; width: 100%; }
    .shared-header { background: #fff; border-radius: 1rem; padding: 2rem; box-shadow: 0 2px 12px rgba(0,0,0,0.08); margin-bottom: 1.5rem; text-align: center; }
    .shared-header__icon { font-size: 3rem; margin-bottom: 1rem; }
    .shared-header__name { font-size: 1.25rem; font-weight: 600; color: #344767; margin-bottom: 0.5rem; }
    .shared-header__meta { color: #6c757d; font-size: 0.85rem; }
    .shared-files { background: #fff; border-radius: 1rem; padding: 1.5rem; box-shadow: 0 2px 12px rgba(0,0,0,0.08); }
    .shared-files__item { display: flex; align-items: center; padding: 0.75rem; border-radius: 0.5rem; transition: background 0.15s; }
    .shared-files__item:hover { background: #f0f4ff; }
    .shared-files__item + .shared-files__item { border-top: 1px solid #f0f2f5; }
    .shared-files__icon { width: 40px; text-align: center; margin-right: 1rem; font-size: 1.25rem; }
    .shared-files__name { flex: 1; font-weight: 500; color: #344767; }
    .shared-files__size { color: #6c757d; font-size: 0.8rem; margin-right: 1rem; }
    .text-warning { color: #fb6340; }
    .text-danger { color: #f5365c; }
    .text-primary { color: #5e72e4; }
    .text-success { color: #2dce89; }
    .text-info { color: #11cdef; }
    .text-muted { color: #6c757d; }
  </style>
</head>
<body>
  <div class="shared-container">
    <div class="shared-header">
      <div class="shared-header__icon {{ $file->icon_color }}">
        <i class="fa {{ $file->icon }}"></i>
      </div>
      <div class="shared-header__name">{{ $file->name }}</div>
      <div class="shared-header__meta">
        Dibagikan oleh {{ $share->sharedBy->name ?? 'Unknown' }}
        &middot; {{ $share->created_at->diffForHumans() }}
      </div>
    </div>

    @if ($file->isFolder() && $items->isNotEmpty())
      <div class="shared-files">
        @foreach ($items as $item)
          <div class="shared-files__item">
            <div class="shared-files__icon {{ $item->icon_color }}">
              <i class="fa {{ $item->icon }}"></i>
            </div>
            <div class="shared-files__name">{{ $item->name }}</div>
            <div class="shared-files__size">{{ $item->human_size }}</div>
          </div>
        @endforeach
      </div>
    @endif
  </div>
</body>
</html>
