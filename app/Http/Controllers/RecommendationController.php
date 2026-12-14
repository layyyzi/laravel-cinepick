<?php

namespace App\Http\Controllers;

use App\Http\Requests\RecommendationRequest;
use App\Services\RecommendationService;

class RecommendationController
{
    public function __invoke(RecommendationRequest $request, RecommendationService $service)
    {
        if ($request->isMethod('post')) {
            $result = $service->recommend($request->validated());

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
