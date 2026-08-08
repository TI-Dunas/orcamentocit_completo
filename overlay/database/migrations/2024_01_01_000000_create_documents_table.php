<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('documents', function (Blueprint $table) {
            $table->id();
            $table->string('product_name')->nullable();
            $table->string('service')->nullable();
            $table->decimal('value', 12, 2)->nullable();
            $table->date('document_date')->nullable();
            $table->boolean('approved')->nullable();
            $table->string('original_filename')->nullable();
            $table->timestamps();

            $table->index('document_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('documents');
    }
};
