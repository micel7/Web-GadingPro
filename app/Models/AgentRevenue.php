<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AgentRevenue extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'contract_date' => 'date',
            'deal_price' => 'decimal:2',
            'fee_percent' => 'decimal:2',
            'fee_amount' => 'decimal:2',
        ];
    }

    public function agent()
    {
        return $this->belongsTo(User::class, 'agent_id');
    }
}
