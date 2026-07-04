<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use App\Jobs\ProcessInvoiceAI;

class InvoiceController extends Controller
{
    public function upload(Request $request)
    {
        // 1. Validar que el archivo sea un PDF o Imagen y que no pese más de 5MB
        $request->validate([
            'invoice' => 'required|file|mimes:pdf,jpg,jpeg,png|max:5120',
        ]);

        // 2. Simulación temporal de usuario
        // Como aún no hacemos el login, agarramos el primer usuario de la BD o creamos uno de prueba
        $user = User::first() ?? User::factory()->create([
            'name' => 'Fer Test',
            'email' => 'fer@test.com',
        ]);

        // 3. Guardar el archivo en el disco local ('public') dentro de la carpeta 'invoices'
        $path = $request->file('invoice')->store('invoices', 'public');

        // 4. Crear el registro inicial en la base de datos de PostgreSQL
        $invoice = Invoice::create([
            'user_id' => $user->id,
            'file_path' => Storage::url($path), // Esto nos da la URL pública del archivo
            'status' => 'processing',          // Estado por defecto: Esperando a la IA
        ]);

        // 🔥 NUEVO: Despachamos el trabajo a la cola de Redis de forma asíncrona
        ProcessInvoiceAI::dispatch($invoice->id);

        // 5. Retornar la respuesta en formato JSON profesional
        return response()->json([
            'message' => 'Factura subida con éxito. Procesando con IA en segundo plano...',
            'data' => $invoice
        ], 201);
    }
}