<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

class UserAdminController extends Controller
{
    public function index()
    {
        Gate::authorize('manage-users');

        $users = User::orderByDesc('id')->paginate(20);

        return view('admin.users.index', compact('users'));
    }

    public function update(Request $request, User $user)
    {
        Gate::authorize('manage-users');

        $data = $request->validate([
            'role' => 'required|in:standard_user,extended_user',
            'is_active' => 'required|boolean',
        ]);

        DB::transaction(function () use ($user, $data) {
            $target = User::whereKey($user->id)->lockForUpdate()->firstOrFail();

            abort_unless(in_array($target->role,
                ['standard_user', 'extended_user'], true), 403);

            $target->forceFill($data);

            if (!$target->is_active) {
                $target->setRememberToken(Str::random(60));
            }

            $target->saveOrFail();
        });

        // Revoke persisted sessions when deactivating an account.
        if (!(bool) $data['is_active'] && config('session.driver') === 'database') {
            DB::connection(config('session.connection'))
                ->table(config('session.table', 'sessions'))
                ->where('user_id', $user->id)
                ->delete();
        }

        return back()->with('success', __('User settings updated successfully.'));
    }
}
