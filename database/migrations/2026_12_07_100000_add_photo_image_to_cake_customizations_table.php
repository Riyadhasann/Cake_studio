<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** A photo cake's picture, printed on its top: a path inside public/ (storage/cake-orders/...), null for a normal cake. */
    public function up(): void
    {
        Schema::table('cake_customizations', function (Blueprint $table) {
            $table->string('photo_image')->nullable()->after('design_name');
        });
    }

    public function down(): void
    {
        Schema::table('cake_customizations', function (Blueprint $table) {
            $table->dropColumn('photo_image');
        });
    }
};
