<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Menambah kolom untuk "Observasi Mikroskopis oleh Operator" pada pemeriksaan LBA.
 *
 * Field-field ini diisi operator di Ruang Kerja Mikroskop (lba_assessments/{id}/workspace)
 * lalu ditampilkan (read-only) pada section MICROSCOPIC_OBSERVATION halaman create
 * assessment, dan disalin ke assessment_answers saat assessment disimpan.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lba_examinations', function (Blueprint $table) {
            $table->text('observation_area')->nullable()->after('notes');
            $table->text('rbc_visual_description')->nullable()->after('observation_area');
            $table->text('cell_distribution_description')->nullable()->after('rbc_visual_description');
            $table->text('visible_structure_description')->nullable()->after('cell_distribution_description');
            $table->text('motion_observation')->nullable()->after('visible_structure_description');
            $table->text('operator_observation')->nullable()->after('motion_observation');
        });
    }

    public function down(): void
    {
        Schema::table('lba_examinations', function (Blueprint $table) {
            $table->dropColumn([
                'observation_area',
                'rbc_visual_description',
                'cell_distribution_description',
                'visible_structure_description',
                'motion_observation',
                'operator_observation',
            ]);
        });
    }
};
