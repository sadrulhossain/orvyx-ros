<?php

use App\Models\Department;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Laravel\Passport\Passport;

beforeEach(function (): void {
    Storage::fake('uploads');
    Queue::fake();
});

$details = ['phone' => '01711000000', 'employee_code' => 'E-100', 'address' => 'Gazipur'];

it('lets an authorised user change every detail and the photo of another user', function () use ($details): void {
    actingAsRole('manager', ['users.update']);
    $target = User::factory()->create();

    $this->patchJson("/api/v1/users/{$target->id}", ['name' => 'New Name', 'email' => 'new@example.test', ...$details])
        ->assertOk()->assertJsonPath('data.employee_code', 'E-100');

    $this->post("/api/v1/users/{$target->id}/image", ['image' => UploadedFile::fake()->image('p.png', 200, 200)], ['Accept' => 'application/json'])
        ->assertOk()->assertJsonPath('data.image.url', fn ($url) => is_string($url) && $url !== '');
    expect($target->fresh()?->image)->not->toBeNull();

    $this->deleteJson("/api/v1/users/{$target->id}/image")->assertOk()->assertJsonPath('data.image', null);
});

it('refuses details and photos from someone who may not edit users', function () use ($details): void {
    actingAsRole('viewer', ['users.view']);
    $target = User::factory()->create();

    $this->patchJson("/api/v1/users/{$target->id}", $details)->assertForbidden();
    $this->post("/api/v1/users/{$target->id}/image", ['image' => UploadedFile::fake()->image('p.png')], ['Accept' => 'application/json'])->assertForbidden();
});

it('keeps employee codes unique', function (): void {
    actingAsRole('manager', ['users.update']);
    User::factory()->create(['employee_code' => 'E-1']);
    $target = User::factory()->create();

    $this->patchJson("/api/v1/users/{$target->id}", ['employee_code' => 'E-1'])->assertUnprocessable();
});

it('lets a user change their own details and photo, and the email with the password', function () use ($details): void {
    $user = User::factory()->create(['password' => 'old-password-123']);
    Passport::actingAs($user, [], 'api');

    $sewing = Department::query()->firstOrCreate(['name' => 'Sewing']);
    $this->patchJson('/api/v1/me', [...$details, 'department_id' => $sewing->id])->assertOk()->assertJsonPath('data.department', 'Sewing');
    $this->patchJson('/api/v1/me', ['department_id' => 999999])->assertUnprocessable();
    $this->patchJson('/api/v1/me', ['email' => 'mine@example.test'])->assertUnprocessable();
    $this->patchJson('/api/v1/me', ['email' => 'mine@example.test', 'current_password' => 'old-password-123'])->assertOk()->assertJsonPath('data.email', 'mine@example.test');

    $this->post('/api/v1/me/image', ['image' => UploadedFile::fake()->image('me.jpg')], ['Accept' => 'application/json'])->assertOk();
    expect($user->fresh()?->image)->not->toBeNull();
    $this->post('/api/v1/me/image', ['image' => UploadedFile::fake()->create('x.pdf', 10, 'application/pdf')], ['Accept' => 'application/json'])->assertUnprocessable();
    $this->deleteJson('/api/v1/me/image')->assertOk();
    expect($user->fresh()?->image)->toBeNull();
});
