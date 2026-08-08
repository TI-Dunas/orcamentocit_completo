<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('printer_costs', function (Blueprint $table) {
            $table->id();
            $table->string('printer_name')->unique();
            // Valor por pagina em preto-e-branco (ou unico, se a impressora nao imprimir a cor)
            $table->decimal('cost_per_page', 10, 4)->default(0);
            // Valor por pagina a cor - se nulo, usa o mesmo valor de cost_per_page para tudo
            $table->decimal('cost_per_page_color', 10, 4)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('printer_costs');
    }
};
