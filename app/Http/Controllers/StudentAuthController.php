<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\EmailVerificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class StudentAuthController extends Controller
{
    public function login(
        Request $request,
        EmailVerificationService $service
    ) {
        $data = $request->validate([
            'username' => 'required|string|max:50',
            'password' => 'required|string|max:72',
        ]);

        $pendingUser = null;

        $authenticated = Auth::attemptWhen(
            $data + [
                'role' => ['standard_user', 'extended_user'],
                'is_active' => true,
            ],
            function (User $user) use (&$pendingUser) {

                if (!$user->hasVerifiedEmail()) {
                    $pendingUser = $user;
                    return false;
                }

                return true;
            }
        );

        if ($authenticated) {
            $request->session()->regenerate();
            $request->session()->forget('verification_user_id');

            return redirect()->route('stud');
        }

        if ($pendingUser) {
            $request->session()->regenerate();

            $request->session()->put(
                'verification_user_id',
                $pendingUser->id
            );

            try {
                $service->send($pendingUser);

                return redirect()->route('verification.notice')
                    ->with('status', __('Verification code has been sent.'));

            } catch (ValidationException $e) {
                return redirect()->route('verification.notice')
                    ->withErrors($e->errors());
            }
        }

        return back()->withErrors([
            'username' => __('Invalid username or password, or account unavailable.')
        ])->withInput($request->only('username'));
    }

    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('stud');
    }
}