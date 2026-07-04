<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AI Invoicer - Dashboard</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="bg-slate-900 text-slate-100 min-h-screen font-sans">

    <div class="container mx-auto px-4 py-8">
        <header class="flex justify-between items-center mb-10 border-b border-slate-800 pb-5">
            <div>
                <h1
                    class="text-3xl font-extrabold text-transparent bg-clip-text bg-gradient-to-r from-cyan-400 to-blue-500">
                    AI Invoicer
                </h1>
                <p class="text-slate-400 text-sm">Gestión de facturas asíncrona con Inteligencia Artificial</p>
            </div>
            <div
                class="bg-slate-800 px-4 py-2 rounded-full border border-slate-700 text-xs font-semibold text-cyan-400">
                ● Laravel 13 + Python FastAPI
            </div>
        </header>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <div class="lg:col-span-1">
                <div class="bg-slate-800 p-6 rounded-2xl border border-slate-700 shadow-xl sticky top-8">
                    <h2 class="text-lg font-bold mb-4 flex items-center gap-2 text-slate-200">
                        📁 Subir Nueva Factura
                    </h2>

                    <form id="uploadForm" class="space-y-4">
                        <div id="dropZone"
                            class="border-2 border-dashed border-slate-600 hover:border-cyan-500 rounded-xl p-8 text-center cursor-pointer transition bg-slate-850 flex flex-col items-center justify-center min-h-[200px]">
                            <svg class="w-12 h-12 text-slate-400 mb-3" fill="none" stroke="currentColor"
                                viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12">
                                </path>
                            </svg>
                            <p class="text-sm text-slate-300 font-medium">Arrastra tu factura aquí</p>
                            <p class="text-xs text-slate-500 mt-1">Soporta PDF, PNG, JPG</p>
                            <input type="file" id="fileInput" name="invoice" class="hidden"
                                accept=".pdf,.png,.jpg,.jpeg">
                        </div>
                        <button type="submit"
                            class="w-full bg-gradient-to-r from-cyan-500 to-blue-600 hover:from-cyan-600 hover:to-blue-700 text-white font-semibold py-3 px-4 rounded-xl shadow-lg transition transform active:scale-95 text-sm">
                            Procesar con IA
                        </button>
                    </form>
                    <div id="uploadStatus" class="mt-4 text-xs font-medium text-center hidden"></div>
                </div>
            </div>

            <div class="lg:col-span-2">
                <div class="bg-slate-800 p-6 rounded-2xl border border-slate-700 shadow-xl">
                    <div class="flex justify-between items-center mb-6">
                        <h2 class="text-lg font-bold text-slate-200 flex items-center gap-2">
                            📊 Facturas Registradas
                        </h2>
                        <button onclick="fetchInvoices()" class="text-xs text-cyan-400 hover:underline">🔄
                            Actualizar</button>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr class="border-b border-slate-700 text-slate-400 text-xs uppercase tracking-wider">
                                    <th class="py-3 px-4">Proveedor</th>
                                    <th class="py-3 px-4">Total</th>
                                    <th class="py-3 px-4">Impuestos</th>
                                    <th class="py-3 px-4">Estado</th>
                                    <th class="py-3 px-4">Notas de la IA</th>
                                </tr>
                            </thead>
                            <tbody id="invoiceTableBody" class="text-sm divide-y divide-slate-750">
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        const dropZone = document.getElementById('dropZone');
        const fileInput = document.getElementById('fileInput');
        const uploadForm = document.getElementById('uploadForm');
        const uploadStatus = document.getElementById('uploadStatus');

        // Trigger click al hacer click en la zona
        dropZone.addEventListener('click', () => fileInput.click());

        // Eventos Drag & Drop
        ['dragover', 'dragleave', 'drop'].forEach(eventName => {
            dropZone.addEventListener(eventName, e => e.preventDefault());
        });

        dropZone.addEventListener('drop', (e) => {
            if (e.dataTransfer.files.length) {
                fileInput.files = e.dataTransfer.files;
                dropZone.querySelector('p').innerText = e.dataTransfer.files[0].name;
            }
        });

        fileInput.addEventListener('change', () => {
            if (fileInput.files.length) dropZone.querySelector('p').innerText = fileInput.files[0].name;
        });

        // Enviar formulario mediante fetch (AJAX)
        uploadForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            if (!fileInput.files.length) return alert('Por favor selecciona un archivo primero');

            const formData = new FormData();
            formData.append('invoice', fileInput.files[0]);

            uploadStatus.classList.remove('hidden', 'text-red-400', 'text-green-400');
            uploadStatus.classList.add('text-cyan-400');
            uploadStatus.innerText = 'Subiendo factura...';

            try {
                const response = await fetch('/api/invoices/upload', {
                    method: 'POST',
                    headers: { 'Accept': 'application/json' },
                    body: formData
                });

                const data = await response.json();
                if (response.ok) {
                    uploadStatus.className = 'mt-4 text-xs font-medium text-center text-green-400';
                    uploadStatus.innerText = '¡Subida con éxito! Procesando asíncronamente...';

                    // Limpiar el input para permitir nuevas subidas
                    uploadForm.reset();
                    dropZone.querySelector('p').innerText = "Arrastra tu factura aquí";

                    fetchInvoices(); // Refrescar la tabla instantáneamente
                } else {
                    throw new Error(data.message || 'Error en la subida');
                }
            } catch (err) {
                uploadStatus.className = 'mt-4 text-xs font-medium text-center text-red-400';
                uploadStatus.innerText = err.message;
            }
        });

        // Consultar facturas de la API y pintar la tabla
        async function fetchInvoices() {
            try {
                // Agregamos un timestamp (?t=...) para romper la caché del navegador de forma agresiva
                const response = await fetch('/api/invoices?t=' + new Date().getTime());
                const invoices = await response.json();
                const tbody = document.getElementById('invoiceTableBody');
                tbody.innerHTML = '';

                invoices.forEach(inv => {
                    let statusBadge = '';
                    if (inv.status === 'processing') {
                        statusBadge = '<span class="px-2 py-1 bg-yellow-500/20 text-yellow-400 rounded-md text-xs font-medium animate-pulse">Procesando</span>';
                    } else if (inv.status === 'approved') {
                        statusBadge = '<span class="px-2 py-1 bg-green-500/20 text-green-400 rounded-md text-xs font-medium">Aprobado</span>';
                    } else {
                        statusBadge = '<span class="px-2 py-1 bg-red-500/20 text-red-400 rounded-md text-xs font-medium">Fallido</span>';
                    }

                    tbody.innerHTML += `
                            <tr class="hover:bg-slate-750/40 transition">
                                <td class="py-4 px-4 font-medium text-slate-200">${inv.provider_name || '<span class="text-slate-600">Pendiente</span>'}</td>
                                <td class="py-4 px-4 font-mono text-slate-300">${inv.total_amount ? '$' + parseFloat(inv.total_amount).toFixed(2) : '-'}</td>
                                <td class="py-4 px-4 font-mono text-slate-400">${inv.tax_amount ? '$' + parseFloat(inv.tax_amount).toFixed(2) : '-'}</td>
                                <td class="py-4 px-4">${statusBadge}</td>
                                <td class="py-4 px-4 text-xs text-slate-400 max-w-xs truncate" title="${inv.ai_notes || ''}">${inv.ai_notes || 'Esperando lectura de IA...'}</td>
                            </tr>
                        `;
                });
            } catch (err) {
                console.error("Error cargando facturas", err);
            }
        }

        // Carga inicial al abrir la página
        fetchInvoices();

        // Auto-refresco inteligente cada 3 segundos
        setInterval(fetchInvoices, 3000);
    </script>
</body>

</html>