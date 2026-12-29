<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('tasks', function (Blueprint $table) { $table->id(); $table->string('title', 180); $table->text('description')->nullable(); $table->enum('status', ['pending','completed'])->default('pending'); $table->date('due_date')->nullable(); $table->foreignId('created_by')->constrained('users')->cascadeOnDelete(); $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete(); $table->timestamps(); $table->index(['status','assigned_to']); });
    }
    public function down(): void { Schema::dropIfExists('tasks'); }
};
