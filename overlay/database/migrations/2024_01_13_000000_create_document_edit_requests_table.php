<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('document_edit_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('document_id')->constrained()->cascadeOnDelete();
            // Qual campo do orçamento está sendo alterado: "selb_name" (Nome)
            // ou "service" (Serviço) - os dois únicos campos editáveis hoje.
            $table->string('field');
            $table->string('old_value')->nullable();
            $table->string('new_value')->nullable();
            $table->foreignId('requested_by')->constrained('users');
            $table->string('status')->default('pending'); // pending | approved | rejected
            $table->foreignId('reviewed_by')->nullable()->constrained('users');
            $table->dateTime('reviewed_at')->nullable();
            $table->timestamps();

            $table->index(['document_id', 'field', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('document_edit_requests');
    }
};
