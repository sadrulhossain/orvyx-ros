<?php

use App\Models\AuditLog;
use App\Models\Designation;
use Database\Seeders\DesignationModuleSeeder;
use Illuminate\Support\Facades\DB;

it('requires authentication', function () {
    $this->getJson('/api/v1/designations')->assertUnauthorized();
    $this->postJson('/api/v1/designations', [])->assertUnauthorized();
});

it('forbids a user without permission', function () {
    actingAsRole('nobody');
    $item = Designation::create(['name' => 'A']);

    $this->getJson('/api/v1/designations')->assertForbidden();
    $this->getJson("/api/v1/designations/{$item->id}")->assertForbidden();
    $this->postJson('/api/v1/designations', ['name' => 'B'])->assertForbidden();
    $this->patchJson("/api/v1/designations/{$item->id}", ['name' => 'B'])->assertForbidden();
    $this->deleteJson("/api/v1/designations/{$item->id}")->assertForbidden();
});

it('creates, shows, updates and deletes, and audits each change', function () {
    actingAsRole('manager', ['designations.view', 'designations.create', 'designations.update', 'designations.delete']);

    $id = $this->postJson('/api/v1/designations', ['name' => 'First'])->assertSuccessful()->assertJsonPath('data.name', 'First')->json('data.id');
    $this->getJson('/api/v1/designations')->assertOk()->assertJsonCount(1, 'data');
    $this->getJson("/api/v1/designations/{$id}")->assertOk();
    $this->patchJson("/api/v1/designations/{$id}", ['name' => 'Second'])->assertOk()->assertJsonPath('data.name', 'Second');
    $this->deleteJson("/api/v1/designations/{$id}")->assertNoContent();

    expect(AuditLog::where('auditable_type', 'Designation')->orderBy('id')->pluck('event')->all())->toBe(['created', 'updated', 'deleted']);
});

it('rejects invalid input with the field keys', function () {
    actingAsRole('manager', ['designations.create']);

    $this->postJson('/api/v1/designations', ['name' => ''])->assertUnprocessable()->assertJsonStructure(['error' => ['details' => ['name']]]);
});

it('seeds its menu entry idempotently', function () {
    $this->seed(DesignationModuleSeeder::class);
    $this->seed(DesignationModuleSeeder::class);

    expect(DB::table('menus')->where('permission_name', 'designations.view')->count())->toBe(1);
});
