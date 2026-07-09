<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Exception;

class BrowserlessService
{
    protected $apiKey;
    protected $baseUrl;
    protected $timeout;

    public function __construct()
    {
        $this->apiKey = config('browserless.api_key');
        $this->baseUrl = config('browserless.base_url');
        $this->timeout = config('browserless.timeout');
    }

    /**
     * Generate PDF from HTML content
     *
     * @param string $html HTML content
     * @param array $options PDF options (format, margin, etc.)
     * @return string|false PDF content or false on error
     */
    public function generatePDF(string $html, array $options = [])
    {
        try {
            $url = "{$this->baseUrl}/pdf?token={$this->apiKey}";

            // El endpoint /pdf exige las opciones (format, margin, printBackground...)
            // anidadas bajo la clave "options"; al nivel raíz devuelve 400.
            $payload = ['html' => $html];
            if (!empty($options)) {
                $payload['options'] = $options;
            }

            $response = Http::timeout($this->timeout)
                ->post($url, $payload);

            if ($response->successful()) {
                return $response->body();
            }

            Log::error('Browserless PDF Error', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            return false;
        } catch (Exception $e) {
            Log::error('Browserless PDF Exception', ['error' => $e->getMessage()]);
            return false;
        }
    }

    /**
     * Generate PDF from URL
     *
     * @param string $url URL to convert to PDF
     * @param array $options PDF options
     * @return string|false PDF content or false on error
     */
    public function generatePDFFromUrl(string $url, array $options = [])
    {
        try {
            $endpoint = "{$this->baseUrl}/pdf?token={$this->apiKey}";

            // Las opciones del PDF van anidadas bajo "options" (ver generatePDF).
            $payload = ['url' => $url];
            if (!empty($options)) {
                $payload['options'] = $options;
            }

            $response = Http::timeout($this->timeout)
                ->post($endpoint, $payload);

            if ($response->successful()) {
                return $response->body();
            }

            Log::error('Browserless PDF from URL Error', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            return false;
        } catch (Exception $e) {
            Log::error('Browserless PDF from URL Exception', ['error' => $e->getMessage()]);
            return false;
        }
    }

    /**
     * Generate screenshot from HTML content
     *
     * @param string $html HTML content
     * @param array $options Screenshot options
     * @return string|false Image content or false on error
     */
    public function takeScreenshot(string $html, array $options = [])
    {
        try {
            $url = "{$this->baseUrl}/screenshot?token={$this->apiKey}";

            // El endpoint /screenshot también espera las opciones bajo "options".
            $payload = ['html' => $html];
            if (!empty($options)) {
                $payload['options'] = $options;
            }

            $response = Http::timeout($this->timeout)
                ->post($url, $payload);

            if ($response->successful()) {
                return $response->body();
            }

            Log::error('Browserless Screenshot Error', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            return false;
        } catch (Exception $e) {
            Log::error('Browserless Screenshot Exception', ['error' => $e->getMessage()]);
            return false;
        }
    }

    /**
     * Take screenshot from URL
     *
     * @param string $url URL to screenshot
     * @param array $options Screenshot options
     * @return string|false Image content or false on error
     */
    public function takeScreenshotFromUrl(string $url, array $options = [])
    {
        try {
            $endpoint = "{$this->baseUrl}/screenshot?token={$this->apiKey}";

            $payload = ['url' => $url];
            if (!empty($options)) {
                $payload['options'] = $options;
            }

            $response = Http::timeout($this->timeout)
                ->post($endpoint, $payload);

            if ($response->successful()) {
                return $response->body();
            }

            Log::error('Browserless Screenshot from URL Error', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            return false;
        } catch (Exception $e) {
            Log::error('Browserless Screenshot from URL Exception', ['error' => $e->getMessage()]);
            return false;
        }
    }

    /**
     * Get account usage statistics
     *
     * @return array|false Usage data or false on error
     */
    public function getUsageStats()
    {
        try {
            $url = "{$this->baseUrl}/stats?token={$this->apiKey}";

            $response = Http::timeout($this->timeout)->get($url);

            if ($response->successful()) {
                return $response->json();
            }

            Log::error('Browserless Stats Error', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            return false;
        } catch (Exception $e) {
            Log::error('Browserless Stats Exception', ['error' => $e->getMessage()]);
            return false;
        }
    }

    /**
     * Check if API key is valid
     *
     * @return bool
     */
    public function isValid()
    {
        return !empty($this->apiKey) && $this->sendTestRequest() !== false;
    }

    /**
     * Perform a lightweight Browserless request to verify connectivity.
     *
     * @return bool
     */
    public function sendTestRequest()
    {
        try {
            $url = "{$this->baseUrl}/pdf?token={$this->apiKey}";
            $payload = ['html' => '<html><body>Browserless connection test</body></html>'];

            $response = Http::timeout($this->timeout)
                ->post($url, $payload);

            return $response->successful();
        } catch (Exception $e) {
            Log::error('Browserless Test Request Exception', ['error' => $e->getMessage()]);
            return false;
        }
    }
}
