<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('color', 7)->nullable()->after('accent');
        });

        Schema::table('calendars', function (Blueprint $table) {
            $table->boolean('member_colors')->default(true)->after('color');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('color');
        });

        Schema::table('calendars', function (Blueprint $table) {
            $table->dropColumn('member_colors');
        });
    }
};
