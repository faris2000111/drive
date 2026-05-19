<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // File versioning
        Schema::create('drive_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('drive_file_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->integer('version_number');
            $table->string('path'); // storage path
            $table->unsignedBigInteger('size');
            $table->string('mime_type')->nullable();
            $table->string('note')->nullable(); // optional version note
            $table->timestamps();

            $table->index(['drive_file_id', 'version_number']);
        });

        // Activity timeline per file
        Schema::create('drive_activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('drive_file_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('action'); // uploaded, downloaded, shared, renamed, moved, trashed, restored, version_created, etc.
            $table->text('description')->nullable();
            $table->json('metadata')->nullable(); // extra data (old name, new name, shared_with, etc.)
            $table->timestamps();

            $table->index(['drive_file_id', 'created_at']);
            $table->index(['user_id', 'created_at']);
        });

        // Add thumbnail column to drive_files
        Schema::table('drive_files', function (Blueprint $table) {
            $table->string('thumbnail_path')->nullable()->after('path');
        });
    }

    public function down(): void
    {
        Schema::table('drive_files', function (Blueprint $table) {
            $table->dropColumn('thumbnail_path');
        });

        Schema::dropIfExists('drive_activities');
        Schema::dropIfExists('drive_versions');
    }
};
