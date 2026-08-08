<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ldap_settings', function (Blueprint $table) {
            $table->id();
            $table->string('host'); // ex: dc01.empresa.local
            $table->integer('port')->default(636); // 636 = LDAPS, 389 = LDAP sem criptografia
            $table->boolean('use_ldaps')->default(true); // AD exige conexao criptografada para trocar senha
            $table->boolean('ignore_cert_validation')->default(true); // certificado interno/autoassinado
            $table->string('base_dn'); // ex: DC=empresa,DC=local
            $table->string('bind_dn'); // conta de servico, ex: svc-ldap ou svc-ldap@empresa.local
            $table->text('bind_password')->nullable(); // armazenado criptografado (cast 'encrypted')
            $table->string('account_domain')->nullable(); // sufixo UPN, ex: empresa.local
            $table->boolean('active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ldap_settings');
    }
};
