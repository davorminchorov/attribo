<?php

namespace MerchantPortal\Reporting;

use App\Bus\QueryBus;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class GetAffiliateMetricsController extends Controller
{
    public function __construct(
        private QueryBus $queryBus,
        private AffiliateMetricsTransformer $transformer
    ) {}

    public function __invoke(Request $request): JsonResponse
    {
        $metrics = $this->queryBus->ask(
            new GetAffiliateMetricsQuery($request->user()->workspace_id)
        );

        return new JsonResponse($this->transformer->transformMany($metrics));
    }
}
