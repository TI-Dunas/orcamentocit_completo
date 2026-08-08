<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('glpi_settings', function (Blueprint $table) {
            $table->id();
            $table->string('api_url'); // ex: https://glpi.empresa.local/apirest.php
            $table->string('app_token');
            $table->text('user_token')->nullable(); // armazenado criptografado (cast 'encrypted')
            $table->boolean('verify_ssl')->default(true);
            $table->boolean('active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('glpi_settings');
    }
};
