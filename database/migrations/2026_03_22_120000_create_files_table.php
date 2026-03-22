<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('files', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->string('filename');
            $table->string('original_name');
            $table->string('mime_type');
            $table->bigInteger('size'); // File size in bytes
            $table->string('path'); // Path relative to storage disk
            $table->string('disk')->default('public'); // Storage disk
            $table->string('folder')->nullable(); // Folder name for organization
            $table->json('metadata')->nullable(); // Additional metadata
            $table->timestamp('uploaded_at')->useCurrent();
            $table->timestamps();

            $table->index('user_id');
            $table->index('folder');
            $table->index('uploaded_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('files');
    }
};
