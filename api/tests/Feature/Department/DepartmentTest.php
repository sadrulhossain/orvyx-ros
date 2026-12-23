<?php

use App\Models\AuditLog;
use App\Models\Department;
use Database\Seeders\DepartmentModuleSeeder;
use Illuminate\Support\Facades\DB;

it('requires authentication', function () {
    $this->getJson('/api/v1/departments')->assertUnauthorized();
    $this->postJson('/api/v1/departments', [])->assertUnauthorized();
});

it('forbids a user without permission', function () {
    actingAsRole('nobody');
    $item = Department::create(['name' => 'A']);

    $this->getJson('/api/v1/departments')->assertForbidden();
    $this->getJson("/api/v1/departments/{$item->id}")->assertForbidden();
    $this->postJson('/api/v1/departments', ['name' => 'B'])->assertForbidden();
    $this->patchJson("/api/v1/departments/{$item->id}", ['name' => 'B'])->assertForbidden();
    $this->deleteJson("/api/v1/departments/{$item->id}")->assertForbidden();
});

it('creates, shows, updates and deletes, and audits each change', function () {
    actingAsRole('manager', ['departments.view', 'departments.create', 'departments.update', 'departments.delete']);

    $id = $this->postJson('/api/v1/departments', ['name' => 'First'])->assertSuccessful()->assertJsonPath('data.name', 'First')->json('data.id');
    $this->getJson('/api/v1/departments')->assertOk()->assertJsonCount(1, 'data');
    $this->getJson("/api/v1/departments/{$id}")->assertOk();
    $this->patchJson("/api/v1/departments/{$id}", ['name' => 'Second'])->assertOk()->assertJsonPath('data.name', 'Second');
    $this->deleteJson("/api/v1/departments/{$id}")->assertNoContent();

    expect(AuditLog::where('auditable_type', 'Department')->orderBy('id')->pluck('event')->all())->toBe(['created', 'updated', 'deleted']);
});

it('rejects invalid input with the field keys', function () {
    actingAsRole('manager', ['departments.create']);

    $this->postJson('/api/v1/departments', ['name' => ''])->assertUnprocessable()->assertJsonStructure(['error' => ['details' => ['name']]]);
});

it('gives everyone their own choices, and keeps one that is in use', function () {
    $item = Department::create(['name' => 'Sewing']);
    $user = actingAsRole('manager', ['departments.delete']);
    $user->update(['department_id' => $item->id]);

    $this->getJson('/api/v1/departments/options')->assertForbidden();
    $this->getJson('/api/v1/me')->assertOk()->assertJsonPath('data.department_options.0.name', 'Sewing');
    $this->deleteJson("/api/v1/departments/{$item->id}")->assertStatus(409);
});

it('seeds its menu entry idempotently', function () {
    $this->seed(DepartmentModuleSeeder::class);
    $this->seed(DepartmentModuleSeeder::class);

    expect(DB::table('menus')->where('permission_name', 'departments.view')->count())->toBe(1);
});
