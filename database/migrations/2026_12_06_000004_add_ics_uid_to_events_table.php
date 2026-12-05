<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->string('ics_uid')->nullable()->after('calendar_id');
            $table->index(['calendar_id', 'ics_uid']);
        });
    }

    public function down(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->dropIndex(['calendar_id', 'ics_uid']);
            $table->dropColumn('ics_uid');
        });
    }
};
