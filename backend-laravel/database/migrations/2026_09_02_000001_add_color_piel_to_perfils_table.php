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
        Schema::table('perfils', function (Blueprint $table) {
            if (!Schema::hasColumn('perfils', 'color_piel')) {
                $table->string('color_piel')->nullable()->after('color_cabello');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('perfils', function (Blueprint $table) {
            if (Schema::hasColumn('perfils', 'color_piel')) {
                $table->dropColumn('color_piel');
            }
        });
    }
};
