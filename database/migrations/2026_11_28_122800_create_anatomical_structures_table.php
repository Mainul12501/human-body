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
        Schema::create('anatomical_structures', function (Blueprint $table) {
            $table->id();
            $table->foreignId('anatomical_system_id')->constrained()->cascadeOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('anatomical_structures')->nullOnDelete();
            $table->string('slug')->unique();
            $table->string('name');
            $table->string('latin_name')->nullable();
            $table->string('body_region');
            $table->string('structure_type');
            $table->string('laterality')->nullable();
            $table->string('mesh_key')->unique();
            $table->string('color', 7)->default('#e2e8f0');
            $table->text('overview');
            $table->text('function')->nullable();
            $table->boolean('is_placeholder')->default(true);
            $table->string('review_status')->default('draft');
            $table->timestamp('published_at')->nullable();
            $table->timestamps();

            $table->index(['anatomical_system_id', 'review_status', 'published_at'], 'structures_publication_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('anatomical_structures');
    }
};
