<?php

namespace MerchantPortal\Reporting;

use App\Http\Controllers\Controller;
use App\Models\Affiliate;
use App\Models\CommissionEntry;
use App\Models\Order;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use MerchantPortal\PromoCodeManagement\MerchantPortalPromoCode;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MerchantPortalReportingController extends Controller
{
    public function summary(Request $request): JsonResponse
    {
        $revenue = Order::query()
            ->where('attribution_status', 'attributed')
            ->sum('total_denars');

        $commissionOwed = CommissionEntry::query()
            ->sum('amount_denars');

        $usageCount = Order::query()
            ->where('attribution_status', 'attributed')
            ->count();

        return response()->json([
            'revenue' => (int) $revenue,
            'commission_owed' => (int) $commissionOwed,
            'usage_count' => $usageCount,
        ]);
    }

    public function affiliateMetrics(Request $request): JsonResponse
    {
        $metrics = Affiliate::query()
            ->withSum('commissionEntries as total_commission', 'amount_denars')
            ->withCount(['orderAttributions as usage_count'])
            ->get()
            ->map(function ($affiliate) {
                // Revenue for this affiliate
                $revenue = Order::query()
                    ->whereHas('attribution', fn ($q) => $q->where('affiliate_id', $affiliate->id))
                    ->sum('total_denars');

                return [
                    'id' => $affiliate->id,
                    'display_name' => $affiliate->display_name,
                    'revenue' => (int) $revenue,
                    'commission_owed' => (int) ($affiliate->total_commission ?? 0),
                    'usage_count' => $affiliate->usage_count,
                ];
            });

        return response()->json($metrics);
    }

    public function promoCodeMetrics(Request $request): JsonResponse
    {
        $metrics = MerchantPortalPromoCode::query()
            ->withCount('attributions as usage_count')
            ->get()
            ->map(function ($promoCode) {
                $revenue = Order::query()
                    ->whereHas('attribution', fn ($q) => $q->where('promo_code_id', $promoCode->id))
                    ->sum('total_denars');

                $commission = CommissionEntry::query()
                    ->whereHas('order.attribution', fn ($q) => $q->where('promo_code_id', $promoCode->id))
                    ->sum('amount_denars');

                return [
                    'id' => $promoCode->id,
                    'code' => $promoCode->code,
                    'affiliate_name' => $promoCode->affiliate->display_name,
                    'revenue' => (int) $revenue,
                    'commission_owed' => (int) $commission,
                    'usage_count' => $promoCode->usage_count,
                ];
            });

        return response()->json($metrics);
    }

    public function exportCommissions(Request $request): StreamedResponse
    {
        $headers = [
            'Content-type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename=commissions-export-'.now()->format('Y-m-d').'.csv',
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        $callback = function () {
            $file = fopen('php://output', 'w');
            fputcsv($file, ['Affiliate ID', 'Affiliate Name', 'Total Owed (Denars)']);

            $affiliates = Affiliate::query()
                ->withSum('commissionEntries as total_commission', 'amount_denars')
                ->get();

            foreach ($affiliates as $affiliate) {
                fputcsv($file, [
                    $affiliate->id,
                    $affiliate->display_name,
                    (int) ($affiliate->total_commission ?? 0),
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }
}
