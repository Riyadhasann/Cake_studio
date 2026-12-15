<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A photo of the design taken straight down onto its top, which the 3D cake's top wears, and where the cake's
     * round top sits in it (CakeDesign::DEFAULT_TOP_FIT).
     */
    public function up(): void
    {
        Schema::table('cake_designs', function (Blueprint $table) {
            $table->string('top_photo')->nullable()->after('top_image');
            $table->json('top_fit')->nullable()->after('top_photo');
        });
    }

    public function down(): void
    {
        Schema::table('cake_designs', function (Blueprint $table) {
            $table->dropColumn(['top_photo', 'top_fit']);
        });
    }
};
