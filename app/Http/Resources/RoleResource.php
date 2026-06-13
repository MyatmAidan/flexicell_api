<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RoleResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'code' => $this->code ?? null,
            'guard_name' => $this->guard_name,
            'users_count' => $this->when(isset($this->users_count), $this->users_count),
            'permissions' => PermissionResource::collection($this->whenLoaded('permissions')),
            'grouped_permissions' => $this->when(
                isset($this->grouped_permissions),
                $this->grouped_permissions
            ),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
