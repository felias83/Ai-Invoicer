# AI Invoicer

**AI Invoicer** es una plataforma web moderna y asíncrona diseñada para la gestión y procesamiento automatizado de facturas utilizando Inteligencia Artificial. Permite a los usuarios subir facturas en formato PDF o imágenes (JPG, PNG) para extraer automáticamente información clave de manera estructurada en cuestión de segundos.

---

## 🚀 ¿Cómo funciona? (Flujo del Sistema)

1. **Carga del archivo:** El usuario sube una factura arrastrándola o seleccionándola en el área interactiva *Drag & Drop* del Dashboard.
2. **Cola de procesamiento:** El backend de Laravel almacena físicamente el documento en el almacenamiento local y despacha un trabajo asíncrono (`ProcessInvoiceAI`) en una cola gestionada por **Redis**.
3. **Análisis por IA (Gemini):**
   - El trabajo en segundo plano toma el documento (convertido a `base64` o transmitido como archivo) y realiza una consulta directa al modelo **Gemini 2.5 Flash** (o mediante el microservicio alternativo de FastAPI utilizando el SDK de Google GenAI).
   - Se le solicita a la IA extraer el nombre del proveedor (`provider_name`), el monto total (`total_amount`), impuestos (`tax_amount`) y un resumen breve de los artículos comprados (`ai_notes`) en formato JSON estructurado.
4. **Base de Datos:** Los datos devueltos por Gemini son parseados y actualizados en la base de datos **PostgreSQL**, marcando la factura como "Aprobada" o "Fallida" si ocurre algún error.
5. **Actualización en Tiempo Real:** El Dashboard del cliente realiza peticiones periódicas (*polling* de 3 segundos) para actualizar el estado del documento en la tabla sin necesidad de recargar la página.

---

## 🛠️ Stack Tecnológico

El proyecto está diseñado bajo una arquitectura de microservicios contenerizada mediante **Docker (Laravel Sail)**:

### Backend & Servicios
* **[Laravel 13](https://laravel.com):** Framework de PHP 8.3/8.5 principal para gestionar rutas, subidas de archivos, base de datos y la cola de procesos.
* **[Redis](https://redis.io):** Gestor de colas en segundo plano para asegurar que el procesamiento de las facturas no bloquee al servidor web.
* **[PostgreSQL 18](https://www.postgresql.org):** Base de datos relacional para guardar el histórico de facturas, montos y estados.
* **[FastAPI (Python 3.12)](https://fastapi.tiangolo.com):** Microservicio alternativo en la carpeta `ai-processor/` que implementa el SDK oficial de **Google GenAI** (`gemini-1.5-flash`).

### Inteligencia Artificial
* **[Google Gemini API](https://ai.google.dev):** Modelos `gemini-2.5-flash` y `gemini-1.5-flash` utilizados para la lectura inteligente de facturas y el formateo de datos.

### Frontend
* **HTML5 / JavaScript (Vanilla):** Lógica interactiva para la carga con *Drag & Drop*, consultas asíncronas vía `Fetch API` y auto-refresco dinámico.
* **TailwindCSS v4.0:** Diseño visual moderno y oscuro con efecto de gradientes de color.

---

## 📂 Estructura Principal del Proyecto

* **[app/Http/Controllers/InvoiceController.php](file:///\\wsl.localhost/Ubuntu/home/fer/programacion/portafolio/ai-invoicer/app/Http/Controllers/InvoiceController.php):** Valida la subida de archivos y delega el proceso a la cola.
* **[app/Jobs/ProcessInvoiceAI.php](file:///\\wsl.localhost/Ubuntu/home/fer/programacion/portafolio/ai-invoicer/app/Jobs/ProcessInvoiceAI.php):** Tarea asíncrona que consume la API de Gemini mediante peticiones HTTP directas y guarda el resultado estructurado.
* **[ai-processor/](file:///\\wsl.localhost/Ubuntu/home/fer/programacion/portafolio/ai-invoicer/ai-processor):** Microservicio escrito en Python con FastAPI para procesamiento alternativo o complementario con el SDK oficial de Gemini.
* **[resources/views/dashboard.blade.php](file:///\\wsl.localhost/Ubuntu/home/fer/programacion/portafolio/ai-invoicer/resources/views/dashboard.blade.php):** Dashboard interactivo de usuario para subir documentos y visualizar la tabla de facturas procesadas.
* **[compose.yaml](file:///\\wsl.localhost/Ubuntu/home/fer/programacion/portafolio/ai-invoicer/compose.yaml):** Orquestador de Docker que define los contenedores de Laravel, PostgreSQL, Redis y la API en Python.

---

## ⚙️ Configuración e Instalación Local

### Requisitos Previos
* Docker y Docker Compose
* Una API Key de Google Gemini (puedes obtenerla gratis en Google AI Studio)

### Paso 1: Configurar Variables de Entorno
Copia el archivo `.env.example` como `.env` e introduce tus credenciales de base de datos y tu API Key de Gemini:

```env
DB_CONNECTION=pgsql
DB_HOST=pgsql
DB_PORT=5432
DB_DATABASE=laravel
DB_USERNAME=sail
DB_PASSWORD=password

QUEUE_CONNECTION=redis
REDIS_HOST=redis

GEMINI_API_KEY=tu_api_key_aqui
```

### Paso 2: Iniciar Contenedores (Docker Sail)
Inicia los servicios en segundo plano:
```bash
./vendor/bin/sail up -d
```

### Paso 3: Instalar Dependencias y Ejecutar Migraciones
Ejecuta las migraciones dentro del contenedor de Laravel:
```bash
./vendor/bin/sail artisan migrate
```

### Paso 4: Iniciar el Procesador de Colas y Servidor de Frontend
Para que las facturas se procesen asíncronamente, inicia el escuchador de colas de Laravel:
```bash
./vendor/bin/sail artisan queue:listen
```

En otra terminal, corre el servidor de desarrollo de Vite para compilar los assets (TailwindCSS):
```bash
./vendor/bin/sail npm run dev
```

---

## 📈 Próximas Mejoras
- [ ] Implementar autenticación completa de usuarios.
- [ ] Exportación de datos extraídos en formatos CSV/Excel.
- [ ] Gráficos analíticos mensuales de gastos y proveedores utilizando Chart.js.
