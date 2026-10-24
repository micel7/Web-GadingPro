<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('property_views', function (Blueprint $table) {
            $table->timestamp('agent_read_at')->nullable()->index();
        });
        // Keep past visits in the inbox without notifying agents about historical traffic.
        DB::table('property_views')->update(['agent_read_at' => DB::raw('viewed_at')]);
    }

    public function down(): void
    {
        Schema::table('property_views', function (Blueprint $table) {
            $table->dropIndex(['agent_read_at']);
            $table->dropColumn('agent_read_at');
        });
    }
};
