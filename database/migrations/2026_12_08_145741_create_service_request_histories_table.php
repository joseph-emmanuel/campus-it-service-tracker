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
        Schema::create('service_request_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_request_id')->index()->constrained();
            $table->foreignId('changed_by_id')->constrained('users');
            $table->string('previous_state')->nullable();
            $table->string('new_state');
            $table->text('note')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('service_request_histories');
    }
};
