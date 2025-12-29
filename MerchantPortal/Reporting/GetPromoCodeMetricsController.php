<?php

namespace MerchantPortal\Reporting;

use App\Bus\QueryBus;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class GetPromoCodeMetricsController extends Controller
{
    public function __construct(
        private QueryBus $queryBus,
        private PromoCodeMetricsTransformer $transformer
    ) {}

    public function __invoke(Request $request): JsonResponse
    {
        $metrics = $this->queryBus->ask(
            new GetPromoCodeMetricsQuery($request->user()->workspace_id)
        );

        return new JsonResponse($this->transformer->transformMany($metrics));
    }
}
