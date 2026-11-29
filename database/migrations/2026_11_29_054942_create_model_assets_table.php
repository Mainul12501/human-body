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
        Schema::create('model_assets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('asset_release_id')->constrained()->cascadeOnDelete();
            $table->string('system_slug')->index();
            $table->string('path');
            $table->string('format', 16)->default('glb');
            $table->unsignedBigInteger('bytes');
            $table->string('sha256', 64);
            $table->boolean('is_published')->default(false)->index();
            $table->timestamps();

            $table->unique(['asset_release_id', 'path']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('model_assets');
    }
};
