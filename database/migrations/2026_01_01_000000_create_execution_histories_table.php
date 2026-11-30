<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('execution_histories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->text('code');
            $table->text('stdout')->nullable();
            $table->text('stderr')->nullable();
            $table->integer('exit_code');
            $table->unsignedInteger('duration_ms');
            $table->boolean('timed_out');
            $table->string('php_version', 32);
            $table->timestamps();
            $table->index(['user_id', 'created_at']);
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('execution_histories');
    }
};
