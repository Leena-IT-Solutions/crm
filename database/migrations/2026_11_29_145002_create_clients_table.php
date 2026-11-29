<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clients', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('company')->nullable();
            $table->string('mobile', 20)->unique();
            $table->string('alt_mobile', 20)->nullable()->index();
            $table->string('whatsapp_number', 20)->nullable()->index();
            $table->string('email')->nullable()->index();
            $table->text('address')->nullable();
            $table->string('city', 100)->nullable()->index();
            $table->string('state', 100)->nullable();
            $table->string('pincode', 15)->nullable();

            $table->foreignId('source_id')->nullable()->constrained('client_sources')->nullOnDelete();
            $table->foreignId('status_id')->nullable()->constrained('client_statuses')->nullOnDelete();
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();

            // 0-9 Response/Interest & Conversion Rating
            $table->unsignedTinyInteger('interest_rating')->default(0)->index();
            $table->boolean('interest_rating_manual')->default(false);
            $table->unsignedTinyInteger('conversion_score')->default(0)->index();
            $table->unsignedTinyInteger('conversion_probability')->default(0);
            $table->boolean('conversion_manual')->default(false);

            // Auto-segmentation suggestion
            $table->foreignId('suggested_status_id')->nullable()->constrained('client_statuses')->nullOnDelete();
            $table->string('suggested_reason')->nullable();

            $table->decimal('deal_value', 12, 2)->default(0);
            $table->boolean('do_not_contact')->default(false);

            $table->timestamp('last_contacted_at')->nullable()->index();
            $table->timestamp('next_follow_up_at')->nullable()->index();
            $table->timestamp('converted_at')->nullable()->index();

            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('client_category', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained('clients')->cascadeOnDelete();
            $table->foreignId('client_category_id')->constrained('client_categories')->cascadeOnDelete();
            $table->boolean('is_primary')->default(false);
            $table->timestamps();

            $table->unique(['client_id', 'client_category_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('client_category');
        Schema::dropIfExists('clients');
    }
};
