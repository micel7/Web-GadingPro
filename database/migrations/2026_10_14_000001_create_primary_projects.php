<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('primary_projects', function (Blueprint $t) {
            $t->id();
            $t->string('slug')->unique();
            $t->string('title');
            $t->string('developer')->nullable();
            $t->string('property_type');
            $t->text('description');
            $t->string('address');
            $t->string('province');
            $t->string('city');
            $t->string('area');
            $t->decimal('starting_price', 16, 2);
            $t->string('contact_phone')->nullable();
            $t->json('images')->nullable();
            $t->string('status')->default('draft')->index();
            $t->timestamps();
            $t->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('primary_projects');
    }
};
