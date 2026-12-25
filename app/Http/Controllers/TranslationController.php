<?php

namespace App\Http\Controllers;

use App\Services\TranslationService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;

class TranslationController extends Controller
{
    public function translate(Request $request, TranslationService $service): JsonResponse
    {
        $data = $request->validate([
            'source' => 'required|in:en,uz',
            'target' => 'required|in:en,uz|different:source',
            'texts' => 'required|array|list|min:1|max:5',
            'texts.*' => 'required|string|max:5000',
        ]);

        try {
            $translations = $service->translate(
                $data['texts'], $data['source'], $data['target']
            );

            return response()->json(['translations' => $translations]);
        } catch (ConnectionException | RequestException | RuntimeException $e) {
            return response()->json([
                'message' => __('Translation service is unavailable. Check the API settings or enter translations manually.'),
            ], 503);
        }
    }
}
