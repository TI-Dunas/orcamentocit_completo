<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('print_jobs', function (Blueprint $table) {
            $table->id();
            $table->string('printer_name');
            $table->string('user_name')->nullable();
            $table->string('document_name')->nullable();
            $table->unsignedInteger('pages')->default(1);
            $table->unsignedInteger('copies')->default(1);
            $table->boolean('color')->nullable();
            // Nome do computador/servidor que enviou o registro (útil se no
            // futuro houver mais de um servidor de impressão alimentando o
            // sistema).
            $table->string('source_computer')->nullable();
            // ID do evento no Log de Eventos do Windows, usado para evitar
            // duplicar o mesmo registro caso o script de envio rode mais de
            // uma vez sobre a mesma janela de tempo.
            $table->string('event_record_id')->nullable();
            $table->dateTime('printed_at');
            $table->timestamps();

            $table->unique(['source_computer', 'event_record_id']);
            $table->index('printed_at');
            $table->index('printer_name');
            $table->index('user_name');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('print_jobs');
    }
};
