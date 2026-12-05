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
        Schema::create('sites', function (Blueprint $table) {
            $table->id();
            $table->string('token')->unique();          // identifies the visitor's draft (no login needed)
            $table->string('business_name');
            $table->string('city')->nullable();
            $table->string('google_business_url')->nullable();
            $table->json('social_links')->nullable();   // list of links the user gave
            $table->string('slug')->nullable()->unique(); // used in /s/{slug}
            $table->string('status')->default('draft'); // draft or published
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sites');
    }
};
