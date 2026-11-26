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
        Schema::table('conversations', function (Blueprint $table) {
            $table->string('client_name')->nullable()->after('sender_psid')->index();
            $table->string('client_username')->nullable()->after('client_name')->index();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('conversations', function (Blueprint $table) {
            $table->dropIndex(['client_name']);
            $table->dropIndex(['client_username']);
            $table->dropColumn(['client_name', 'client_username']);
        });
    }
};
