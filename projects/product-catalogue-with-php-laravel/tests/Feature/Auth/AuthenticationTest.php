<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_is_shown_to_guests(): void
    {
        $this->get(route('login'))->assertOk()->assertSee('Welcome back');
    }

    public function test_admin_can_sign_in_with_correct_credentials(): void
    {
        $user = User::factory()->create(['password' => 'secret-pass']);

        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'secret-pass'])
            ->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_wrong_password_is_rejected_with_a_message(): void
    {
        $user = User::factory()->create(['password' => 'secret-pass']);

        $this->from(route('login'))
            ->post(route('login.store'), ['email' => $user->email, 'password' => 'nope'])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_login_requires_email_and_password(): void
    {
        $this->post(route('login.store'), [])->assertSessionHasErrors(['email', 'password']);
    }

    public function test_repeated_failed_logins_are_throttled(): void
    {
        $user = User::factory()->create(['password' => 'secret-pass']);
        RateLimiter::clear(strtolower($user->email) . '|127.0.0.1');

        foreach (range(1, 5) as $_) {
            $this->post(route('login.store'), ['email' => $user->email, 'password' => 'bad']);
        }

        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'secret-pass'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_signed_in_admin_is_sent_away_from_the_login_page(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('login'))
            ->assertRedirect(route('admin.dashboard'));
    }

    public function test_admin_can_sign_out(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('logout'))
            ->assertRedirect(route('home'));

        $this->assertGuest();
    }

    public function test_every_admin_page_redirects_guests_to_login(): void
    {
        foreach ([
            route('admin.dashboard'),
            route('admin.products.index'),
            route('admin.products.create'),
            route('admin.products.edit', 1),
            route('admin.categories.index'),
            route('admin.categories.create'),
            route('admin.categories.edit', 1),
        ] as $url) {
            $this->get($url)->assertRedirect(route('login'));
        }
    }

    public function test_guests_cannot_send_create_update_or_delete_requests(): void
    {
        $this->post(route('admin.products.store'), [])->assertRedirect(route('login'));
        $this->put(route('admin.products.update', 1), [])->assertRedirect(route('login'));
        $this->delete(route('admin.products.destroy', 1))->assertRedirect(route('login'));
        $this->post(route('admin.categories.store'), [])->assertRedirect(route('login'));
        $this->put(route('admin.categories.update', 1), [])->assertRedirect(route('login'));
        $this->delete(route('admin.categories.destroy', 2))->assertRedirect(route('login'));
    }
}
