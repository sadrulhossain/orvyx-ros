<?php

use App\Models\User;
use Illuminate\Support\Facades\DB;

it('changes the password only with the right current one and ends the browser sessions', function (): void {
    $user = User::factory()->create(['password' => 'old-password-123']);
    DB::table('sessions')->insert(['id' => 'abc', 'user_id' => $user->id, 'payload' => '', 'last_activity' => time()]);
    $new = ['current_password' => 'old-password-123', 'password' => 'new-password-4567', 'password_confirmation' => 'new-password-4567'];

    $this->actingAs($user, 'api')->patchJson('/api/v1/me', [...$new, 'current_password' => 'wrong'])
        ->assertUnprocessable()->assertJsonPath('error.code', 'validation_failed')->assertJsonStructure(['error' => ['details' => ['current_password']]]);
    expect(DB::table('sessions')->where('user_id', $user->id)->count())->toBe(1);

    $this->actingAs($user, 'api')->patchJson('/api/v1/me', $new)->assertOk();

    expect(password_verify('new-password-4567', (string) $user->fresh()?->password))->toBeTrue()
        ->and(DB::table('sessions')->where('user_id', $user->id)->count())->toBe(0);
});

it('refuses the same password and a short one', function (): void {
    $user = User::factory()->create(['password' => 'old-password-123']);

    $this->actingAs($user, 'api')->patchJson('/api/v1/me', ['current_password' => 'old-password-123', 'password' => 'old-password-123', 'password_confirmation' => 'old-password-123'])
        ->assertUnprocessable()->assertJsonPath('error.code', 'validation_failed')->assertJsonStructure(['error' => ['details' => ['password']]]);
    $this->actingAs($user, 'api')->patchJson('/api/v1/me', ['current_password' => 'old-password-123', 'password' => 'short', 'password_confirmation' => 'short'])
        ->assertUnprocessable()->assertJsonPath('error.code', 'validation_failed')->assertJsonStructure(['error' => ['details' => ['password']]]);
});
