<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('calendars', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_id')->constrained('users')->cascadeOnDelete();
            $table->string('name');
            $table->string('color', 7);
            $table->string('description', 500)->nullable();
            $table->string('ics_token', 64)->unique();
            $table->timestamps();
        });

        Schema::create('calendar_user', function (Blueprint $table) {
            $table->foreignId('calendar_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('role', 10);
            $table->string('status', 10)->default('pending');
            $table->string('color', 7)->nullable();
            $table->boolean('visible')->default(true);
            $table->foreignId('invited_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->primary(['calendar_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('calendar_user');
        Schema::dropIfExists('calendars');
    }
};
