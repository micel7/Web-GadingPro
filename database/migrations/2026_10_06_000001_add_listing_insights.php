<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('properties', function (Blueprint $t) {
            $t->string('recommendation_category')->nullable()->index();
            $t->string('land_dimensions')->nullable();
            $t->string('facing')->nullable();
            $t->string('surroundings')->nullable();
        });
        Schema::create('property_views', function (Blueprint $t) {
            $t->id();
            $t->foreignId('property_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->timestamp('viewed_at')->index();
            $t->index(['property_id', 'user_id', 'viewed_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('property_views');
        Schema::table(
            'properties',
            fn (Blueprint $t) => $t->dropColumn([
                'recommendation_category',
                'land_dimensions',
                'facing',
                'surroundings',
            ]),
        );
    }
};
