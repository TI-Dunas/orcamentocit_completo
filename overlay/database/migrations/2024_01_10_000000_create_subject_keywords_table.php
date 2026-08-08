<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subject_keywords', function (Blueprint $table) {
            $table->id();
            // Palavra/expressão que deve aparecer no ASSUNTO do e-mail para
            // que ele seja considerado um e-mail de orçamento e processado.
            // Ex: "orçamento", "cotação", "proposta".
            $table->string('keyword')->unique();
            $table->boolean('active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subject_keywords');
    }
};
