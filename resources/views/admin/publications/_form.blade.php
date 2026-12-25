@include('admin.publications._ai-autofill-modal', [
    'modalId' => 'publication-ai-autofill-modal',
    'fields' => [
        'title' => __('Publication / literature title (EN)'),
        'abstract' => __('Abstract / annotation (EN)'),
        'authors' => __('Authors'),
        'source' => __('Journal / conference / publisher'),
        'year' => __('Publication year'),
        'academic_year' => __('Academic year'),
        'pages' => __('Pages'),
        'doi' => 'DOI',
        'language' => __('Language'),
        'indexed_database' => __('Indexed database'),
        'category' => __('Publication / literature type'),
        'citation' => __('Citation text'),
        'citation_format' => __('Citation format'),
    ],
])

<div class="row g-3">
    <div class="col-12">
        <label class="form-label">{{ __('Publication / literature title (EN)') }}</label>
        <input
            type="text"
            name="title"
            class="form-control"
            value="{{ old('title', $publication->title ?? '') }}"
            placeholder="{{ __('Enter the original title; if needed, add the translation after /') }}">
    </div>

    <div class="col-12">
        <label class="form-label">{{ __('Abstract / annotation (EN)') }}</label>
        <textarea
            name="abstract"
            rows="3"
            class="form-control"
            placeholder="{{ __('Enter a short annotation or keywords describing the publication') }}">{{ old('abstract', $publication->abstract ?? '') }}</textarea>
    </div>

    <div class="col-lg-6">
        <label class="form-label">{{ __('Authors') }}</label>
        <input
            type="text"
            name="authors"
            class="form-control"
            value="{{ old('authors', $publication->authors ?? '') }}"
            placeholder="{{ __('Separate authors with commas') }}">
    </div>

    <div class="col-lg-6">
        <label class="form-label">{{ __('Journal / conference / publisher') }}</label>
        <input
            type="text"
            name="source"
            class="form-control"
            value="{{ old('source', $publication->source ?? '') }}"
            placeholder="{{ __('Journal, conference or publisher name') }}">
    </div>

    <div class="col-lg-2 col-md-4">
        <label class="form-label">{{ __('Publication year') }}</label>
        <input type="number" name="year" class="form-control" value="{{ old('year', $publication->year ?? '') }}" placeholder="2026">
    </div>

    <div class="col-lg-2 col-md-4">
        <label class="form-label">{{ __('Academic year') }}</label>
        <input type="text" name="academic_year" class="form-control" value="{{ old('academic_year', $publication->academic_year ?? '') }}" placeholder="2026-2027">
    </div>

    <div class="col-lg-2 col-md-4">
        <label class="form-label">{{ __('Pages') }}</label>
        <input type="text" name="pages" class="form-control" value="{{ old('pages', $publication->pages ?? '') }}" placeholder="47-59 or 263">
    </div>

    <div class="col-lg-4 col-md-8">
        <label class="form-label">DOI</label>
        <input type="text" name="doi" class="form-control" value="{{ old('doi', $publication->doi ?? '') }}" placeholder="{{ __('Enter DOI') }}">
    </div>

    <div class="col-lg-2 col-md-4">
        <label for="publication_language" class="form-label">{{ __('Language') }}</label>
        @php
            $publicationLanguage = old('language', $publication->language ?? '') ?? '';
            $publicationLanguage = is_string($publicationLanguage) ? trim($publicationLanguage) : '';
            $knownPublicationLanguages = ['Uzbek', 'Russian', 'English'];
        @endphp
        <select
            name="language"
            id="publication_language"
            class="form-select">
            <option value="" @selected($publicationLanguage === '')>{{ __('Not specified') }}</option>
            @if ($publicationLanguage !== '' && !in_array($publicationLanguage, $knownPublicationLanguages, true))
                <option value="{{ $publicationLanguage }}" data-ai-legacy-value selected>{{ $publicationLanguage }}</option>
            @endif
            @foreach ($knownPublicationLanguages as $knownLanguage)
                <option value="{{ $knownLanguage }}" @selected($publicationLanguage === $knownLanguage)>{{ $knownLanguage }}</option>
            @endforeach
        </select>
    </div>

    <div class="col-lg-4">
        <label class="form-label">{{ __('Publication PDF file') }}</label>
        <input type="file" name="pdf_file" class="form-control" accept=".pdf,.doc,.docx">
        @if(!empty($publication->pdf_file ?? null))
        <div class="form-text">{{ __('Current file:') }} {{ $publication->pdf_file }}</div>
        @endif
    </div>

    <div class="col-lg-4">
        <label class="form-label">{{ __('Publication Word file') }}</label>
        <input type="file" name="word_file" class="form-control" accept=".doc,.docx">
        @if(!empty($publication->word_file ?? null))
        <div class="form-text">{{ __('Current file:') }} {{ $publication->word_file }}</div>
        @endif
    </div>

    <div class="col-lg-4">
        <label class="form-label">{{ __('Translation file') }}</label>
        <input type="file" name="translation_file" class="form-control" accept=".doc,.docx,.pdf">
        @if(!empty($publication->translation_file ?? null))
        <div class="form-text">{{ __('Current file:') }} {{ $publication->translation_file }}</div>
        @endif
    </div>

    <div class="col-lg-4">
        <label for="indexed_database" class="form-label">{{ __('Indexed database') }}</label>
        <input
            type="text"
            name="indexed_database"
            id="indexed_database"
            list="indexed_databases"
            class="form-control"
            value="{{ old('indexed_database', $publication->indexed_database ?? '') }}"
            placeholder="{{ __('Choose or enter database name') }}">
        <datalist id="indexed_databases">
            <option value="Scopus"></option>
            <option value="Web of Science"></option>
            <option value="Google Scholar"></option>
        </datalist>
    </div>

    <div class="col-lg-8">
        <label class="form-label">{{ __('Publication / literature type') }}</label>
        <select name="category" class="form-select">
            @php $publicationCategory = old('category', $publication->category ?? 'international_journal'); @endphp
            <option value="international_journal" @selected($publicationCategory==='international_journal' )>{{ __('International journal article') }}</option>
            <option value="national_journal" @selected($publicationCategory==='national_journal' )>{{ __('National journal article') }}</option>
            <option value="international_conference" @selected($publicationCategory==='international_conference' )>{{ __('International conference') }}</option>
            <option value="national_conference" @selected($publicationCategory==='national_conference' )>{{ __('National conference') }}</option>
            <option value="monograph" @selected($publicationCategory==='monograph' )>{{ __('Monograph') }}</option>
            <option value="book_chapter" @selected($publicationCategory==='book_chapter' )>{{ __('Book chapter') }}</option>
            <option value="book" @selected($publicationCategory==='book' )>{{ __('Book') }}</option>
            <option value="software_license" @selected($publicationCategory==='software_license' )>{{ __('Software License') }}</option>

            <option value="handbook" @selected($publicationCategory==='handbook' )> {{ __('Handbook / Educational Manual') }}</option>
            <option value="other" @selected($publicationCategory==='other' )>{{ __('Other') }}</option>
        </select>
    </div>

    <div class="col-lg-8">
        <label class="form-label">{{ __('Citation text') }}</label>
        <input
            type="text"
            name="citation"
            class="form-control"
            value="{{ old('citation', $publication->citation ?? '') }}"
            placeholder="{{ __('Enter citation information') }}">
    </div>

    <div class="col-lg-4">
        <label for="citation_format" class="form-label">{{ __('Citation format') }}</label>
        <input
            type="text"
            name="citation_format"
            id="citation_format"
            list="citation_formats"
            class="form-control"
            value="{{ old('citation_format', $publication->citation_format ?? '') }}"
            placeholder="APA, MLA, ...">
        <datalist id="citation_formats">
            <option value="APA"></option>
            <option value="MLA"></option>
            <option value="Chicago"></option>
            <option value="Harvard"></option>
        </datalist>
    </div>

    @include('admin.partials.translation-fields', [
        'record' => $publication ?? null,
        'fields' => [
            'title' => ['Publication title', 'input'],
            'abstract' => ['Abstract / annotation', 'textarea'],
        ],
        'automaticFields' => ['title', 'abstract'],
    ])
</div>