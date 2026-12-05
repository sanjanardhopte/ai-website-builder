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
        Schema::create('sources', function (Blueprint $table) {
                $table->id();
                $table->foreignId('site_id')->constrained()->cascadeOnDelete();
                $table->string('type');                     // link, pdf, image, search, manual
                $table->string('url')->nullable();
                $table->string('path')->nullable();         // stored file path for uploads
                $table->longText('raw_text')->nullable();   // text we extracted
                $table->string('status')->default('pending'); // pending, ok, blocked, failed
                $table->text('error')->nullable();
                $table->timestamps();
                });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sources');
    }
};
