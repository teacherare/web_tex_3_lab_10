<?php

namespace App\Http\Controllers;

use App\Models\WebsiteEvaluation;
use Illuminate\Http\Request;
use Illuminate\Database\Eloquent\Builder;

class EvaluationAdminController extends Controller
{
    // Keys are fixed in code, never taken from request parameters.
    private const RATING_SECTIONS = [
        'content' => '1',
        'design' => '2',
        'functionality' => '3',
    ];

    public function index(Request $request)
    {
        $data = $request->validate([
            'status' => 'nullable|in:all,new,read,needs_reply',
            'q' => 'nullable|string|max:150',
            'user_level' => 'nullable|in:1,2,3',
            'section' => 'nullable|in:1,2,3',
        ]);

        $activeStatus = $data['status'] ?? 'all';
        $q = trim($data['q'] ?? '');
        $userLevel = $data['user_level'] ?? null;
        $section = $data['section'] ?? null;
        $statusLabels = [
            'new' => 'New',
            'read' => 'Read',
            'needs_reply' => 'Needs reply',
        ];
        $levelLabels = [1 => 'General User', 2 => 'Web Developer or Designer', 3 => 'Teacher or Instructor'];
        $sectionLabels = [1 => 'Content', 2 => 'Design', 3 => 'Functionality'];


        $statusCounts = WebsiteEvaluation::query()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        // General statistics deliberately cover all submissions, not just the filtered page.
        $statistics = $this->statisticsQuery()->first();
        $levelStatistics = $this->statisticsQuery()
            ->addSelect('user_level')
            ->groupBy('user_level')
            ->orderBy('user_level')
            ->get()->keyBy('user_level');

        $query = WebsiteEvaluation::query();

        $query->when($activeStatus !== 'all',
            fn ($query) => $query->where('status', $activeStatus));

        if ($q !== '') {
            $pattern = '%' . $q . '%';
            $query->where(function ($query) use ($pattern) {
                $query->where('name', 'like', $pattern)
                    ->orWhere('contact_info', 'like', $pattern)
                    ->orWhere('feedback', 'like', $pattern);
            });
        }

        $query->when($userLevel !== null,
            fn ($query) => $query->where('user_level', $userLevel));

        $query->when($section !== null,
            fn ($query) => $query->where(function (Builder $query) use ($section) {
                $query->whereJsonContains('evaluation_sections', (string) $section)
                    ->orWhereJsonContains('evaluation_sections', (int) $section);
            }));

        $evaluations = $query->select(['id', 'status', 'name', 'user_level', 'evaluation_sections', 'content_rating', 'design_rating', 'functionality_rating', 'created_at'])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        return view('admin.evaluations.index', compact(
            'evaluations', 'activeStatus', 'q', 'statusLabels', 'statusCounts', 'userLevel', 'section', 'levelLabels', 'sectionLabels',
            'statistics', 'levelStatistics'
        ));
    }

    /**
     * Aggregate only the ratings of sections explicitly selected by the respondent.
     * The JSON array normally contains strings; numeric codes are accepted too.
     * A selected score of 0 is valid; an unselected score never enters an average.
     */
    private function statisticsQuery(): Builder
    {
        $query = WebsiteEvaluation::query()->selectRaw('COUNT(*) AS total');

        foreach (self::RATING_SECTIONS as $key => $code) {
            $column = $key . '_rating';
            $selected = '(JSON_CONTAINS(evaluation_sections, ?) OR JSON_CONTAINS(evaluation_sections, ?))';
            $bindings = [json_encode($code), json_encode((int) $code)];
            $valid = "$selected AND $column BETWEEN 0 AND 100";
            $rating = "CASE WHEN $valid THEN $column ELSE NULL END";

            $query->selectRaw("COUNT(CASE WHEN $selected THEN 1 END) AS {$key}_selected", $bindings)
                ->selectRaw("COUNT($rating) AS {$key}_rated", $bindings)
                ->selectRaw("AVG($rating) AS {$key}_avg", $bindings)
                ->selectRaw("MIN($rating) AS {$key}_min", $bindings)
                ->selectRaw("MAX($rating) AS {$key}_max", $bindings);
        }

        return $query;
    }

    public function show(WebsiteEvaluation $evaluation)
    {
        return view('admin.evaluations.show', compact('evaluation'));
    }

    public function update(Request $request, WebsiteEvaluation $evaluation)
    {
        $data = $request->validate([
            'status' => 'required|in:new,read,needs_reply',
        ]);
        $evaluation->update($data);

        return redirect()->route('admin.evaluations.show', $evaluation)
            ->with('success', __('Status updated successfully.'));
    }

    public function destroy(WebsiteEvaluation $evaluation)
    {
        $evaluation->delete();

        return redirect()->route('admin.evaluations.index')
            ->with('success', __('Record deleted successfully.'));
    }
}
