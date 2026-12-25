@include('admin.partials.ai-autofill-modal', [
    'url' => route('admin.publications.extract'),
    'title' => __('AI-assisted publication autofill'),
    'placeholder' => __('Paste publication text here'),
])
