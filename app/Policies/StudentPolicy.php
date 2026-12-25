<?php

namespace App\Policies;

use App\Models\Student;
use App\Models\User;

class StudentPolicy
{
    public function submit(User $user): bool
    {
        return $user->is_active && $user->hasVerifiedEmail()
            && in_array($user->role, ['standard_user', 'extended_user'], true);
    }

    public function update(User $user, Student $student): bool
    {
        return $user->is_active && $user->hasVerifiedEmail()
            && ($user->role === 'admin'
                || ($this->submit($user)
                    && (string) $student->user_id === (string) $user->id));
    }
}
