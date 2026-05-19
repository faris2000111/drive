<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Tags/Labels for files
        Schema::create('drive_tags', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('color', 7)->default('#5e72e4'); // hex color
            $table->timestamps();

            $table->unique(['user_id', 'name']);
        });

        // Pivot: file <-> tag
        Schema::create('drive_file_tag', function (Blueprint $table) {
            $table->id();
            $table->foreignId('drive_file_id')->constrained()->cascadeOnDelete();
            $table->foreignId('drive_tag_id')->constrained()->cascadeOnDelete();

            $table->unique(['drive_file_id', 'drive_tag_id']);
        });

        // File comments/notes
        Schema::create('drive_comments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('drive_file_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->text('body');
            $table->timestamps();

            $table->index(['drive_file_id', 'created_at']);
        });

        // Recent file access tracking
        Schema::create('drive_recent_access', function (Blueprint $table) {
            $table->id();
            $table->foreignId('drive_file_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamp('accessed_at');

            $table->index(['user_id', 'accessed_at']);
            $table->unique(['drive_file_id', 'user_id']);
        });

        // Add folder password column
        Schema::table('drive_files', function (Blueprint $table) {
            $table->string('folder_password')->nullable()->after('thumbnail_path');
        });
    }

    public function down(): void
    {
        Schema::table('drive_files', function (Blueprint $table) {
            $table->dropColumn('folder_password');
        });

        Schema::dropIfExists('drive_recent_access');
        Schema::dropIfExists('drive_comments');
        Schema::dropIfExists('drive_file_tag');
        Schema::dropIfExists('drive_tags');
    }
};
