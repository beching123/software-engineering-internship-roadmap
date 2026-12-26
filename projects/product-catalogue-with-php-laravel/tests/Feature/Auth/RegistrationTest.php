<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['catalogue.registration_code' => 'open-sesame']);
    }

    private function data(array $overrides = []): array
    {
        return array_merge([
            'username' => 'new.admin',
            'email' => 'New.Admin@Example.com',
            'password' => 'a-good-password',
            'password_confirmation' => 'a-good-password',
            'registration_code' => 'open-sesame',
        ], $overrides);
    }

    public function test_register_page_is_shown_with_a_link_from_sign_in(): void
    {
        $this->get(route('register'))->assertOk()->assertSee('Create your account');
        $this->get(route('login'))->assertSee('Create an account');
    }

    public function test_a_new_admin_can_register_and_is_signed_in(): void
    {
        $this->post(route('register.store'), $this->data())
            ->assertRedirect(route('admin.dashboard'))
            ->assertSessionHas('successMessage');

        $user = User::where('username', 'new.admin')->firstOrFail();
        $this->assertSame('new.admin@example.com', $user->email); // normalised to lower case
        $this->assertTrue(Hash::check('a-good-password', $user->password));
        $this->assertNotSame('a-good-password', $user->password); // stored hashed, never plain
        $this->assertAuthenticatedAs($user);
        $this->get(route('admin.dashboard'))->assertOk();
    }

    public function test_wrong_or_missing_registration_code_is_refused(): void
    {
        $this->post(route('register.store'), $this->data(['registration_code' => 'guess']))
            ->assertSessionHasErrors('registration_code');
        $this->post(route('register.store'), $this->data(['registration_code' => '']))
            ->assertSessionHasErrors('registration_code');

        $this->assertSame(0, User::count());
        $this->assertGuest();
    }

    public function test_form_is_validated(): void
    {
        $this->post(route('register.store'), [])
            ->assertSessionHasErrors(['username', 'email', 'password', 'registration_code']);

        $this->post(route('register.store'), $this->data(['password_confirmation' => 'different']))
            ->assertSessionHasErrors('password');
        $this->post(route('register.store'), $this->data(['password' => 'short', 'password_confirmation' => 'short']))
            ->assertSessionHasErrors('password');
        $this->post(route('register.store'), $this->data(['username' => 'bad name!']))
            ->assertSessionHasErrors('username');
        $this->post(route('register.store'), $this->data(['email' => 'not-an-email']))
            ->assertSessionHasErrors('email');
    }

    public function test_username_and_email_must_be_unique(): void
    {
        User::factory()->create(['username' => 'taken', 'email' => 'taken@example.com']);

        $this->post(route('register.store'), $this->data(['username' => 'taken']))
            ->assertSessionHasErrors('username');
        $this->post(route('register.store'), $this->data(['email' => 'TAKEN@example.com']))
            ->assertSessionHasErrors('email');
    }

    public function test_registration_is_off_when_no_code_is_configured(): void
    {
        config(['catalogue.registration_code' => null]);

        $this->get(route('register'))->assertOk()->assertSee('Registration is switched off');
        $this->post(route('register.store'), $this->data(['registration_code' => '']))->assertForbidden();
        $this->assertSame(0, User::count());
    }

    public function test_signed_in_admins_are_sent_away_from_the_register_page(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('register'))
            ->assertRedirect(route('admin.dashboard'));
    }
}
