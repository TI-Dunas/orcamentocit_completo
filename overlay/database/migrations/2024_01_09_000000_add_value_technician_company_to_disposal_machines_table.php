<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('disposal_machines', function (Blueprint $table) {
            // Valor da máquina descartada (opcional).
            $table->decimal('value', 12, 2)->nullable()->after('reason');
            // Aplicados à ordem inteira (replicados em todas as máquinas da
            // mesma ordem, do mesmo jeito que já é feito com disposal_date),
            // usados nas assinaturas do relatório em PDF.
            $table->string('technician_name')->nullable()->after('disposal_date');
            $table->string('disposal_company')->nullable()->after('technician_name');
        });
    }

    public function down(): void
    {
        Schema::table('disposal_machines', function (Blueprint $table) {
            $table->dropColumn(['value', 'technician_name', 'disposal_company']);
        });
    }
};
