<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('campaigns', function (Blueprint $table) {
            $table->string('delivery_mode', 25)->default('api')->after('channel')->index(); // api, user_phone
            $table->string('sender_scope', 25)->default('all')->after('delivery_mode'); // all, assigned_only
            $table->timestamp('pending_phone_batch_at')->nullable()->after('next_run_at');
        });
    }

    public function down(): void
    {
        Schema::table('campaigns', function (Blueprint $table) {
            $table->dropColumn(['delivery_mode', 'sender_scope', 'pending_phone_batch_at']);
        });
    }
};
