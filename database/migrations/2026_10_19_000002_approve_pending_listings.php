<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('properties')->where('approval_status', 'pending')->update([
            'approval_status' => 'approved',
            'approval_note' => null,
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        // Existing approval decisions cannot safely be reconstructed.
    }
};
