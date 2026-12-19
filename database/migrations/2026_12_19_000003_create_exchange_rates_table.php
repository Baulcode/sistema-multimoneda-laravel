<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Historial: cada actualización crea una fila nueva y nunca se pisa la anterior.
        // rate = cuántas unidades de esta moneda equivalen a 1 unidad de la moneda base.
        Schema::create('exchange_rates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('currency_id')->constrained()->cascadeOnDelete();
            $table->decimal('rate', 20, 10);
            $table->string('source', 20);               // api | manual
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('fetched_at');
            $table->timestamps();

            $table->index(['currency_id', 'fetched_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exchange_rates');
    }
};
