<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->string('reference_code', 12)->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('space_id')->constrained()->restrictOnDelete();
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->unsignedInteger('total_amount_cents');
            $table->string('status')->default('confirmed');
            $table->dateTime('cancelled_at')->nullable();
            $table->timestamps();

            // Serves the overlap check: space_id = ? AND status = ? AND starts_at < ? AND ends_at > ?
            $table->index(['space_id', 'status', 'starts_at', 'ends_at']);
            // Serves "my bookings" ordered by start time.
            $table->index(['user_id', 'starts_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};
