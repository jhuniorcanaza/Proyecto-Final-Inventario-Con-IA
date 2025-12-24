<?php
// Configuración de Gemini API
// No guardes claves reales en el repositorio. Usa variables de entorno.
// En Windows (XAMPP), puedes definir GEMINI_API_KEY en el entorno del sistema.

function getGeminiApiKey(): string {
    // 1) Intentar leer desde variable de entorno
    $envKey = getenv('GEMINI_API_KEY');
    if ($envKey && trim($envKey) !== '') {
        return trim($envKey);
    }
    // 2) Fallback: leer desde archivo local app/config/gemini.key
    $keyFile = __DIR__ . DIRECTORY_SEPARATOR . 'gemini.key';
    if (is_file($keyFile)) {
        $fileKey = trim(@file_get_contents($keyFile));
        if ($fileKey !== '') {
            return $fileKey;
        }
    }
    // 3) Sin clave -> devolver vacío, se usará el procesamiento local
    return '';
}

function getGeminiModel(): string {
    // Modelo recomendado para latencia/costo: gemini-1.5-flash
    // Cambia a 'gemini-1.5-pro' si necesitas respuestas más elaboradas
    return 'gemini-1.5-flash-latest';
}

function getGeminiEndpoint(string $model): string {
    // Endpoint de la API Generative Language (v1beta)
    // Documentación: https://ai.google.dev/docs/api/rest
    return "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent";
}
