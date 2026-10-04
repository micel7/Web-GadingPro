<?php

namespace App\Policies;

use App\Models\Property;
use App\Models\User;

class PropertyPolicy
{
    public function create(User $user): bool
    {
        return in_array($user->role, ['admin', 'agent'], true);
    }

    public function update(User $user, Property $property): bool
    {
        return $user->role === 'admin' || ($user->role === 'agent' && $property->agent_id === $user->id);
    }

    public function delete(User $user, Property $property): bool
    {
        return $this->update($user, $property);
    }
}
