<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', fn (Blueprint $t) => $t->date('joined_at')->nullable());
        Schema::table('properties', function (Blueprint $t) {
            $t->string('approval_status')->default('approved')->index();
            $t->text('approval_note')->nullable();
            $t->timestamp('reviewed_at')->nullable();
        });
        Schema::create('agent_revenues', function (Blueprint $t) {
            $t->id();
            $t->foreignId('agent_id')->constrained('users')->restrictOnDelete();
            $t->string('status')->default('proses')->index();
            $t->string('transaction_type');
            $t->string('property_type');
            $t->string('address');
            $t->decimal('deal_price', 16, 2);
            $t->date('contract_date')->nullable();
            $t->unsignedInteger('rental_months')->nullable();
            $t->decimal('fee_percent', 5, 2)->default(0);
            $t->decimal('fee_amount', 16, 2)->default(0);
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('agent_revenues');
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn('joined_at'));
        Schema::table(
            'properties',
            fn (Blueprint $t) => $t->dropColumn(['approval_status', 'approval_note', 'reviewed_at']),
        );
    }
};
