<?php
declare(strict_types=1);

namespace App\Services;

use App\Config\AppConfig;

class AIServiceClient
{
    private string $baseUrl;
    private string $secret;
    private int $timeout;

    public function __construct()
    {
        $this->baseUrl = rtrim((string) AppConfig::get('AI_SERVICE_URL', 'http://127.0.0.1:8000'), '/');
        $this->secret  = (string) AppConfig::get('AI_SERVICE_SECRET', '');
        $this->timeout = (int) AppConfig::get('AI_TIMEOUT_SECONDS', 30);
    }

    public function checkHealth(): array
    {
        return $this->request('GET', '/health');
    }

    public function assessImage(string $filePath, string $cancerCode, string $modelKey, string $modality): array
    {
        if (!is_file($filePath)) {
            throw new \RuntimeException('Medical image file not found for AI processing.');
        }

        $cfile = new \CURLFile($filePath, mime_content_type($filePath) ?: 'image/jpeg', basename($filePath));
        $postFields = [
            'file'        => $cfile,
            'cancer_type' => $cancerCode,
            'model_key'   => $modelKey,
            'modality'    => $modality,
        ];

        return $this->request('POST', '/api/v1/assess/custom', $postFields, true);
    }

    public function parsePdfReport(string $filePath): array
    {
        if (!is_file($filePath)) {
            throw new \RuntimeException('PDF report file not found.');
        }

        $cfile = new \CURLFile($filePath, 'application/pdf', basename($filePath));
        return $this->request('POST', '/api/v1/documents/parse-pdf', ['file' => $cfile], true);
    }

    private function request(string $method, string $endpoint, array $payload = [], bool $isMultipart = false): array
    {
        if (!function_exists('curl_init')) {
            throw new \RuntimeException('PHP cURL extension is required for AI service communication.');
        }

        $ch = curl_init($this->baseUrl . $endpoint);
        $headers = [
            'X-AI-Service-Token: ' . $this->secret,
            'Accept: application/json',
        ];

        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => $this->timeout,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_HTTPHEADER     => $headers,
        ]);

        if ($method === 'POST') {
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $isMultipart ? $payload : json_encode($payload));
        }

        $response = curl_exec($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErr  = curl_error($ch);
        curl_close($ch);

        if ($response === false) {
            throw new \RuntimeException('AI Service unavailable: ' . ($curlErr ?: 'Connection failed'));
        }

        $decoded = json_decode($response, true);
        if (!is_array($decoded)) {
            throw new \RuntimeException("Invalid response from AI Service (HTTP $httpCode).");
        }

        if ($httpCode >= 400) {
            $msg = $decoded['detail'] ?? $decoded['error'] ?? "AI Service returned error HTTP $httpCode";
            throw new \RuntimeException((string) $msg);
        }

        return $decoded;
    }
}

