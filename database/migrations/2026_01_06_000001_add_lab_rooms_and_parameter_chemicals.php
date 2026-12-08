<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lab_rooms', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name', 150);
            $table->unsignedInteger('capacity')->default(10);
            $table->string('location', 150)->nullable();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::table('lab_registrations', function (Blueprint $table) {
            $table->foreignId('lab_room_id')
                ->nullable()
                ->after('sample_count')
                ->constrained('lab_rooms')
                ->nullOnDelete();
        });

        Schema::create('analysis_parameter_chemicals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('analysis_parameter_id')
                ->constrained('analysis_parameters')
                ->cascadeOnDelete();
            $table->foreignId('chemical_id')
                ->constrained('chemicals')
                ->cascadeOnDelete();
            $table->decimal('default_quantity', 10, 2)->default(1);
            $table->string('notes')->nullable();
            $table->timestamps();

            $table->unique(['analysis_parameter_id', 'chemical_id'], 'param_chem_unique');
        });

        Schema::table('analysis_chemical_items', function (Blueprint $table) {
            $table->foreignId('analysis_parameter_id')
                ->nullable()
                ->after('lab_registration_id')
                ->constrained('analysis_parameters')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('analysis_chemical_items', function (Blueprint $table) {
            $table->dropForeign(['analysis_parameter_id']);
            $table->dropColumn('analysis_parameter_id');
        });

        Schema::dropIfExists('analysis_parameter_chemicals');

        Schema::table('lab_registrations', function (Blueprint $table) {
            $table->dropForeign(['lab_room_id']);
            $table->dropColumn('lab_room_id');
        });

        Schema::dropIfExists('lab_rooms');
    }
};
