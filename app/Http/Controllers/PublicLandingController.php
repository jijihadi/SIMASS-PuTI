<?php

namespace App\Http\Controllers;

use App\Services\PublicServiceHealthService;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class PublicLandingController extends Controller
{
    public function __construct(
        private readonly PublicServiceHealthService $healthService,
    ) {}

    public function index(): View
    {
        $snapshot = $this->healthService->getSnapshot();

        return view('pages.landing.index', compact('snapshot'));
    }

    public function snapshot(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => $this->healthService->getSnapshot(),
        ]);
    }
}
