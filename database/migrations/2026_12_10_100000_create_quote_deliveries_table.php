<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** How a paid quote reaches the customer: collection, or delivery to a pin on the map. Given after payment. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('quote_deliveries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quote_id')->unique()->constrained('commerce_quotes')->cascadeOnDelete();
            $table->string('fulfilment', 20); // collect | delivery
            $table->string('place')->nullable(); // the map's name for the pin
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->string('address_details', 500)->nullable(); // gate, building, landmark
            $table->string('contact_phone', 20);
            $table->date('preferred_date')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quote_deliveries');
    }
};
