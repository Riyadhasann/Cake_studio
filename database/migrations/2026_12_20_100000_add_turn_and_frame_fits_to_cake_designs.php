<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * is_turn: a design's side photos are a turn round the cake (evenly spaced), which the 3D cake wraps all the way
     * round; off, the extra photos are only pictures and the 3D back stays the cover's mirror. Designs already saved
     * keep what they did (a turn). fit on each photo: where the cake sits in that photo as measured, so a cake that
     * drifted on the turntable still lines up.
     */
    public function up(): void
    {
        Schema::table('cake_designs', function (Blueprint $table) {
            $table->boolean('is_turn')->default(true)->after('is_active');
        });
        Schema::table('cake_design_frames', function (Blueprint $table) {
            $table->json('fit')->nullable()->after('position');
        });
    }

    public function down(): void
    {
        Schema::table('cake_designs', function (Blueprint $table) {
            $table->dropColumn('is_turn');
        });
        Schema::table('cake_design_frames', function (Blueprint $table) {
            $table->dropColumn('fit');
        });
    }
};
