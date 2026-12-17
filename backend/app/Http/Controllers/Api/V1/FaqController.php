<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Faq;
use Illuminate\Http\JsonResponse;

class FaqController extends Controller
{
    public function index(): JsonResponse
    {
        $items = Faq::where('is_active', true)
            ->orderBy('sort_order')
            ->get(['slug', 'question', 'answer'])
            ->map(fn (Faq $faq) => [
                'id' => $faq->slug,
                'question' => $faq->question,
                'answer' => $faq->answer,
            ])
            ->values();

        return response()->json([
            'items' => $items,
        ]);
    }
}
