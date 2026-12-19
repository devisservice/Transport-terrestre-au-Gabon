<?php

namespace Tests\Feature\Api\V1\Auth;

use App\Enums\UserRole;
use App\Models\Company;
use App\Models\User;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_valid_credentials_return_a_bearer_token_and_the_user_permissions(): void
    {
        $user = $this->staff(Company::factory()->create(), UserRole::AgencyAgent);

        $response = $this->postJson(route('api.v1.auth.login'), [
            'email' => $user->email,
            'password' => 'password',
            'device_name' => 'guichet-1',
        ]);

        $response->assertOk()
            ->assertJsonPath('token_type', 'Bearer')
            ->assertJsonPath('user.email', $user->email)
            ->assertJsonPath('user.roles', ['agency_agent'])
            ->assertJsonStructure(['token', 'user' => ['permissions', 'company', 'agency']]);
        $this->assertCount(1, $user->tokens);
    }

    public function test_wrong_password_returns_422_with_a_french_message(): void
    {
        $user = User::factory()->create();

        $this->postJson(route('api.v1.auth.login'), [
            'email' => $user->email,
            'password' => 'mauvais-mot-de-passe',
            'device_name' => 'guichet-1',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['email' => 'Adresse email ou mot de passe incorrect.']);
    }

    public function test_disabled_account_cannot_log_in(): void
    {
        $user = User::factory()->inactive()->create();

        $this->postJson(route('api.v1.auth.login'), [
            'email' => $user->email,
            'password' => 'password',
            'device_name' => 'guichet-1',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['email' => 'Votre compte est désactivé. Contactez votre administrateur.']);
    }

    public function test_disabled_account_with_a_valid_token_returns_403(): void
    {
        $user = User::factory()->inactive()->create();
        $token = $user->createToken('test')->plainTextToken;

        $this->withToken($token)->getJson(route('api.v1.auth.me'))
            ->assertForbidden()
            ->assertJsonPath('code', 'account_disabled');
    }

    public function test_me_returns_401_without_a_token(): void
    {
        $this->getJson(route('api.v1.auth.me'))
            ->assertUnauthorized()
            ->assertJsonPath('code', 'unauthenticated');
    }

    public function test_logout_revokes_the_current_token(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('test')->plainTextToken;

        $this->withToken($token)->postJson(route('api.v1.auth.logout'))->assertNoContent();

        $this->assertCount(0, $user->fresh()->tokens);
    }

    public function test_admin_without_two_factor_cannot_bypass_it_through_the_api(): void
    {
        $admin = $this->staff(Company::factory()->create());

        $this->postJson(route('api.v1.auth.login'), ['email' => $admin->email, 'password' => 'password', 'device_name' => 'test'])
            ->assertForbidden()
            ->assertJsonPath('code', 'two_factor_setup_required');
    }

    public function test_admin_logs_in_with_a_valid_code_used_only_once(): void
    {
        $admin = $this->staff(Company::factory()->create());
        $admin->saveAppAuthenticationSecret('JBSWY3DPEHPK3PXP');
        $credentials = ['email' => $admin->email, 'password' => 'password', 'device_name' => 'test'];

        $this->postJson(route('api.v1.auth.login'), $credentials)
            ->assertUnprocessable()->assertJsonPath('code', 'two_factor_required');

        $credentials['two_factor_code'] = AppAuthentication::make()->getCurrentCode($admin);

        $this->postJson(route('api.v1.auth.login'), $credentials)->assertOk()->assertJsonStructure(['token']);
        $this->postJson(route('api.v1.auth.login'), $credentials)->assertUnprocessable()->assertJsonValidationErrors('two_factor_code');
    }
}
