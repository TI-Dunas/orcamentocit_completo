<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('name_search_keys', function (Blueprint $table) {
            $table->id();
            // Palavra-chave usada para localizar o nome do equipamento no
            // e-mail (assunto/corpo) ou no texto do PDF. Ex: "SELB". Quando
            // encontrada, o valor que aparece logo em seguida a ela é usado
            // como o "Nome" do orçamento na tabela principal.
            $table->string('keyword')->unique();
            $table->boolean('active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('name_search_keys');
    }
};
