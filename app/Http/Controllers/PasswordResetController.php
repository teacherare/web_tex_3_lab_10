<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Auth\Events\PasswordReset;
use Throwable;

class PasswordResetController extends Controller
{
    public function sendResetLink(Request $request)
    {
        $data = $request->validate([
            'email' => 'required|email|max:255',
        ]);

        try {
            Password::sendResetLink($data + [
                'is_active' => true,
            ]);
        } catch (Throwable $e) {
            report($e);
        }

        return back()->with(
            'status',
            'If an active account exists for this email, a password reset link will be sent.'
        );
    }

    public function showResetForm(
        Request $request,
        string $token
    ) {
        $email = $request->query('email');

        return view('auth.reset-password', [
            'token' => $token,
            'email' => is_string($email) ? $email : '',
        ]);
    }

    public function reset(Request $request)
    {
        $data = $request->validate([
            'token' => 'required|string',
            'email' => 'required|email|max:255',

            'password' => [
                'required',
                'string',
                'min:6',
                'max:72',
                'confirmed',
                function ($attribute, $value, $fail) {
                    if (strlen($value) > 72) {
                        $fail('The password must not exceed 72 bytes.');
                    }
                },
            ],
        ]);

        $loginRoute = 'student.login';

        $status = Password::reset(
            $data + ['is_active' => true],

            function (User $user, string $password)
                use (&$loginRoute) {

                DB::transaction(function () use ($user, $password) {

                    $user->forceFill([
                        'password' => $password,
                    ]);

                    $user->setRememberToken(Str::random(60));

                    $user->save();

                    DB::table('sessions')
                        ->where('user_id', $user->id)
                        ->delete();
                });

                $loginRoute = $user->role === 'admin'
                    ? 'login'
                    : 'student.login';

                event(new PasswordReset($user));
            }
        );

        if ($status === Password::PasswordReset) {
            $request->session()->forget('verification_user_id');

            return redirect()->route($loginRoute)
                ->with('status', __('Your password has been reset successfully.'));
        }

        return back()->withErrors([
            'email' => __('The password reset request is invalid or has expired.')
        ])->withInput($request->only('email'));
    }
}