<?php

use App\Http\Controllers\InvoiceController;
use App\Models\Invoice;
use Illuminate\Support\Facades\Route;

// 1. Ruta para subir las facturas (Controlador)
Route::post('/invoices/upload', [InvoiceController::class, 'upload']);

// 2. Ruta para listar las facturas en el Dashboard
Route::get('/invoices', function () {
    return response()->json(Invoice::orderBy('created_at', 'desc')->get());
});
