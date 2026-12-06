<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inequality_histories', function (Blueprint $table) {
            $table->string('mode', 20)->default('structured')->after('id');
            $table->text('raw_expression')->nullable()->after('expression');
        });
    }

    public function down(): void
    {
        Schema::table('inequality_histories', function (Blueprint $table) {
            $table->dropColumn(['mode', 'raw_expression']);
        });
    }
};
