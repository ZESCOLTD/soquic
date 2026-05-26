@props(['page'])

@php($tip = \App\Models\HelpTip::for($page))

@if ($tip)
    <div class="help-tip alert alert-{{ $tip->variant }} d-flex align-items-start gap-3 mb-4" role="alert">
        <i class="bi bi-info-circle-fill"></i>
        <div class="flex-grow-1">
            <strong class="d-block mb-1">{{ $tip->title }}</strong>
            <small>{!! nl2br(e($tip->body)) !!}</small>
        </div>
        <button type="button" class="btn-close btn-sm" data-bs-dismiss="alert"></button>
    </div>
@endif
