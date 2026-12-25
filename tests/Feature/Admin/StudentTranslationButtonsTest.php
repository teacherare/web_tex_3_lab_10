<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentTranslationButtonsTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_students_form_renders_translation_buttons_and_fields(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        $response = $this->actingAs($admin)
            ->get(route('admin.students.create'));

        $response->assertOk();
        $response->assertSee('data-translation-fields="short_description,profile_description"', false);
        $response->assertSee(__('Translate to UZ'));
        $response->assertSee(__('Translate to EN'));
    }
}
