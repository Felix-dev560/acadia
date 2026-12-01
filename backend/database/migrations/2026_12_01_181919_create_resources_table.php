<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('resources', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete(); // The uploader
            
            // The academic context (where it belongs)
            $table->foreignId('institution_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('department_id')->nullable()->constrained()->nullOnDelete();
            
            // Resource details
            $table->string('title');
            $table->string('course_code')->nullable(); // e.g., CSC 201
            $table->string('type'); // 'past_question', 'handout', 'note'
            $table->string('level')->nullable(); // e.g., '200L'
            $table->text('description')->nullable();
            
            // File details (Cloudinary)
            $table->string('file_url');
            $table->string('file_public_id'); // Needed to delete the file from Cloudinary later
            $table->integer('download_count')->default(0);
            
            // Moderation
            $table->string('status')->default('pending'); // 'pending', 'approved', 'rejected'
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('resources');
    }
};
