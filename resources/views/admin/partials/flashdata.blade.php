@php
    $__flash = [
        'success' => session()->pull('success'),
        'info'    => session()->pull('info'),
        'danger'  => session()->pull('danger'),
        'warning' => session()->pull('warning'),
    ];
@endphp
@if (!empty($__flash['success']))
<div class="alert alert-success">
  {{ $__flash['success'] }}
</div>
@endif
@if (!empty($__flash['info']))
<div class="alert alert-info">
  {{ $__flash['info'] }}
</div>
@endif
@if (!empty($__flash['danger']))
<div class="alert alert-danger">
  {{ $__flash['danger'] }}
</div>
@endif
@if (!empty($__flash['warning']))
<div class="alert alert-warning">
  {{ $__flash['warning'] }}
</div>
@endif
