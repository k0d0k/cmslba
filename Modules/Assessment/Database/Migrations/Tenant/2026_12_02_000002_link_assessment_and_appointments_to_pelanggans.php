<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('appointments') && ! Schema::hasColumn('appointments', 'pelanggan_id')) {
            Schema::table('appointments', function (Blueprint $table) {
                $table->unsignedBigInteger('pelanggan_id')->nullable()->index()->after('patient_id');
                $table->foreign('pelanggan_id')->references('id')->on('pelanggans')->nullOnDelete();
            });
        }

        if (Schema::hasTable('patient_assessments') && ! Schema::hasColumn('patient_assessments', 'pelanggan_id')) {
            Schema::table('patient_assessments', function (Blueprint $table) {
                $table->unsignedBigInteger('pelanggan_id')->nullable()->index()->after('patient_id');
                $table->foreign('pelanggan_id')->references('id')->on('pelanggans')->nullOnDelete();
            });
        }

        $this->backfillPatientLinks('appointments');
        $this->backfillPatientLinks('patient_assessments');
    }

    public function down(): void
    {
        foreach (['appointments', 'patient_assessments'] as $tableName) {
            if (! Schema::hasTable($tableName) || ! Schema::hasColumn($tableName, 'pelanggan_id')) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table) {
                $table->dropForeign(['pelanggan_id']);
                $table->dropColumn('pelanggan_id');
            });
        }
    }

    private function backfillPatientLinks(string $tableName): void
    {
        if (! Schema::hasTable($tableName)
            || ! Schema::hasColumn($tableName, 'patient_id')
            || ! Schema::hasColumn($tableName, 'pelanggan_id')) {
            return;
        }

        $connection = DB::connection('tenant');
        $connection->table($tableName)
            ->whereNull('pelanggan_id')
            ->select(['id', 'patient_id'])
            ->orderBy('id')
            ->chunk(500, function ($rows) use ($tableName) {
                foreach ($rows as $row) {
                    if (! is_numeric($row->patient_id)) {
                        continue;
                    }

                    $patientId = (int) $row->patient_id;
                    $connection = DB::connection('tenant');
                    if ($connection->table('pelanggans')->where('id', $patientId)->exists()) {
                        $connection->table($tableName)
                            ->where('id', $row->id)
                            ->update(['pelanggan_id' => $patientId]);
                    }
                }
            });
    }
};
