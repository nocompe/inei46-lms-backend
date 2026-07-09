<?php

namespace App\Http\Controllers;

use App\Services\BrowserlessService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class BrowserlessController extends Controller
{
    /**
     * Generate PDF from HTML
     *
     * @param Request $request
     * @return Response
     */
    public function generatePDF(Request $request, BrowserlessService $browserless)
    {
        $validated = $request->validate([
            'html' => 'required|string',
            'format' => 'nullable|string|in:A0,A1,A2,A3,A4,A5,A6,Letter,Legal,Tabloid,Ledger',
            'margin' => 'nullable|array',
            'printBackground' => 'nullable|boolean',
        ]);

        $options = [];
        if (isset($validated['format'])) {
            $options['format'] = $validated['format'];
        }
        if (isset($validated['margin'])) {
            $options['margin'] = $validated['margin'];
        }
        if (isset($validated['printBackground'])) {
            $options['printBackground'] = $validated['printBackground'];
        }

        $pdf = $browserless->generatePDF($validated['html'], $options);

        if ($pdf === false) {
            return response()->json(['error' => 'Failed to generate PDF'], 500);
        }

        return response($pdf, 200)
            ->header('Content-Type', 'application/pdf')
            ->header('Content-Disposition', 'attachment; filename="document.pdf"');
    }

    /**
     * Generate PDF from URL
     *
     * @param Request $request
     * @return Response
     */
    public function generatePDFFromUrl(Request $request, BrowserlessService $browserless)
    {
        $validated = $request->validate([
            'url' => 'required|url',
            'format' => 'nullable|string',
            'margin' => 'nullable|array',
            'printBackground' => 'nullable|boolean',
        ]);

        $options = [];
        if (isset($validated['format'])) {
            $options['format'] = $validated['format'];
        }
        if (isset($validated['margin'])) {
            $options['margin'] = $validated['margin'];
        }
        if (isset($validated['printBackground'])) {
            $options['printBackground'] = $validated['printBackground'];
        }

        $pdf = $browserless->generatePDFFromUrl($validated['url'], $options);

        if ($pdf === false) {
            return response()->json(['error' => 'Failed to generate PDF from URL'], 500);
        }

        return response($pdf, 200)
            ->header('Content-Type', 'application/pdf')
            ->header('Content-Disposition', 'attachment; filename="document.pdf"');
    }

    /**
     * Take screenshot from HTML
     *
     * @param Request $request
     * @return Response
     */
    public function takeScreenshot(Request $request, BrowserlessService $browserless)
    {
        $validated = $request->validate([
            'html' => 'required|string',
            'type' => 'nullable|string|in:png,jpeg,webp',
            'fullPage' => 'nullable|boolean',
            'quality' => 'nullable|integer|min:1|max:100',
            'width' => 'nullable|integer',
            'height' => 'nullable|integer',
        ]);

        $options = [];
        if (isset($validated['type'])) {
            $options['type'] = $validated['type'];
        }
        if (isset($validated['fullPage'])) {
            $options['fullPage'] = $validated['fullPage'];
        }
        if (isset($validated['quality'])) {
            $options['quality'] = $validated['quality'];
        }
        if (isset($validated['width'])) {
            $options['width'] = $validated['width'];
        }
        if (isset($validated['height'])) {
            $options['height'] = $validated['height'];
        }

        $screenshot = $browserless->takeScreenshot($validated['html'], $options);

        if ($screenshot === false) {
            return response()->json(['error' => 'Failed to take screenshot'], 500);
        }

        $type = $validated['type'] ?? 'png';
        $contentType = match ($type) {
            'jpeg' => 'image/jpeg',
            'webp' => 'image/webp',
            default => 'image/png',
        };

        return response($screenshot, 200)
            ->header('Content-Type', $contentType)
            ->header('Content-Disposition', 'attachment; filename="screenshot.' . $type . '"');
    }

    /**
     * Take screenshot from URL
     *
     * @param Request $request
     * @return Response
     */
    public function takeScreenshotFromUrl(Request $request, BrowserlessService $browserless)
    {
        $validated = $request->validate([
            'url' => 'required|url',
            'type' => 'nullable|string|in:png,jpeg,webp',
            'fullPage' => 'nullable|boolean',
            'quality' => 'nullable|integer|min:1|max:100',
            'width' => 'nullable|integer',
            'height' => 'nullable|integer',
        ]);

        $options = [];
        if (isset($validated['type'])) {
            $options['type'] = $validated['type'];
        }
        if (isset($validated['fullPage'])) {
            $options['fullPage'] = $validated['fullPage'];
        }
        if (isset($validated['quality'])) {
            $options['quality'] = $validated['quality'];
        }
        if (isset($validated['width'])) {
            $options['width'] = $validated['width'];
        }
        if (isset($validated['height'])) {
            $options['height'] = $validated['height'];
        }

        $screenshot = $browserless->takeScreenshotFromUrl($validated['url'], $options);

        if ($screenshot === false) {
            return response()->json(['error' => 'Failed to take screenshot from URL'], 500);
        }

        $type = $validated['type'] ?? 'png';
        $contentType = match ($type) {
            'jpeg' => 'image/jpeg',
            'webp' => 'image/webp',
            default => 'image/png',
        };

        return response($screenshot, 200)
            ->header('Content-Type', $contentType)
            ->header('Content-Disposition', 'attachment; filename="screenshot.' . $type . '"');
    }

    /**
     * Get usage statistics
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function getUsageStats(BrowserlessService $browserless)
    {
        $stats = $browserless->getUsageStats();

        if ($stats === false) {
            return response()->json(['error' => 'Failed to retrieve usage stats'], 500);
        }

        return response()->json($stats);
    }

    /**
     * Test API connection
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function testConnection(BrowserlessService $browserless)
    {
        $isValid = $browserless->isValid();

        if ($isValid) {
            return response()->json([
                'status' => 'success',
                'message' => 'Browserless API connection is valid',
            ]);
        }

        return response()->json([
            'status' => 'error',
            'message' => 'Failed to connect to Browserless API',
        ], 500);
    }
}
