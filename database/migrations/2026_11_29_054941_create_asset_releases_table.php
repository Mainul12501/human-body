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
        Schema::create('asset_releases', function (Blueprint $table) {
            $table->id();
            $table->string('version')->unique();
            $table->string('status')->default('draft')->index();
            $table->string('source_name');
            $table->string('source_url');
            $table->string('source_version');
            $table->string('license_identifier');
            $table->text('attribution');
            $table->string('manifest_path');
            $table->string('manifest_sha256', 64);
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('asset_releases');
    }
};
