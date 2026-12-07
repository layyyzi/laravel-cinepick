<?php

namespace App\Http\Controllers;

use App\Http\Requests\RecommendationRequest;
use App\Services\RecommendationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class RecommendationController
{
    public function __invoke(RecommendationRequest $request, RecommendationService $service): View|RedirectResponse
    {
        if ($request->isMethod('post')) {
            $result = $service->recommend($request->validated());

            // Після POST переходимо на GET: оновлення сторінки не дублює запис.
            return redirect()->route('recommendations')->with('result', $result);
        }

        return view('recommendations', [
            'moods' => RecommendationService::MOODS,
            'genres' => RecommendationService::GENRES,
            'history' => $service->latestTen(),
            'result' => $request->session()->get('result'),
            'catalogCount' => count(config('movies')),
        ]);
    }
}
