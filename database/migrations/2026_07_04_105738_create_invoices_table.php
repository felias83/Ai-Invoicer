<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            // Relación con el usuario que sube la factura
            $table->foreignId('user_id')->constrained()->onDelete('cascade');

            // Datos del archivo
            $table->string('file_path');

            // Datos que la IA va a extraer (pueden ser nulos al principio mientras se procesan)
            $table->string('provider_name')->nullable();
            $table->decimal('total_amount', 10, 2)->nullable();
            $table->decimal('tax_amount', 10, 2)->nullable();

            // Estado de la auditoría de IA (Procesando, Aprobado, Posible Fraude)
            $table->string('status')->default('processing');
            $table->text('ai_notes')->nullable();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('invoices');
    }
};
