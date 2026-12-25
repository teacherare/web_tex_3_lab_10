<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\EmailVerificationService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class EmailVerificationController extends Controller
{
    public function verify(
        Request $request,
        EmailVerificationService $service
    ) {
        $user = $this->pendingUser($request);

        try {
            $data = $request->validate([
                'code' => 'required|digits:6',
            ]);

            $service->verify($user, $data['code']);

        } catch (ValidationException $e) {
            return redirect()->route('verification.notice')
                ->withErrors($e->errors());
        }

        $request->session()->forget('verification_user_id');

        return redirect()->route('verification.complete')
            ->with('email_verification_complete', true);
    }

    public function resend(
        Request $request,
        EmailVerificationService $service
    ) {
        $user = $this->pendingUser($request);

        try {
            $service->send($user);

        } catch (ValidationException $e) {
            return redirect()->route('verification.notice')
                ->withErrors($e->errors());
        }

        return redirect()->route('verification.notice')
            ->with('status', __('A new verification code has been sent.'));
    }

    public function complete(Request $request)
    {
        if (!$request->session()->get('email_verification_complete')) {
            return redirect()->route('stud');
        }

        return view('auth.verified');
    }

    private function pendingUser(Request $request): User
    {
        $user = User::find(
            $request->session()->get('verification_user_id')
        );

        abort_unless(
            $user &&
            $user->is_active &&
            !$user->hasVerifiedEmail(),
            403
        );

        return $user;
    }
}