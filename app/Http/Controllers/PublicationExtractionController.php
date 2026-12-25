<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PublicationExtractionController extends Controller
{
    public function __invoke(Request $request, AdminFormAutofillController $controller): JsonResponse
    {
        return $controller->extract($request, 'publications');
    }
}
