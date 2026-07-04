from fastapi import FastAPI, HTTPException
from pydantic import BaseModel
import requests
import os
import json

# Importación segura para las versiones estables de Google GenAI
try:
    from google import genai
    from google.genai import types
except ImportError:
    # Fallback por si acaso
    import google.generativeai as genai
    types = None

app = FastAPI(title="AI Invoice Processor Real", version="2.1.0")

@app.post("/process-invoice")
async def process_invoice(payload: dict):
    # Usamos un dict genérico temporalmente para evitar cualquier conflicto de parseo inicial
    try:
        invoice_id = payload.get("invoice_id")
        file_path = payload.get("file_path")

        if not file_path:
            raise HTTPException(status_code=400, detail="Falta el file_path")

        # 1. Descargar el archivo desde el almacenamiento de Laravel
        file_url = f"http://host.docker.internal{file_path}"
        response = requests.get(file_url)
        if response.status_code != 200:
            raise HTTPException(status_code=400, detail="No se pudo obtener el archivo de la factura")

        # 2. Guardar temporalmente el archivo
        temp_file_path = f"temp_{os.path.basename(file_path)}"
        with open(temp_file_path, "wb") as f:
            f.write(response.content)

        # 3. Inicializar el cliente usando la nueva sintaxis oficial
        api_key = os.environ.get("GEMINI_API_KEY")
        client = genai.Client(api_key=api_key)

        # 4. Prompt de extracción
        prompt = "Analiza esta factura. Extrae el nombre del proveedor (provider_name), el monto total (total_amount) como número, y los impuestos (tax_amount) como número. Devuelve estrictamente un JSON válido con las llaves: provider_name, total_amount, tax_amount, ai_notes."

        # 5. Llamada multimodo (Funciona con la API moderna de Gemini 1.5)
        # Subimos el archivo temporal
        uploaded_file = client.files.upload(file=temp_file_path)
        
        chat_response = client.models.generate_content(
            model='gemini-1.5-flash',
            contents=[uploaded_file, prompt],
        )

        # Limpiar archivo temporal
        if os.path.exists(temp_file_path):
            os.remove(temp_file_path)

        # 6. Intentar limpiar la respuesta por si la IA añade texto extra
        response_text = chat_response.text.strip()
        if "```json" in response_text:
            response_text = response_text.split("```json")[1].split("```")[0].strip()
        elif "```" in response_text:
            response_text = response_text.split("```")[1].split("```")[0].strip()

        ai_data = json.loads(response_text)

        return {
            "provider_name": str(ai_data.get("provider_name", "Desconocido")),
            "total_amount": float(ai_data.get("total_amount", 0.0)),
            "tax_amount": float(ai_data.get("tax_amount", 0.0)),
            "ai_notes": str(ai_data.get("ai_notes", "Procesado correctamente por Gemini.")),
            "status": "approved"
        }

    except Exception as e:
        if 'temp_file_path' in locals() and os.path.exists(temp_file_path):
            os.remove(temp_file_path)
        raise HTTPException(status_code=500, detail=str(e))