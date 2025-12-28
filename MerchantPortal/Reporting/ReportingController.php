<?php

namespace MerchantPortal\Reporting;

use App\Bus\QueryBus;
use App\Http\Controllers\Controller;
use App\Time\ClockInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportingController extends Controller
{
    public function __construct(
        private readonly QueryBus $queryBus,
        private readonly ClockInterface $clock,
    ) {}

    public function summary(Request $request): JsonResponse
    {
        $summary = $this->queryBus->ask(
            new GetWorkspaceSummaryQuery($request->user()->workspace_id)
        );

        return new JsonResponse([
            'revenue' => $summary->revenue,
            'commission_owed' => $summary->commissionOwed,
            'usage_count' => $summary->usageCount,
        ]);
    }

    public function affiliateMetrics(Request $request): JsonResponse
    {
        $metrics = $this->queryBus->ask(
            new GetAffiliateMetricsQuery($request->user()->workspace_id)
        );

        return new JsonResponse(array_map(fn ($metric): array => [
            'id' => $metric->id,
            'display_name' => $metric->displayName,
            'revenue' => $metric->revenue,
            'commission_owed' => $metric->commissionOwed,
            'usage_count' => $metric->usageCount,
        ], $metrics));
    }

    public function promoCodeMetrics(Request $request): JsonResponse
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

    public function exportCommissions(Request $request): StreamedResponse
    {
        $headers = [
            'Content-type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename=commissions-export-'.$this->clock->now()->format('Y-m-d').'.csv',
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        $affiliates = $this->queryBus->ask(
            new ExportCommissionsQuery($request->user()->workspace_id)
        );

        $callback = function () use ($affiliates): void {
            $file = fopen('php://output', 'w');
            fputcsv($file, ['Affiliate ID', 'Affiliate Name', 'Total Owed (Denars)']);

            foreach ($affiliates as $affiliate) {
                fputcsv($file, [
                    $affiliate['id'],
                    $affiliate['display_name'],
                    $affiliate['total_commission'],
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }
}
