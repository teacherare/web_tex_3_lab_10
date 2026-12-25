<?php

namespace App\Http\Controllers;

use App\Models\Education;
use App\Models\Experience;
use App\Models\Message;
use App\Models\OnlineBook;
use App\Models\Other;
use App\Models\Profile;
use App\Models\Publication;
use App\Models\ScientificMetric;
use App\Models\Student;
use App\Models\Teaching;
use App\Models\WebsiteEvaluation;
use App\Services\PortfolioStatisticsService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PortfolioController extends Controller
{
    public function home(): View
    {
        $profile = Profile::find(1);
        $onlineBooks = OnlineBook::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderByDesc('id')
            ->get();
        $jami = Publication::count();
        $scopus = Publication::where('indexed_database', 'like', '%Scopus%')->count();
        $scientificMetrics = ScientificMetric::query()
            ->whereNotNull('profile_url')
            ->where('profile_url', '<>', '')
            ->get()
            ->keyBy('platform');
        $scientificMetrics = collect(ScientificMetric::PLATFORMS)
            ->map(fn (string $platform): ?ScientificMetric => $scientificMetrics->get($platform))
            ->filter()
            ->values();
        $scientificMetricCharts = $scientificMetrics->mapWithKeys(function (ScientificMetric $metric): array {
            $profileIdentifier = is_string($metric->profile_url)
                ? ScientificMetric::profileIdentifier($metric->platform, $metric->profile_url)
                : null;

            if (! $metric->is_active || $profileIdentifier === null
                || $metric->verified_profile_identifier !== $profileIdentifier) {
                return [];
            }

            $yearlyCitations = collect($metric->yearly_citations ?? [])
                ->filter(fn (mixed $entry): bool => is_array($entry)
                    && is_int($entry['year'] ?? null)
                    && is_int($entry['citations_count'] ?? null)
                    && $entry['citations_count'] >= 0)
                ->sortBy('year')
                ->values();

            if ($yearlyCitations->isNotEmpty()) {
                return [
                    $metric->platform => [
                        'years' => $yearlyCitations->pluck('year')->all(),
                        'citations' => $yearlyCitations->pluck('citations_count')->all(),
                    ],
                ];
            }

            return [];
        });

        return view('sahifalar.home', compact(
            'profile',
            'onlineBooks',
            'jami',
            'scopus',
            'scientificMetrics',
            'scientificMetricCharts',
        ));
    }

    public function education()
    {
        $educations = Education::orderBy('start_year', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        return view(
            'sahifalar.education',
            compact('educations')
        );
    }

    public function experience()
    {
        $experiences = Experience::orderByDesc('start_date')
            ->orderByDesc('id')->get();
        $mainExperiences = $experiences->where('category', 'main');
        $additionalExperiences = $experiences->where('category', 'additional');

        return view('sahifalar.experience', compact('mainExperiences', 'additionalExperiences'));
    }

    public function publications(Request $request)
    {
        $tabs = [
            'scopus_j' => [
                'Scopus Journals',
                ['international_journal', 'national_journal'],
                true,
            ],
            'scopus_k' => [
                'Scopus Conferences',
                ['international_conference', 'national_conference'],
                true,
            ],
            'xalqaro_j' => [
                'International Journals',
                ['international_journal'],
                false,
            ],
            'respublika_j' => [
                'Local Journals',
                ['national_journal'],
                false,
            ],
            'xalqaro_k' => [
                'International Conferences',
                ['international_conference'],
                false,
            ],
            'respublika_k' => [
                'Local Conferences',
                ['national_conference'],
                false,
            ],
            'dgu' => [
                'Software License',
                ['software_license'],
                null,
            ],
            'qullanma' => [
                'Handbooks',
                ['handbook', 'monograph', 'book'],
                null,
            ],
            'monograph' => [
                'Monograph',
                ['monograph'],
                null,
            ],

            'book_chapter' => [
                'Book Chapters',
                ['book_chapter'],
                null,
            ],
            'other' => ['Other', ['other'], null],
        ];

        $data = $request->validate([
            'tab' => ['nullable', Rule::in(array_keys($tabs))],
            'q' => 'nullable|string|max:150',
            'year' => 'nullable|integer|between:1901,2155',
        ]);

        $tab = $data['tab'] ?? 'scopus_j';
        $q = trim($data['q'] ?? '');
        $year = $data['year'] ?? null;
        [, $categories, $scopus] = $tabs[$tab];

        $query = Publication::whereIn('category', $categories);

        if ($scopus === true) {
            $query->where('indexed_database', 'like', '%Scopus%');
        } elseif ($scopus === false) {
            $query->where(function (Builder $query) {
                $query->whereNull('indexed_database')
                    ->orWhere('indexed_database', 'not like', '%Scopus%');
            });
        }

        $publications = $query->search($q)
            ->when($year !== null, fn ($query) => $query->where('year', $year))
            ->orderByDesc('year')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString()
            ->fragment($tab);

        $years = Publication::whereNotNull('year')
            ->distinct()->orderByDesc('year')->pluck('year');

        return view('sahifalar.publications', compact(
            'tabs',
            'tab',
            'q',
            'year',
            'years',
            'publications'
        ));
    }

    public function teaching()
    {
        $teachings = Teaching::orderBy('subject_name')->orderBy('id')->get();
        $mainTeachings = $teachings->where('category', 'main');
        $additionalTeachings = $teachings->where('category', 'additional');

        return view('sahifalar.teaching', compact('mainTeachings', 'additionalTeachings'));
    }

    public function other()
    {
        $othersByCategory = Other::orderByDesc('event_date')
            ->orderByDesc('id')->get()->groupBy('category');

        return view('sahifalar.other', compact('othersByCategory'));
    }

    public function connection()
    {
        $profile = Profile::find(1);

        return view('sahifalar.connection', compact('profile'));
    }

    public function xabarSaqla(
        Request $request,
        PortfolioStatisticsService $statistics
    ) {
        $validated = $request->validateWithBag(
            'xabarForma',
            [
                'ism' => 'required|string|max:50',
                'fam' => 'nullable|string|max:50',
                'show_author' => 'nullable|boolean',
                'bogliq' => 'nullable|string|max:150',
                'email' => 'nullable|email|max:255',
                'ij_tarmoq_1' => 'required|string|max:50',
                'ij_tarmoq' => 'required|url|max:255',
                'tel' => 'nullable|string|max:30',
                'xabar' => 'required|string|max:3000',
                'rasm' => 'nullable|image|max:2048',
                'fayl' => 'nullable|file|mimes:pdf,doc,docx,zip|max:5120',
            ]
        );
        $rasmYul = null;
        $faylYul = null;
        if ($request->hasFile('rasm')) {
            $rasmYul = $request
                ->file('rasm')
                ->store('xabar-rasmlar', 'public');
        }

        if ($request->hasFile('fayl')) {
            $faylYul = $request
                ->file('fayl')
                ->store('xabar-fayllar', 'public');
        }
        Message::create([
            'ism' => $validated['ism'],
            'fam' => $validated['fam'] ?? null,
            'aloqa' => $validated['bogliq'] ?? null,
            'email' => $validated['email'] ?? null,
            'ij_tarmoq_turi' => $validated['ij_tarmoq_1'],
            'ij_tarmoq_manzili' => $validated['ij_tarmoq'],
            'tel' => $validated['tel'] ?? null,
            'xabar' => $validated['xabar'],
            'rasm' => $rasmYul,
            'file' => $faylYul,
            'show_author' => (bool) ($validated['show_author'] ?? false),
        ]);
        $statistics->forgetStatistics();

        return redirect()
            ->route('conn')
            ->with(
                'muvaffaqiyotli_xabar',
                'Xabaringiz muvaffaqiyotli yuborildi!'
            );
    }

    public function bahoSaqla(Request $request)
    {
        $validated1 = $request->validateWithBag(
            'bahoForma',
            [
                'a' => 'required|string|max:100',
                'b' => 'nullable|string|max:100',
                'c' => 'nullable|image|max:2048',
                'd' => 'required|in:1,2,3',
                'e' => 'nullable|array',
                'e.*' => 'in:1,2,3',
                'xabar1' => 'required|string|max:3000',
                'f' => 'required|integer|between:0,100',
                'g' => 'required|integer|between:0,100',
                'h' => 'required|integer|between:0,100',
            ]
        );
        $fotoYul = null;
        if ($request->hasFile('c')) {
            $fotoYul = $request
                ->file('c')
                ->store('baho-rasmlar', 'public');
        }
        WebsiteEvaluation::create([
            'name' => $validated1['a'],
            'contact_info' => $validated1['b'] ?? null,
            'photo' => $fotoYul,
            'user_level' => $validated1['d'],
            'evaluation_sections' => $validated1['e'] ?? [],
            'feedback' => $validated1['xabar1'],
            'content_rating' => $validated1['f'],
            'design_rating' => $validated1['g'],
            'functionality_rating' => $validated1['h'],
        ]);

        return redirect()
            ->route('conn')
            ->with(
                'muvaffaqiyotli_baho',
                __('The website was rated successfully!')
            );
    }

    public function students()
    {
        $query = Student::query()
            ->leftJoin('users', 'students.user_id', '=', 'users.id')
            ->where('students.status', 'approved')
            ->where(function ($q) {
                $q->whereNull('students.user_id')
                    ->orWhere(function ($q) {
                        $q->where('users.is_active', true)
                            ->whereNotNull('users.email_verified_at');
                    });
            })
            ->orderByRaw("COALESCE(NULLIF(TRIM(users.surname), ''),
            SUBSTRING_INDEX(TRIM(students.name), ' ', 1))")
            ->orderBy('students.name')
            ->orderBy('students.id');

        $categories = [
            'bachelor' => 'bakalavr_1',
            'master' => 'magistr_1',
            'other' => 'boshqa',
        ];

        $studentsByCategory = [];

        foreach ($categories as $category => $anchor) {
            $studentsByCategory[$category] = (clone $query)
                ->where('students.category', $category)
                ->paginate(8, ['students.*'], $category.'_page')
                ->withQueryString()
                ->fragment($anchor);
        }

        return view(
            'sahifalar.students',
            compact('studentsByCategory')
        );
    }
}
