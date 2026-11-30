<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('code_rooms', function (Blueprint $table): void {
            $table->id();
            $table->string('invite', 40)->unique();
            $table->longText('state');
            $table->unsignedBigInteger('revision')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('code_rooms');
    }
};
