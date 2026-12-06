<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('test_cases', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20);
            $table->string('label');
            $table->string('type', 20);
            $table->double('a');
            $table->double('b');
            $table->string('operator', 4);
            $table->double('c');
            $table->string('expected_hp');
            $table->text('manual_note')->nullable();
            $table->boolean('is_mandatory')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('test_cases');
    }
};
