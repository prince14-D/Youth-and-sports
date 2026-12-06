<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ministry_documents', function (Blueprint $table) {
            if (!Schema::hasColumn('ministry_documents', 'document_year')) {
                $table->unsignedSmallInteger('document_year')->default((int) date('Y'))->after('document_type')->index();
            }
            if (!Schema::hasColumn('ministry_documents', 'channel_type')) {
                $table->string('channel_type', 30)->default('department_workflow')->after('confidentiality')->index();
            }
            if (!Schema::hasColumn('ministry_documents', 'channel_member_ids')) {
                $table->json('channel_member_ids')->nullable()->after('allowed_department_ids');
            }
            if (!Schema::hasColumn('ministry_documents', 'current_version')) {
                $table->string('current_version', 20)->default('v1.0')->after('revision_count');
            }
        });

        // Backfill document_year from created_at for existing documents
        DB::table('ministry_documents')->whereNull('document_year')->orWhere('document_year', 0)->update([
            'document_year' => (int) date('Y'),
        ]);

        if (!Schema::hasTable('document_versions')) {
            Schema::create('document_versions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('ministry_document_id')->constrained('ministry_documents')->cascadeOnDelete();
                $table->unsignedInteger('version_number')->default(1);
                $table->string('version_label', 20)->default('v1.0');
                $table->string('file_path');
                $table->string('original_name');
                $table->string('file_size', 40)->nullable();
                $table->string('mime_type', 120)->nullable();
                $table->string('sha256_hash', 64)->nullable();
                $table->text('change_notes')->nullable();
                $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->index(['ministry_document_id', 'version_number']);
            });
        }

        if (!Schema::hasTable('document_signatures')) {
            Schema::create('document_signatures', function (Blueprint $table) {
                $table->id();
                $table->foreignId('ministry_document_id')->constrained('ministry_documents')->cascadeOnDelete();
                $table->foreignId('document_version_id')->nullable()->constrained('document_versions')->nullOnDelete();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('signer_name');
                $table->string('signer_designation')->nullable();
                $table->string('signer_role')->nullable();
                $table->string('signature_type', 20)->default('drawn'); // drawn | typed
                $table->longText('signature_data');
                $table->text('remarks')->nullable();
                $table->string('certificate_hash', 64);
                $table->string('ip_address', 45)->nullable();
                $table->timestamp('signed_at');
                $table->timestamps();

                $table->index(['ministry_document_id', 'signed_at']);
            });
        }

        if (!Schema::hasTable('document_channel_messages')) {
            Schema::create('document_channel_messages', function (Blueprint $table) {
                $table->id();
                $table->foreignId('ministry_document_id')->constrained('ministry_documents')->cascadeOnDelete();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->text('message');
                $table->json('tagged_user_ids')->nullable();
                $table->string('attachment_path')->nullable();
                $table->string('attachment_original_name')->nullable();
                $table->timestamps();

                $table->index(['ministry_document_id', 'created_at']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('document_channel_messages');
        Schema::dropIfExists('document_signatures');
        Schema::dropIfExists('document_versions');

        Schema::table('ministry_documents', function (Blueprint $table) {
            $cols = array_filter(['document_year', 'channel_type', 'channel_member_ids', 'current_version'], fn ($c) => Schema::hasColumn('ministry_documents', $c));
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
