<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('policies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete(); // the agent
            $table->unsignedBigInteger('yasmina_id')->nullable()->unique();
            $table->string('insurance_provider');
            $table->decimal('price', 10, 2)->nullable();
            $table->string('status')->default('awaiting_payment')->index();

            // customer
            $table->string('customer_name');
            $table->string('customer_name_ar');
            $table->string('customer_email');
            $table->string('customer_phone');
            $table->date('customer_birthdate');
            $table->string('customer_nationality', 2);
            $table->string('customer_national_id')->index();

            // property
            $table->decimal('property_cost', 12, 2)->nullable();
            $table->decimal('contents_cost', 12, 2)->nullable();
            $table->string('building_type');
            $table->unsignedInteger('building_age');
            $table->unsignedInteger('apartment_size');
            $table->json('address');
            $table->date('start_date');

            // links from Yasmina
            $table->string('payment_url')->nullable();
            $table->string('policy_document_url')->nullable();
            $table->string('invoice_url')->nullable();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('policies');
    }
};
