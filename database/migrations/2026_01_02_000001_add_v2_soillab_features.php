<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('university', 150)->default('Universitas Jember')->after('prodi');
            $table->string('approval_status', 20)->default('approved')->after('is_active');
            $table->foreignId('approved_by')->nullable()->after('approval_status')->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable()->after('approved_by');
        });

        Schema::table('lab_registrations', function (Blueprint $table) {
            $table->string('university', 150)->default('Universitas Jember')->after('prodi');
        });

        Schema::create('analysis_chemical_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lab_registration_id')->constrained('lab_registrations')->cascadeOnDelete();
            $table->foreignId('chemical_id')->constrained('chemicals')->restrictOnDelete();
            $table->decimal('quantity', 12, 2)->default(0);
            $table->string('unit', 30);
            $table->decimal('unit_price', 14, 2)->default(0);
            $table->decimal('subtotal', 14, 2)->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('analysis_chemical_items');

        Schema::table('lab_registrations', function (Blueprint $table) {
            $table->dropColumn('university');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['approved_by']);
            $table->dropColumn(['university', 'approval_status', 'approved_by', 'approved_at']);
        });
    }
};
