<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('analysis_parameters', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name');
            $table->string('method');
            $table->string('unit', 40);
            $table->decimal('price', 12, 2)->default(0);
            $table->unsignedInteger('estimated_days')->default(3);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('lab_registrations', function (Blueprint $table) {
            $table->id();
            $table->string('registration_code', 40)->unique();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('student_name');
            $table->string('student_nim', 40);
            $table->string('prodi', 100)->default('Ilmu Tanah');
            $table->string('phone', 30)->nullable();
            $table->string('research_title');
            $table->string('supervisor_name');
            $table->string('sample_type', 100);
            $table->string('sample_origin');
            $table->unsignedInteger('sample_count')->default(1);
            $table->date('planned_start_date');
            $table->date('planned_end_date');
            $table->string('status', 40)->default('pending_plp');

            $table->foreignId('plp_approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('plp_approved_at')->nullable();
            $table->text('plp_note')->nullable();

            $table->foreignId('kps_approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('kps_approved_at')->nullable();
            $table->text('kps_note')->nullable();

            $table->foreignId('rejected_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('rejected_at')->nullable();
            $table->text('rejection_reason')->nullable();

            $table->timestamp('form_submitted_at')->nullable();
            $table->text('analysis_summary')->nullable();
            $table->string('certificate_number', 60)->nullable()->unique();
            $table->timestamp('analysis_completed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('analysis_form_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lab_registration_id')->constrained('lab_registrations')->cascadeOnDelete();
            $table->foreignId('analysis_parameter_id')->constrained('analysis_parameters')->restrictOnDelete();
            $table->string('sample_code', 60);
            $table->unsignedInteger('sample_quantity')->default(1);
            $table->decimal('unit_price', 12, 2)->default(0);
            $table->decimal('subtotal', 14, 2)->default(0);
            $table->string('result_value')->nullable();
            $table->string('result_unit', 40)->nullable();
            $table->string('result_interpretation', 100)->nullable();
            $table->foreignId('tested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('tested_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('chemicals', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('name');
            $table->string('formula', 80)->nullable();
            $table->string('category', 80);
            $table->decimal('stock_qty', 12, 2)->default(0);
            $table->decimal('min_stock', 12, 2)->default(10);
            $table->string('unit', 30);
            $table->decimal('unit_price', 14, 2)->default(0);
            $table->string('storage_location')->nullable();
            $table->date('expired_at')->nullable();
            $table->string('supplier')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('chemical_stock_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('chemical_id')->constrained('chemicals')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('type', 20);
            $table->decimal('quantity', 12, 2);
            $table->decimal('stock_before', 12, 2);
            $table->decimal('stock_after', 12, 2);
            $table->string('reference')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('lab_logbooks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lab_registration_id')->constrained('lab_registrations')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->date('log_date');
            $table->time('check_in_time');
            $table->time('check_out_time')->nullable();
            $table->text('activity');
            $table->text('equipment_used')->nullable();
            $table->text('chemicals_used')->nullable();
            $table->foreignId('chemical_id')->nullable()->constrained('chemicals')->nullOnDelete();
            $table->decimal('chemical_qty_used', 10, 2)->nullable();
            $table->string('lab_condition', 100)->default('Bersih & Rapi');
            $table->foreignId('plp_verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('plp_verified_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->string('invoice_number', 50)->unique();
            $table->foreignId('lab_registration_id')->constrained('lab_registrations')->cascadeOnDelete();
            $table->foreignId('issued_by')->constrained('users')->cascadeOnDelete();
            $table->date('issued_at');
            $table->date('due_date');
            $table->decimal('analysis_fee', 14, 2)->default(0);
            $table->decimal('chemical_fee', 14, 2)->default(0);
            $table->decimal('equipment_fee', 14, 2)->default(0);
            $table->decimal('discount', 14, 2)->default(0);
            $table->decimal('total_amount', 14, 2)->default(0);
            $table->string('status', 20)->default('unpaid');
            $table->decimal('paid_amount', 14, 2)->default(0);
            $table->timestamp('paid_at')->nullable();
            $table->string('payment_method', 60)->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('equipment_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lab_registration_id')->constrained('lab_registrations')->cascadeOnDelete();
            $table->foreignId('submitted_by')->constrained('users')->cascadeOnDelete();
            $table->timestamp('submitted_at');
            $table->string('equipment_name');
            $table->string('equipment_code', 60)->nullable();
            $table->unsignedInteger('quantity')->default(1);
            $table->string('condition_before', 40)->default('baik');
            $table->string('condition_after', 40)->default('baik');
            $table->text('condition_notes')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->string('verification_status', 30)->default('pending');
            $table->timestamps();
        });

        Schema::create('clearance_forms', function (Blueprint $table) {
            $table->id();
            $table->string('clearance_number', 50)->unique();
            $table->foreignId('lab_registration_id')->unique()->constrained('lab_registrations')->cascadeOnDelete();
            $table->timestamp('requested_at');

            $table->foreignId('plp_signed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('plp_signed_at')->nullable();
            $table->string('plp_paraf_code', 60)->nullable();
            $table->text('plp_note')->nullable();

            $table->foreignId('bendahara_signed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('bendahara_signed_at')->nullable();
            $table->string('bendahara_paraf_code', 60)->nullable();
            $table->text('bendahara_note')->nullable();

            $table->foreignId('kps_signed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('kps_signed_at')->nullable();
            $table->string('kps_paraf_code', 60)->nullable();
            $table->text('kps_note')->nullable();

            $table->string('status', 30)->default('pending');
            $table->timestamps();
        });

        Schema::create('user_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('category', 40)->default('catatan');
            $table->string('title');
            $table->text('content');
            $table->string('priority', 20)->default('normal');
            $table->boolean('is_pinned')->default(false);
            $table->string('related_module', 60)->nullable();
            $table->unsignedBigInteger('related_id')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_notes');
        Schema::dropIfExists('clearance_forms');
        Schema::dropIfExists('equipment_reports');
        Schema::dropIfExists('invoices');
        Schema::dropIfExists('lab_logbooks');
        Schema::dropIfExists('chemical_stock_logs');
        Schema::dropIfExists('chemicals');
        Schema::dropIfExists('analysis_form_items');
        Schema::dropIfExists('lab_registrations');
        Schema::dropIfExists('analysis_parameters');
    }
};
