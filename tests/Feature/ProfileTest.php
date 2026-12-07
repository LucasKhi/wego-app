<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use App\Support\AppRoutes;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_page_is_displayed(): void
    {
        $user = User::factory()->create(['role' => UserRole::USER]);

        $response = $this
            ->actingAs($user)
            ->get(AppRoutes::PROFILE_EDIT);

        $response->assertOk();
    }

    public function test_profile_information_can_be_updated(): void
    {
        $user = User::factory()->create(['role' => UserRole::USER]);

        $response = $this
            ->actingAs($user)
            ->patch(AppRoutes::PROFILE_UPDATE, [
                'name' => 'Usuário Atualizado',
                'email' => 'atualizado@wego.test',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(route(AppRoutes::NAME_PROFILE_EDIT));

        $user->refresh();

        $this->assertSame('Usuário Atualizado', $user->name);
        $this->assertSame('atualizado@wego.test', $user->email);
        $this->assertNull($user->email_verified_at);
    }

    public function test_email_verification_status_is_unchanged_when_the_email_address_is_unchanged(): void
    {
        $user = User::factory()->create(['role' => UserRole::USER]);

        $response = $this
            ->actingAs($user)
            ->patch(AppRoutes::PROFILE_UPDATE, [
                'name' => 'Usuário Atualizado',
                'email' => $user->email,
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(route(AppRoutes::NAME_PROFILE_EDIT));

        $this->assertNotNull($user->refresh()->email_verified_at);
    }

    public function test_user_can_delete_their_account(): void
    {
        $user = User::factory()->create(['role' => UserRole::USER]);

        $response = $this
            ->actingAs($user)
            ->delete(AppRoutes::PROFILE_DESTROY, [
                'password' => 'WeGo@2026!',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(AppRoutes::WELCOME);

        $this->assertGuest();
        $this->assertNull($user->fresh());
    }

    public function test_correct_password_must_be_provided_to_delete_account(): void
    {
        $user = User::factory()->create(['role' => UserRole::USER]);

        $response = $this
            ->actingAs($user)
            ->from(AppRoutes::PROFILE_EDIT)
            ->delete(AppRoutes::PROFILE_DESTROY, [
                'password' => 'SenhaIncorreta@1',
            ]);

        $response
            ->assertSessionHasErrors('password')
            ->assertRedirect(AppRoutes::PROFILE_EDIT);

        $this->assertNotNull($user->fresh());
    }
}
