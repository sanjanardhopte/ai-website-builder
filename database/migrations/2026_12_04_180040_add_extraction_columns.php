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
        Schema::table('facts', function (Blueprint $table) {
            $table->text('evidence')->nullable()->after('value');
            });
            
        Schema::table('sources', function (Blueprint $table) {
            $table->timestamp('extracted_at')->nullable()->after('error');
            });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('facts', function (Blueprint $table) {
            $table->dropColumn('evidence');
            });
            
        Schema::table('sources', function (Blueprint $table) {
            $table->dropColumn('extracted_at');
            });
    }
};
