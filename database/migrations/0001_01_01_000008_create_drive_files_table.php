<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('drive_files', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('drive_files')->cascadeOnDelete();
            $table->string('name');
            $table->string('slug');
            $table->enum('type', ['file', 'folder'])->default('file');
            $table->string('mime_type')->nullable();
            $table->unsignedBigInteger('size')->default(0); // bytes
            $table->string('path')->nullable(); // storage path for files
            $table->string('extension')->nullable();
            $table->boolean('is_starred')->default(false);
            $table->boolean('is_trashed')->default(false);
            $table->timestamp('trashed_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'parent_id', 'is_trashed']);
            $table->index(['user_id', 'is_starred']);
            $table->index(['user_id', 'type']);
        });

        Schema::create('drive_shares', function (Blueprint $table) {
            $table->id();
            $table->foreignId('drive_file_id')->constrained()->cascadeOnDelete();
            $table->foreignId('shared_by')->constrained('users')->cascadeOnDelete();
            $table->foreignId('shared_with')->nullable()->constrained('users')->cascadeOnDelete();
            $table->string('token')->unique()->nullable(); // for public link sharing
            $table->enum('permission', ['view', 'edit'])->default('view');
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();

            $table->index(['shared_with', 'drive_file_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('drive_shares');
        Schema::dropIfExists('drive_files');
    }
};
