<?php

namespace MerchantPortal\Reporting;

use App\Bus\QueryBus;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class GetPromoCodeMetricsController extends Controller
{
    public function __construct(
        private QueryBus $queryBus
    ) {}

    public function __invoke(Request $request): JsonResponse
    {
        $metrics = $this->queryBus->ask(
            new GetPromoCodeMetricsQuery($request->user()->workspace_id)
        );

        return new JsonResponse(array_map(fn ($metric): array => [
            'id' => $metric->id,
            'code' => $metric->code,
            'affiliate_name' => $metric->affiliateName,
            'revenue' => $metric->revenue,
            'commission_owed' => $metric->commissionOwed,
            'usage_count' => $metric->usageCount,
        ], $metrics));
    }
}
