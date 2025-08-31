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
        Schema::create('short_links', function (Blueprint $table) {
            $table->id();
            $table->string('token')->unique();

            $table->text('url');

            $table->bigInteger('clicks')->unsigned()->default(0);

            $table->integer('max_clicks')->unsigned()->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('last_click_at')->nullable();

            $table->json('metadata');

            $table->nullableUlidMorphs('creator');

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('short_links');
    }
};
