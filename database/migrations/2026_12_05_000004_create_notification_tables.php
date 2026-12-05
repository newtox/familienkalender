<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('push_subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('endpoint_hash', 64)->unique();
            $table->text('endpoint');
            $table->string('public_key');
            $table->string('auth_token');
            $table->string('content_encoding', 20)->default('aes128gcm');
            $table->string('user_agent', 500)->nullable();
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->boolean('notify_invitations')->default(true)->after('accent');
        });

        Schema::table('calendar_user', function (Blueprint $table) {
            $table->unsignedInteger('remind_minutes')->nullable()->after('visible');
            $table->boolean('notify_created')->default(true)->after('remind_minutes');
            $table->boolean('notify_updated')->default(true)->after('notify_created');
            $table->boolean('notify_deleted')->default(true)->after('notify_updated');
        });

        Schema::create('event_reminders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('minutes')->nullable();
            $table->timestamps();
            $table->unique(['event_id', 'user_id']);
        });

        Schema::create('sent_reminders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->dateTime('occurrence_start');
            $table->timestamp('created_at')->nullable();
            $table->unique(['event_id', 'user_id', 'occurrence_start']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sent_reminders');
        Schema::dropIfExists('event_reminders');
        Schema::dropIfExists('push_subscriptions');

        Schema::table('calendar_user', function (Blueprint $table) {
            $table->dropColumn(['remind_minutes', 'notify_created', 'notify_updated', 'notify_deleted']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('notify_invitations');
        });
    }
};
