<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** The whole cake cut out of the cover photo: the front of the 3D cake shows it as photographed. */
    public function up(): void
    {
        Schema::table('cake_designs', function (Blueprint $table) {
            $table->string('front_image')->nullable()->after('top_image');
        });
    }

    public function down(): void
    {
        Schema::table('cake_designs', function (Blueprint $table) {
            $table->dropColumn('front_image');
        });
    }
};
