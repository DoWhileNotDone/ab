<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rooms', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('building_id')->constrained()->restrictOnDelete();
            $table->string('name', 100);
            $table->unsignedInteger('capacity');
            $table->timestamps();
            $table->index(['building_id', 'capacity']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rooms');
    }
};
