<?php

namespace App\Http\Controllers;

use App\Models\ScientificMetric;
use App\Services\ScientificMetricRefreshService;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ScientificMetricController extends Controller
{
    public function index(): View
    {
        $metrics = ScientificMetric::query()->get()->keyBy('platform');
        $platforms = $this->platforms();

        return view('admin.scientific-metrics.index', compact('metrics', 'platforms'));
    }

    public function update(Request $request, ScientificMetricRefreshService $refresh): RedirectResponse
    {
        $validated = $request->validate($this->validationRules());

        DB::transaction(function () use ($validated, $refresh): void {
            foreach (ScientificMetric::PLATFORMS as $platform) {
                $profileUrl = $validated['profiles'][$platform];
                $metric = ScientificMetric::query()
                    ->where('platform', $platform)
                    ->lockForUpdate()
                    ->first();

                if ($profileUrl === null) {
                    if ($metric !== null) {
                        $metric->forceFill([
                            'profile_url' => null,
                            'is_active' => false,
                            'refresh_status' => ScientificMetric::REFRESH_NOT_CONFIGURED,
                            'last_error' => null,
                        ])->save();
                    }

                    continue;
                }

                $metric ??= new ScientificMetric(['platform' => $platform]);
                $profileIdentifier = ScientificMetric::profileIdentifier($platform, $profileUrl);

                if ($metric->verified_profile_identifier !== $profileIdentifier) {
                    $metric->is_active = false;
                    $metric->verified_profile_identifier = null;
                }

                $metric->profile_url = $profileUrl;
                $metric->refresh_status = ScientificMetric::REFRESH_QUEUED;
                $metric->last_error = null;
                $metric->save();

                $refresh->queueRefresh($metric);
            }
        });

        return redirect()
            ->route('admin.scientific-metrics.index')
            ->with('success', __('Scientific metric profile URLs were saved and refreshes were queued.'));
    }

    /**
     * @return array<string, mixed>
     */
    private function validationRules(): array
    {
        return [
            'profiles' => ['required', 'array:scopus,google_scholar,web_of_science'],
            'profiles.scopus' => $this->profileUrlRules('scopus'),
            'profiles.google_scholar' => $this->profileUrlRules('google_scholar'),
            'profiles.web_of_science' => $this->profileUrlRules('web_of_science'),
        ];
    }

    /**
     * @return list<string|Closure>
     */
    private function profileUrlRules(string $platform): array
    {
        return [
            'present',
            'nullable',
            'string',
            'url:https',
            'max:2048',
            function (string $attribute, mixed $value, Closure $fail) use ($platform): void {
                if (is_string($value) && ! ScientificMetric::profileUrlMatchesPlatform($platform, $value)) {
                    $fail(__('The profile link must use the official domain and profile URL format for the selected platform.'));
                }
            },
        ];
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    private function platforms(): array
    {
        return array_map(
            fn (string $platform): array => [
                'value' => $platform,
                'label' => match ($platform) {
                    'scopus' => 'Scopus',
                    'google_scholar' => 'Google Scholar',
                    'web_of_science' => 'Web of Science',
                },
            ],
            ScientificMetric::PLATFORMS,
        );
    }
}
