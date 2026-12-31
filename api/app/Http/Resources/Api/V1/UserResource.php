<?php

namespace App\Http\Resources\Api\V1;

use App\Enums\UserState;
use App\Models\User;
use App\Services\MediaService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin User */
class UserResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            // The superadmin role is not assignable here, so it is left out of the editable list.
            'roles' => $this->roles->pluck('name')->reject(fn ($n) => $n === config('access.superadmin_role'))->values(),
            'is_superadmin' => $this->isSuperadmin(),
            'is_station' => (bool) $this->is_station,
            'phone' => $this->phone,
            'employee_code' => $this->employee_code,
            'designation_id' => $this->designation_id,
            'designation' => $this->designation?->name,
            'department_id' => $this->department_id,
            'department' => $this->department?->name,
            'address' => $this->address,
            'image' => app(MediaService::class)->describe($this->image),
            'has_pin' => $this->stationPin()->exists(),
            'status' => $this->isSuspended() ? UserState::Suspended->value : UserState::Active->value,
            'suspended_at' => $this->suspended_at,
            'created_at' => $this->created_at,
        ];
    }
}
