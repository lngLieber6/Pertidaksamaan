<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inequality_histories', function (Blueprint $table) {
            $table->id();
            $table->string('type', 20);
            $table->double('a');
            $table->double('b');
            $table->string('operator', 4);
            $table->double('c');
            $table->string('expression');
            $table->string('interval_notation');
            $table->string('set_notation');
            $table->string('special_case')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inequality_histories');
    }
};
