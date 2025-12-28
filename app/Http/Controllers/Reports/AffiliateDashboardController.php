<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use App\Models\Affiliate;
use App\Models\CommissionEntry;
use App\Models\PromoCode;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AffiliateDashboardController extends Controller
{
    public function summary(Request $request): JsonResponse
    {
        $user = $request->user();
        $affiliate = Affiliate::query()
            ->where('user_id', $user->id)
            ->firstOrFail();

        $totalOwed = CommissionEntry::query()
            ->where('affiliate_id', $affiliate->id)
            ->sum('amount_denars');

        $activeCodes = PromoCode::query()
            ->where('affiliate_id', $affiliate->id)
            ->where('status', 'active')
            ->pluck('code');

        return response()->json([
            'total_owed' => (int) $totalOwed,
            'active_codes' => $activeCodes,
        ]);
    }

    public function earnings(Request $request): JsonResponse
    {
        $user = $request->user();
        $affiliate = Affiliate::query()
            ->where('user_id', $user->id)
            ->firstOrFail();

        $earnings = CommissionEntry::query()
            ->where('affiliate_id', $affiliate->id)
            ->with(['order' => function ($query) {
                $query->select('id', 'external_id', 'total_denars', 'occurred_at');
            }])
            ->latest('occurred_at')
            ->paginate(20)
            ->through(fn ($entry) => [
                'id' => $entry->id,
                'order_external_id' => $entry->order?->external_id,
                'order_total' => $entry->order?->total_denars,
                'amount' => $entry->amount_denars,
                'type' => $entry->type,
                'reason' => $entry->reason,
                'occurred_at' => $entry->occurred_at,
            ]);

        return response()->json($earnings);
    }
}
