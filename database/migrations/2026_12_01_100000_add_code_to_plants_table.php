<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** The nursery's own product code (e.g. SU-04-VG), from its price list. */
    public function up(): void
    {
        Schema::table('plants', function (Blueprint $table) {
            $table->string('code', 40)->nullable()->unique()->after('name');
        });
    }

    public function down(): void
    {
        Schema::table('plants', function (Blueprint $table) {
            $table->dropUnique(['code']);
            $table->dropColumn('code');
        });
    }
};
