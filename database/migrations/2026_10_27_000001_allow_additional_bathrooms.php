<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('properties', function (Blueprint $table) {
            $table->string('bathrooms', 7)->default('0')->change();
        });
    }

    public function down(): void
    {
        // Keep text values intact: converting 2+1 back to an integer would lose data.
    }
};
