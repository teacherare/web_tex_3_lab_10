@extends('admin.layouts.app')
@section('title', __('Message details'))
@section('content')

<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h2 class="h3 mb-1">{{ __('Message details') }}</h2>
        <p class="text-body-secondary mb-0">{{ __('Submitted from the public Connection page.') }}</p>
    </div>
    <a href="{{ url('/admin/messages') }}" class="btn btn-outline-secondary">{{ __('Back') }}</a>
</div>

<div class="card shadow-sm mb-4">
    <div class="card-header"><strong>{{ __('Message status') }}</strong></div>
    <div class="card-body">
        <form action="{{ url('/admin/messages/'.($message->id ?? '')) }}" method="POST" class="row g-2 align-items-end">
            @csrf
            @method('PATCH')
            <div class="col-md-6">
                <label class="form-label">{{ __('Status') }}</label>
                @php $messageStatus = $message->status ?? 'new'; @endphp
                <select name="status" class="form-select">
                    <option value="new" @selected($messageStatus === 'new')>{{ __('New') }}</option>
                    <option value="read" @selected($messageStatus === 'read')>{{ __('Read') }}</option>
                    <option value="needs_reply" @selected($messageStatus === 'needs_reply')>{{ __('Needs reply') }}</option>
                </select>
            </div>
            <div class="col-md-3">
                <input type="hidden" name="show_author" value="0">
                <div class="form-check">
                    <input type="checkbox"
                        name="show_author"
                        id="show_author"
                        value="1"
                        class="form-check-input"
                        @checked((bool) ($message->show_author ?? false))
                        @disabled(! (bool) ($message->show_author ?? false))>
                    <label for="show_author" class="form-check-label">
                        {{ __('Show name and surname publicly') }}
                    </label>
                </div>
            </div>
            <div class="col-md-3">
                <button type="submit" class="btn btn-primary">{{ __('Update status') }}</button>
            </div>
        </form>
    </div>
</div>

@php
    $disk = \Illuminate\Support\Facades\Storage::disk('public');
    $photoPath = $message->rasm;
    $filePath = $message->file;
    $hasPhoto = filled($photoPath) && $disk->exists($photoPath);
    $hasFile = filled($filePath) && $disk->exists($filePath);
    $photoUrl = $hasPhoto ? asset('storage/'.$photoPath) : null;
    $fileUrl = $hasFile ? asset('storage/'.$filePath) : null;
    $isPdf = $hasFile
        && strtolower(pathinfo($filePath, PATHINFO_EXTENSION)) === 'pdf'
        && $disk->mimeType($filePath) === 'application/pdf';
@endphp

<div class="card shadow-sm mb-4">
    <div class="card-header"><strong>{{ __('Message information') }}</strong></div>
    <div class="card-body">
        <div class="row g-4 align-items-start">
            <div class="{{ $hasPhoto ? 'col-lg-8' : 'col-12' }}">
                <dl class="row mb-0">
                    <dt class="col-sm-4">{{ __('Name') }}</dt>
                    <dd class="col-sm-8 text-break">{{ trim(($message->ism ?? '').' '.($message->fam ?? '')) ?: '—' }}</dd>
                    <dt class="col-sm-4">{{ __('Relationship') }}</dt>
                    <dd class="col-sm-8 text-break">{{ $message->aloqa ?: '—' }}</dd>
                    <dt class="col-sm-4">{{ __('Email') }}</dt>
                    <dd class="col-sm-8 text-break">{{ $message->email ?: '—' }}</dd>
                    <dt class="col-sm-4">{{ __('Social media') }}</dt>
                    <dd class="col-sm-8 text-break">
                        {{ implode(' — ', array_filter([$message->ij_tarmoq_turi, $message->ij_tarmoq_manzili])) ?: '—' }}
                    </dd>
                    <dt class="col-sm-4">{{ __('Phone') }}</dt>
                    <dd class="col-sm-8 text-break">{{ $message->tel ?: '—' }}</dd>
                </dl>
                <div class="mt-3 pt-3 border-top">
                    <h3 class="h6 fw-bold">{{ __('Message') }}</h3>
                    <div class="bg-body-tertiary rounded p-3 text-break" style="white-space: pre-wrap;">{{ $message->xabar ?: '—' }}</div>
                </div>
                @if(filled($photoPath) && !$hasPhoto)
                    <p class="text-body-secondary small mt-3 mb-0">{{ __('The uploaded photo could not be found.') }}</p>
                @endif
            </div>
            @if($hasPhoto)
                <div class="col-lg-4">
                    <figure class="border rounded bg-body-tertiary p-2 mb-0 text-center">
                        <img src="{{ $photoUrl }}" alt="{{ __('Photo submitted with the message') }}"
                             class="img-fluid rounded w-100"
                             style="max-height: 340px; object-fit: contain;">
                        <figcaption class="small text-body-secondary py-2">{{ __('Submitted photo') }}</figcaption>
                    </figure>
                    <div class="text-center mt-2">
                        <a href="{{ $photoUrl }}" target="_blank" rel="noopener noreferrer"
                           class="btn btn-sm btn-outline-secondary">{{ __('View full size') }}</a>
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>

<div class="card shadow-sm mb-4">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
        <strong>{{ __('Attachment') }}</strong>
        @if($hasFile)
            <a href="{{ $fileUrl }}" target="_blank" rel="noopener noreferrer"
               class="btn btn-sm btn-outline-primary">{{ $isPdf ? __('Open PDF in new tab') : __('Open attachment') }}</a>
        @endif
    </div>
    <div class="card-body">
        @if($isPdf)
            <iframe src="{{ $fileUrl }}" title="{{ __('PDF attachment preview') }}"
                    class="w-100 border rounded d-block"
                    style="height: 70vh; min-height: 400px;" loading="lazy"></iframe>
            <p class="small text-body-secondary mt-2 mb-0">
                {{ __('If the PDF preview is unavailable, use the Open PDF in new tab button.') }}
            </p>
        @elseif($hasFile)
            <p class="text-break mb-2">{{ basename($filePath) }}</p>
            <p class="small text-body-secondary mb-0">{{ __('This file type does not support an embedded preview. Use the attachment link above.') }}</p>
        @elseif(filled($filePath))
            <p class="text-body-secondary mb-0">{{ __('The uploaded attachment could not be found.') }}</p>
        @else
            <p class="text-body-secondary mb-0">{{ __('No attachment submitted.') }}</p>
        @endif
    </div>
</div>
@endsection
