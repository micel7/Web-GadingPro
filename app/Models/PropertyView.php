<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PropertyView extends Model
{
    public $timestamps = false;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['viewed_at' => 'datetime', 'agent_read_at' => 'datetime'];
    }

    public function scopeForAgent($query, int $agentId)
    {
        return $query->whereHas('property', fn ($property) => $property->where('agent_id', $agentId))
            ->whereHas('customer', fn ($customer) => $customer->whereIn('role', ['customer', 'external_agent']));
    }

    public function property()
    {
        return $this->belongsTo(Property::class);
    }

    public function customer()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
