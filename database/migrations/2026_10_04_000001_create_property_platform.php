<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->string('role')->default('customer')->index();
            $t->string('phone')->nullable();
            $t->string('position')->nullable();
            $t->text('bio')->nullable();
            $t->string('photo')->nullable();
        });
        Schema::create('properties', function (Blueprint $t) {
            $t->id();
            $t->foreignId('agent_id')->constrained('users')->restrictOnDelete();
            $t->string('listing_code')->unique();
            $t->string('slug')->unique();
            $t->string('title');
            $t->text('description');
            $t->string('transaction_type')->index();
            $t->string('property_type')->index();
            $t->decimal('price', 16, 2)->index();
            $t->string('address');
            $t->string('area')->index();
            $t->string('city')->default('Surabaya');
            $t->string('province')->default('Jawa Timur');
            $t->string('postal_code')->nullable();
            foreach (['bedrooms', 'bathrooms', 'floors', 'garage', 'carport'] as $field) {
                $t->unsignedSmallInteger($field)->default(0);
            }
            $t->decimal('land_area', 10, 2)->default(0);
            $t->decimal('building_area', 10, 2)->default(0);
            $t->unsignedInteger('electricity')->default(2200);
            $t->string('certificate');
            $t->string('furnishing');
            $t->string('status')->default('draft')->index();
            $t->boolean('is_featured')->default(false);
            $t->timestamp('published_at')->nullable();
            $t->timestamps();
            $t->index(['status', 'transaction_type']);
        });
        Schema::create('property_images', function (Blueprint $t) {
            $t->id();
            $t->foreignId('property_id')->constrained()->cascadeOnDelete();
            $t->string('path');
            $t->boolean('is_cover')->default(false);
            $t->unsignedInteger('sort_order')->default(0);
            $t->timestamps();
        });
        Schema::create('facilities', function (Blueprint $t) {
            $t->id();
            $t->string('name')->unique();
            $t->timestamps();
        });
        Schema::create('property_facilities', function (Blueprint $t) {
            $t->foreignId('property_id')->constrained()->cascadeOnDelete();
            $t->foreignId('facility_id')->constrained()->cascadeOnDelete();
            $t->primary(['property_id', 'facility_id']);
        });
        Schema::create('favorites', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('property_id')->constrained()->cascadeOnDelete();
            $t->timestamp('created_at')->useCurrent();
            $t->unique(['user_id', 'property_id']);
        });
    }

    public function down(): void
    {
        foreach (
            ['favorites', 'property_facilities', 'facilities', 'property_images', 'properties'] as $table
        ) {
            Schema::dropIfExists($table);
        }
        Schema::table(
            'users',
            fn (Blueprint $t) => $t->dropColumn(['role', 'phone', 'position', 'bio', 'photo']),
        );
    }
};
