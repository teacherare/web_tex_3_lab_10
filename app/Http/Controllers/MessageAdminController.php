<?php

namespace App\Http\Controllers;

use App\Models\Message;
use App\Services\PortfolioStatisticsService;
use Illuminate\Http\Request;

class MessageAdminController extends Controller
{
    public function index(Request $request)
    {
        $data = $request->validate([
            'status' => 'nullable|in:all,new,read,needs_reply',
            'q' => 'nullable|string|max:150',
        ]);

        $activeStatus = $data['status'] ?? 'all';
        $q = trim($data['q'] ?? '');
        $statusLabels = [
            'new' => 'New',
            'read' => 'Read',
            'needs_reply' => 'Needs reply',
        ];

        $statusCounts = Message::query()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $query = Message::query();

        $query->when($activeStatus !== 'all',
            fn ($query) => $query->where('status', $activeStatus));

        if ($q !== '') {
            $pattern = '%'.$q.'%';
            $query->where(function ($query) use ($pattern) {
                $query->where('ism', 'like', $pattern)
                    ->orWhere('fam', 'like', $pattern)
                    ->orWhere('email', 'like', $pattern)
                    ->orWhere('xabar', 'like', $pattern);
            });
        }

        $messages = $query->select(['id', 'status', 'ism', 'fam', 'email', 'aloqa', 'created_at'])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        return view('admin.messages.index', compact(
            'messages', 'activeStatus', 'q', 'statusLabels', 'statusCounts'
        ));
    }

    public function show(Message $message)
    {
        return view('admin.messages.show', compact('message'));
    }

    public function update(
        Request $request,
        Message $message,
        PortfolioStatisticsService $statistics
    ) {
        $data = $request->validate([
            'status' => 'required|in:new,read,needs_reply',
            'show_author' => 'sometimes|boolean',
        ]);
        $updateData = ['status' => $data['status']];

        if ($message->show_author && ! $request->boolean('show_author')) {
            $updateData['show_author'] = false;
            $message->update($updateData);
            $statistics->forgetStatistics();
        } else {
            $message->update($updateData);
        }

        return redirect()->route('admin.messages.show', $message)
            ->with('success', __('Status updated successfully.'));
    }

    public function destroy(
        Message $message,
        PortfolioStatisticsService $statistics
    ) {
        $message->delete();
        $statistics->forgetStatistics();

        return redirect()->route('admin.messages.index')
            ->with('success', __('Record deleted successfully.'));
    }
}
