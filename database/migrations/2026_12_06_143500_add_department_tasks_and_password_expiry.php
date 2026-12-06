<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('users', 'password_changed_at')) {
            Schema::table('users', function (Blueprint $table) {
                $table->timestamp('password_changed_at')->nullable()->after('password');
            });

            // Initialize existing users to now() so the 90-day rotation starts cleanly without immediate lockout
            DB::table('users')->whereNull('password_changed_at')->update([
                'password_changed_at' => now(),
            ]);
        }

        if (!Schema::hasTable('department_tasks')) {
            Schema::create('department_tasks', function (Blueprint $table) {
                $table->id();
                $table->string('task_code', 40)->unique();
                $table->foreignId('department_id')->constrained('departments')->cascadeOnDelete();
                $table->foreignId('assigned_by')->constrained('users')->cascadeOnDelete();
                $table->foreignId('assigned_to_employee_id')->constrained('employees')->cascadeOnDelete();
                $table->foreignId('assigned_to_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('supervisor_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('title', 200);
                $table->text('description');
                $table->string('priority', 20)->default('Normal'); // Normal, High, Urgent
                $table->date('due_date')->nullable()->index();
                $table->string('status', 30)->default('Pending')->index(); // Pending, In Progress, Submitted, Revision Requested, Completed
                $table->unsignedTinyInteger('progress_percent')->default(0);
                $table->string('reference_file_path')->nullable();
                $table->string('reference_file_name')->nullable();
                $table->text('boss_feedback')->nullable();
                $table->timestamp('submitted_at')->nullable();
                $table->timestamp('completed_at')->nullable();
                $table->timestamps();
                $table->softDeletes();

                $table->index(['department_id', 'status']);
                $table->index(['assigned_to_user_id', 'status']);
            });
        }

        if (!Schema::hasTable('department_task_submissions')) {
            Schema::create('department_task_submissions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('department_task_id')->constrained('department_tasks')->cascadeOnDelete();
                $table->foreignId('submitted_by')->constrained('users')->cascadeOnDelete();
                $table->string('submission_type', 30)->default('work_submission'); // work_submission, boss_review, progress_update
                $table->text('summary');
                $table->string('attachment_path')->nullable();
                $table->string('attachment_original_name')->nullable();
                $table->string('attachment_size', 40)->nullable();
                $table->string('decision', 30)->nullable(); // approved, revision_requested, comment
                $table->timestamps();

                $table->index(['department_task_id', 'created_at']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('department_task_submissions');
        Schema::dropIfExists('department_tasks');

        if (Schema::hasColumn('users', 'password_changed_at')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('password_changed_at');
            });
        }
    }
};
