<?php

namespace Tests\Feature;

use App\Ai\Agents\ScientificMetricExtractor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ScientificMetricAutofillControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_scientific_metric_screenshot_autofill_endpoint_returns_404(): void
    {
        ScientificMetricExtractor::fake()->preventStrayPrompts();

        $this->actingAs($this->userWithRole('admin'))
            ->postJson('/admin/ai-autofill/scientific_metrics', [])
            ->assertNotFound();

        ScientificMetricExtractor::assertNeverPrompted();
    }

    private function userWithRole(string $role): User
    {
        $user = User::factory()->create();
        $user->forceFill([
            'role' => $role,
            'is_active' => true,
        ])->save();

        return $user;
    }
}
