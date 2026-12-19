<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('currencies', function (Blueprint $table) {
            $table->id();
            $table->char('code', 3)->unique();          // ISO 4217: PEN, USD, CLP
            $table->string('name');
            $table->string('symbol', 10);               // S/, US$, $
            $table->unsignedTinyInteger('decimals')->default(2);
            $table->string('decimal_separator', 1)->default('.');
            $table->string('thousands_separator', 1)->default(',');
            $table->boolean('is_base')->default(false);
            $table->boolean('active')->default(true);
            $table->boolean('auto_update')->default(true); // false = solo tipo de cambio manual
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('currencies');
    }
};
