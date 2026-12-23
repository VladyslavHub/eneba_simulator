<?php

namespace App\Http\Controllers;

use App\Models\HomepageBlock;
use App\Services\Homepage\BannerService;
use App\Services\Homepage\BestSellersService;
use App\Services\Homepage\DealsService;
use App\Services\Homepage\GenresService;
use Illuminate\Http\JsonResponse;

class HomepageController extends Controller
{
    /** Which blocks to show and in what order. Each block loads its content separately. */
    public function index(): JsonResponse
    {
        return response()->json(['data' => HomepageBlock::orderBy('position')->get(['type', 'title'])]);
    }

    public function banner(BannerService $service): JsonResponse
    {
        return response()->json(['data' => $service->content()]);
    }

    public function bestSellers(BestSellersService $service): JsonResponse
    {
        return response()->json(['data' => $service->products()]);
    }

    public function deals(DealsService $service): JsonResponse
    {
        return response()->json(['data' => $service->products()]);
    }

    public function genres(GenresService $service): JsonResponse
    {
        return response()->json(['data' => $service->genres()]);
    }
}
