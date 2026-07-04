<?php

namespace App\Jobs;

use App\Models\Invoice;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;

class ProcessInvoiceAI implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $invoiceId;

    public function __construct($invoiceId)
    {
        $this->invoiceId = $invoiceId;
    }

    public function handle(): void
    {
        $invoice = Invoice::find($this->invoiceId);
        if (!$invoice) {
            return;
        }

        Log::info("🤖 Procesando Factura ID: {$invoice->id} directamente con Gemini AI...");

        try {
            // 1. Obtener el archivo físico desde el Storage local
            $filePath = str_replace('/storage/', '', $invoice->file_path);
            if (!Storage::disk('public')->exists($filePath)) {
                throw new \Exception("El archivo no existe en el storage: " . $filePath);
            }

            $fileBytes = Storage::disk('public')->get($filePath);
            $mimeType = Storage::disk('public')->mimeType($filePath);
            $base64File = base64_encode($fileBytes);

            // 2. Preparar el Payload para la API de Gemini (Actualizado a Gemini 2.5 Flash)
            $apiKey = env('GEMINI_API_KEY');
            $url = "https://generativelanguage.googleapis.com/v1/models/gemini-2.5-flash:generateContent?key={$apiKey}";

            $prompt = "Analiza esta factura. Extrae el nombre del proveedor (provider_name), el monto total (total_amount) como número, y los impuestos (tax_amount) como número. Devuelve estrictamente un JSON válido con las llaves exactas: provider_name, total_amount, tax_amount, ai_notes. En ai_notes pon un mini resumen de lo comprado.";

            // 3. Consumir la API de Google de forma directa
            $response = Http::withHeaders([
                'Content-Type' => 'application/json'
            ])->post($url, [
                        'contents' => [
                            [
                                'parts' => [
                                    ['text' => $prompt],
                                    [
                                        'inlineData' => [
                                            'mimeType' => $mimeType,
                                            'data' => $base64File
                                        ]
                                    ]
                                ]
                            ]
                        ]
                    ]);
            if ($response->failed()) {
                throw new \Exception("Error en la API de Gemini: " . $response->body());
            }

            // 4. Parsear la respuesta estructurada de la IA
            $responseData = $response->json();
            $textResponse = $responseData['candidates'][0]['content']['parts'][0]['text'] ?? '{}';

            // Limpieza de Markdown por si la IA responde con bloques ```json
            $textResponse = trim($textResponse);
            if (str_contains($textResponse, '```json')) {
                $textResponse = explode('```json', $textResponse)[1];
                $textResponse = explode('```', $textResponse)[0];
            } elseif (str_contains($textResponse, '```')) {
                $textResponse = explode('```', $textResponse)[1];
                $textResponse = explode('```', $textResponse)[0];
            }

            $aiData = json_decode(trim($textResponse), true) ?? [];

            // 5. Actualizar la base de datos de PostgreSQL
            $invoice->update([
                'provider_name' => $aiData['provider_name'] ?? 'Desconocido',
                'total_amount' => (float) ($aiData['total_amount'] ?? 0.0),
                'tax_amount' => (float) ($aiData['tax_amount'] ?? 0.0),
                'ai_notes' => $aiData['ai_notes'] ?? 'Procesado por Gemini.',
                'status' => 'approved',
            ]);

            Log::info("✅ Factura ID: {$invoice->id} aprobada con éxito.");

        } catch (\Exception $e) {
            Log::error("🔥 Fallo directo en el Job: " . $e->getMessage());
            $invoice->update(['status' => 'failed']);
        }
    }
}