<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('communications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained('clients')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('channel', 30)->index(); // call, sms, whatsapp, email, meeting, visit
            $table->string('direction', 20)->default('outbound'); // outbound, inbound
            $table->text('summary');
            $table->string('outcome', 50)->nullable()->index();
            $table->unsignedTinyInteger('response_rating')->nullable()->index(); // 0-9
            $table->unsignedInteger('duration_seconds')->nullable();
            $table->timestamp('communicated_at')->index();
            $table->timestamps();
        });

        Schema::create('follow_ups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained('clients')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('communication_id')->nullable()->constrained('communications')->nullOnDelete();
            $table->unsignedBigInteger('campaign_id')->nullable()->index();
            $table->timestamp('due_at')->index();
            $table->string('channel', 30)->default('call'); // call, whatsapp, sms, email, meeting, visit
            $table->string('purpose');
            $table->string('status', 30)->default('pending')->index(); // pending, done, missed, rescheduled
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('reminded_at')->nullable();
            $table->text('remarks')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('follow_ups');
        Schema::dropIfExists('communications');
    }
};
