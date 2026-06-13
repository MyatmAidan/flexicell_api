<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'role_id' => $this->role_id,
            'role_name' => $this->assignedRole?->name,
            'role_code' => $this->assignedRole?->code ?? $this->role,
            'name' => $this->name,
            'username' => $this->username,
            'email' => $this->email,
            'phone' => $this->phone,
            'address' => $this->address,
            'nrc' => $this->nrc,
            'profile_photo' => $this->profile_photo
                ? asset('storage/' . $this->profile_photo)
                : null,
            'status' => $this->status,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
            'roles' => RoleResource::collection($this->whenLoaded('roles')),
            'permissions' => PermissionResource::collection($this->getEffectivePermissions()),
            'customer' => CustomerResource::make($this->whenLoaded('customerProfile')),
        ];
    }
}
