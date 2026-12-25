<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rules\Password as PasswordRule;

class AuthController extends Controller
{
    public function login(Request $request)
    {
        $data = $request->validate([
            'username' => 'required|string|max:50',
            'password' => 'required|string|max:255',
        ]);

        if (Auth::attempt($data + [
            'role' => 'admin',
            'is_active' => true
        ])) {

            $request->session()->regenerate();

            return redirect()->route('admin.dashboard');
        }
        return back()->withErrors([
            'username' => __('Invalid username or password.')
        ])->withInput($request->only('username'));
    }
    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:100',

            'surname' => 'required|string|max:100',

            'username' =>
            'required|alpha_dash:ascii|min:4|max:50|unique:users,username',

            'email' =>
            'required|email|max:255|unique:users,email',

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

            'terms' => 'accepted',
        ]);

        $user = new User([
            'name' => $data['name'],
            'surname' => $data['surname'],
            'username' => $data['username'],
            'email' => $data['email'],
            'password' => $data['password'],
            'terms_accepted_at' => now(),
        ]);

        $user->forceFill([
            'role' => 'standard_user',
            'is_active' => true,
            'email_verified_at' => null,
        ])->save();

        $request->session()->regenerate();

        $request->session()->put(
            'verification_user_id',
            $user->id
        );

        event('portfolio.user.registered', [$user]);

        return redirect()->route('verification.notice');
    }
    public function verificationNotice(Request $request)
    {
        $user = User::find(
            $request->session()->get('verification_user_id')
        );

        if (!$user || $user->hasVerifiedEmail()) {
            return redirect()->route('register');
        }

        return view('auth.verify', compact('user'));
    }
}
