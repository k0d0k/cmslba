<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assessment_categories', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('code', 50)->unique();
            $table->string('name', 150);
            $table->text('description')->nullable();
            $table->string('icon', 100)->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('assessment_templates', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('category_id')->constrained('assessment_categories')->restrictOnDelete();
            $table->string('code', 50)->unique();
            $table->string('name', 200);
            $table->text('description')->nullable();
            $table->string('status', 20)->default('draft')->index();
            $table->boolean('is_default')->default(false);
            $table->ulid('created_by')->nullable()->index();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->index(['category_id', 'status']);
        });

        Schema::create('assessment_template_versions', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('template_id')->constrained('assessment_templates')->cascadeOnDelete();
            $table->unsignedInteger('version');
            $table->string('status', 20)->default('draft')->index();
            $table->date('effective_from')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->ulid('published_by')->nullable()->index();
            $table->timestamps();
            $table->unique(['template_id', 'version']);
        });

        Schema::create('assessment_sections', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('template_version_id')->constrained('assessment_template_versions')->cascadeOnDelete();
            $table->string('code', 50);
            $table->string('name', 150);
            $table->text('description')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_repeatable')->default(false);
            $table->timestamps();
            $table->unique(['template_version_id', 'code']);
            $table->index(['template_version_id', 'sort_order']);
        });

        Schema::create('assessment_questions', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('section_id')->constrained('assessment_sections')->cascadeOnDelete();
            $table->string('code', 100);
            $table->string('label', 255);
            $table->text('description')->nullable();
            $table->string('input_type', 30);
            $table->string('data_type', 30)->default('string');
            $table->string('unit', 30)->nullable();
            $table->string('placeholder', 150)->nullable();
            $table->text('default_value')->nullable();
            $table->json('validation_rules')->nullable();
            $table->json('conditional_rules')->nullable();
            $table->boolean('is_required')->default(false);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->unique(['section_id', 'code']);
            $table->index(['section_id', 'sort_order']);
        });

        Schema::create('assessment_options', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('question_id')->constrained('assessment_questions')->cascadeOnDelete();
            $table->string('label', 150);
            $table->string('value', 100);
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['question_id', 'value']);
            $table->index(['question_id', 'sort_order']);
        });

        Schema::create('patient_assessments', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->ulid('patient_id')->index();
            $table->unsignedBigInteger('pelanggan_id')->nullable()->index();
            $table->ulid('branch_id')->nullable()->index();
            $table->ulid('appointment_id')->nullable()->index();
            $table->foreignUlid('template_id')->constrained('assessment_templates')->restrictOnDelete();
            $table->foreignUlid('template_version_id')->constrained('assessment_template_versions')->restrictOnDelete();
            $table->string('assessment_number', 50)->unique();
            $table->dateTime('assessment_date')->index();
            $table->ulid('doctor_id')->nullable()->index();
            $table->ulid('nurse_id')->nullable()->index();
            $table->string('status', 30)->default('draft')->index();
            $table->text('chief_complaint')->nullable();
            $table->longText('clinical_notes')->nullable();
            $table->dateTime('started_at')->nullable();
            $table->dateTime('completed_at')->nullable();
            $table->dateTime('approved_at')->nullable();
            $table->ulid('approved_by')->nullable()->index();
            $table->ulid('created_by')->nullable()->index();
            $table->timestamps();
            $table->index(['patient_id', 'assessment_date']);
            $table->index(['branch_id', 'assessment_date']);
            $table->foreign('pelanggan_id')->references('id')->on('pelanggans')->nullOnDelete();
        });

        Schema::create('assessment_answers', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('assessment_id')->constrained('patient_assessments')->cascadeOnDelete();
            $table->foreignUlid('question_id')->constrained('assessment_questions')->restrictOnDelete();
            $table->json('answer_value')->nullable();
            $table->longText('answer_text')->nullable();
            $table->decimal('numeric_value', 15, 4)->nullable();
            $table->boolean('boolean_value')->nullable();
            $table->string('unit', 30)->nullable();
            $table->text('notes')->nullable();
            $table->ulid('examined_by')->nullable()->index();
            $table->dateTime('examined_at')->nullable();
            $table->unsignedInteger('group_instance')->default(0);
            $table->timestamps();
            $table->unique(['assessment_id', 'question_id', 'group_instance'], 'assessment_answer_unique');
            $table->index(['assessment_id', 'question_id']);
        });

        Schema::create('assessment_vital_signs', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('assessment_id')->constrained('patient_assessments')->cascadeOnDelete();
            $table->decimal('systolic', 6, 2)->nullable();
            $table->decimal('diastolic', 6, 2)->nullable();
            $table->decimal('heart_rate', 6, 2)->nullable();
            $table->decimal('respiratory_rate', 6, 2)->nullable();
            $table->decimal('temperature', 5, 2)->nullable();
            $table->decimal('oxygen_saturation', 5, 2)->nullable();
            $table->decimal('height', 6, 2)->nullable();
            $table->decimal('weight', 6, 2)->nullable();
            $table->decimal('bmi', 6, 2)->nullable();
            $table->decimal('head_circumference', 6, 2)->nullable();
            $table->unsignedTinyInteger('pain_score')->nullable();
            $table->ulid('recorded_by')->nullable()->index();
            $table->dateTime('recorded_at')->nullable();
            $table->timestamps();
            $table->index(['assessment_id', 'recorded_at']);
        });

        Schema::create('assessment_diagnoses', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('assessment_id')->constrained('patient_assessments')->cascadeOnDelete();
            $table->string('diagnosis_code', 30)->nullable()->index();
            $table->string('diagnosis_name', 255);
            $table->string('diagnosis_type', 30)->default('primary');
            $table->text('diagnosis_notes')->nullable();
            $table->ulid('created_by')->nullable()->index();
            $table->timestamps();
            $table->index(['assessment_id', 'diagnosis_type']);
        });

        Schema::create('assessment_plans', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('assessment_id')->constrained('patient_assessments')->cascadeOnDelete();
            $table->string('plan_type', 30);
            $table->string('title', 200);
            $table->text('description')->nullable();
            $table->string('priority', 20)->default('normal');
            $table->dateTime('scheduled_at')->nullable();
            $table->string('status', 30)->default('pending')->index();
            $table->ulid('created_by')->nullable()->index();
            $table->timestamps();
            $table->index(['assessment_id', 'status']);
        });

        Schema::create('assessment_attachments', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('assessment_id')->constrained('patient_assessments')->cascadeOnDelete();
            $table->foreignUlid('answer_id')->nullable()->constrained('assessment_answers')->nullOnDelete();
            $table->string('file_name', 255);
            $table->string('file_path', 500);
            $table->string('mime_type', 100)->nullable();
            $table->unsignedBigInteger('file_size')->nullable();
            $table->text('description')->nullable();
            $table->ulid('uploaded_by')->nullable()->index();
            $table->timestamps();
            $table->index('assessment_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assessment_attachments');
        Schema::dropIfExists('assessment_plans');
        Schema::dropIfExists('assessment_diagnoses');
        Schema::dropIfExists('assessment_vital_signs');
        Schema::dropIfExists('assessment_answers');
        Schema::dropIfExists('patient_assessments');
        Schema::dropIfExists('assessment_options');
        Schema::dropIfExists('assessment_questions');
        Schema::dropIfExists('assessment_sections');
        Schema::dropIfExists('assessment_template_versions');
        Schema::dropIfExists('assessment_templates');
        Schema::dropIfExists('assessment_categories');
    }
};
