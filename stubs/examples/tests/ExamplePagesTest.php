<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ExamplePagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_example_page_is_available_to_verified_users(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/examples')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('examples/Index'));
    }

    public function test_example_page_requires_authentication(): void
    {
        $this->get('/examples')
            ->assertRedirect('/login');
    }
}
