<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // File Request (upload links for external users)
        Schema::create('drive_file_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('folder_id')->nullable()->constrained('drive_files')->cascadeOnDelete();
            $table->string('token')->unique();
            $table->string('title');
            $table->text('description')->nullable();
            $table->integer('max_files')->default(10);
            $table->integer('max_file_size')->default(51200); // KB
            $table->boolean('is_active')->default(true);
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
        });

        // Add folder customization & file expiry columns
        Schema::table('drive_files', function (Blueprint $table) {
            $table->string('folder_color', 7)->nullable()->after('folder_password');
            $table->string('folder_emoji', 10)->nullable()->after('folder_color');
            $table->timestamp('expires_at')->nullable()->after('folder_emoji');
        });
    }

    public function down(): void
    {
        Schema::table('drive_files', function (Blueprint $table) {
            $table->dropColumn(['folder_color', 'folder_emoji', 'expires_at']);
        });

        Schema::dropIfExists('drive_file_requests');
    }
};
