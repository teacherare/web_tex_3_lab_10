<?php

namespace App\Http\Controllers;

use App\Services\FormAutofillService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use RuntimeException;

class AdminFormAutofillController extends Controller
{
    private const SECTIONS = [
        'education',
        'experience',
        'teaching',
        'others',
        'publications',
    ];

    public function __construct(private FormAutofillService $formAutofill) {}

    public function extract(Request $request, string $section): JsonResponse
    {
        abort_unless(in_array($section, self::SECTIONS, true), 404);

        $validated = $request->validate($this->validationRules($request), [
            'privacy_consent.accepted' => __('Please confirm that this material may be sent to an external AI service.'),
            'source.required' => __('Please choose a source type.'),
            'source.in' => __('Please choose a valid source type.'),
            'text.required' => __('Please enter text to analyze.'),
            'file.required' => $request->input('source') === 'pdf'
                ? __('Please choose a PDF file.')
                : __('Please choose an image file.'),
            'file.image' => __('The selected file is not a valid image.'),
            'file.mimes' => $request->input('source') === 'pdf'
                ? __('The selected file must be a PDF.')
                : __('Use a JPG, JPEG, PNG or WEBP image.'),
            'file.extensions' => $request->input('source') === 'pdf'
                ? __('The selected file must be a PDF.')
                : __('Use a JPG, JPEG, PNG or WEBP image.'),
            'file.max' => __('The file must not exceed 10 MB.'),
            'url.required' => __('Please enter a web page URL.'),
            'url.url' => __('Please enter a valid HTTPS URL.'),
        ]);

        try {
            $data = match ($validated['source']) {
                'text' => $this->formAutofill->extractFromText($section, $validated['text']),
                'image', 'pdf' => $this->extractFromUploadedFile($section, $validated['file']),
                'url' => $this->formAutofill->extractFromUrl($section, $validated['url']),
            };

            return response()->json(['data' => $data]);
        } catch (RuntimeException $exception) {
            $status = $exception->getCode() === 503 ? 503 : 422;

            return response()->json(['message' => $exception->getMessage()], $status);
        }
    }

    /**
     * @return array<string, array<int, string>>
     */
    private function validationRules(Request $request): array
    {
        $rules = [
            'privacy_consent' => ['required', 'accepted'],
            'source' => ['required', 'string', 'in:text,image,pdf,url'],
        ];

        switch ($request->input('source')) {
            case 'text':
                $rules['text'] = ['required', 'string'];
                break;

            case 'image':
                $rules['file'] = [
                    'required',
                    'file',
                    'image',
                    'mimes:jpg,jpeg,png,webp',
                    'extensions:jpg,jpeg,png,webp',
                    'max:10240',
                ];
                break;

            case 'pdf':
                $rules['file'] = [
                    'required',
                    'file',
                    'mimes:pdf',
                    'extensions:pdf',
                    'max:10240',
                ];
                break;

            case 'url':
                $rules['url'] = ['required', 'string', 'url:https', 'max:2048'];
                break;
        }

        return $rules;
    }

    /**
     * @return array<string, mixed>
     */
    private function extractFromUploadedFile(
        string $section,
        UploadedFile $file,
    ): array {
        $sourcePath = $file->getRealPath();

        if (! is_string($sourcePath) || ! is_readable($sourcePath)) {
            throw new RuntimeException(__('The uploaded file could not be read.'));
        }

        $temporaryPrefix = $section === 'publications' ? 'publication-ai-' : 'form-ai-';
        $temporaryPath = tempnam(sys_get_temp_dir(), $temporaryPrefix);

        if ($temporaryPath === false) {
            throw new RuntimeException(__('The uploaded file could not be prepared for analysis.'));
        }

        $analysisPath = $temporaryPath.'.'.strtolower($file->getClientOriginalExtension());

        if (! rename($temporaryPath, $analysisPath)) {
            if (file_exists($temporaryPath) && ! unlink($temporaryPath)) {
                throw new RuntimeException(__('The temporary analysis file could not be removed.'));
            }

            throw new RuntimeException(__('The uploaded file could not be prepared for analysis.'));
        }

        try {
            if (! copy($sourcePath, $analysisPath)) {
                throw new RuntimeException(__('The uploaded file could not be prepared for analysis.'));
            }

            return $this->formAutofill->extractFromFile($section, $analysisPath);
        } finally {
            if (file_exists($analysisPath) && ! unlink($analysisPath)) {
                throw new RuntimeException(__('The temporary analysis file could not be removed.'));
            }
        }
    }
}
