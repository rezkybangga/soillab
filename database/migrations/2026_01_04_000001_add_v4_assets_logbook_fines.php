<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lab_equipments', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('name');
            $table->string('category', 80);
            $table->unsignedInteger('quantity')->default(1);
            $table->unsignedInteger('available_qty')->default(1);
            $table->string('condition', 30)->default('baik');
            $table->string('location', 150)->nullable();
            $table->decimal('replacement_cost', 14, 2)->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::table('lab_logbooks', function (Blueprint $table) {
            $table->foreignId('lab_equipment_id')->nullable()->after('activity')->constrained('lab_equipments')->nullOnDelete();
            $table->string('equipment_condition', 30)->default('baik')->after('equipment_used');
        });

        Schema::create('logbook_extra_chemicals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lab_logbook_id')->constrained('lab_logbooks')->cascadeOnDelete();
            $table->foreignId('lab_registration_id')->constrained('lab_registrations')->cascadeOnDelete();
            $table->foreignId('chemical_id')->constrained('chemicals')->restrictOnDelete();
            $table->decimal('quantity', 12, 2)->default(0);
            $table->string('unit', 30);
            $table->decimal('unit_price', 14, 2)->default(0);
            $table->decimal('subtotal', 14, 2)->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('equipment_fines', function (Blueprint $table) {
            $table->id();
            $table->string('fine_code', 50)->unique();
            $table->foreignId('lab_registration_id')->constrained('lab_registrations')->cascadeOnDelete();
            $table->foreignId('lab_equipment_id')->nullable()->constrained('lab_equipments')->nullOnDelete();
            $table->string('equipment_name');
            $table->string('damage_level', 30)->default('rusak_ringan');
            $table->text('description');
            $table->decimal('amount', 14, 2)->default(0);
            $table->string('status', 20)->default('unpaid');
            $table->foreignId('issued_by')->constrained('users')->cascadeOnDelete();
            $table->timestamp('issued_at');
            $table->timestamp('paid_at')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('payment_method', 60)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::table('invoices', function (Blueprint $table) {
            $table->decimal('extra_chemical_fee', 14, 2)->default(0)->after('chemical_fee');
            $table->decimal('fine_fee', 14, 2)->default(0)->after('equipment_fee');
        });
    }

    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->dropColumn(['extra_chemical_fee', 'fine_fee']);
        });

        Schema::dropIfExists('equipment_fines');
        Schema::dropIfExists('logbook_extra_chemicals');

        Schema::table('lab_logbooks', function (Blueprint $table) {
            $table->dropForeign(['lab_equipment_id']);
            $table->dropColumn(['lab_equipment_id', 'equipment_condition']);
        });

        Schema::dropIfExists('lab_equipments');
    }
};
