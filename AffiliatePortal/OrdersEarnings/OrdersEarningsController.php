<?php

namespace AffiliatePortal\OrdersEarnings;

use AffiliatePortal\Affiliate;
use AffiliatePortal\CommissionEntry;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrdersEarningsController extends Controller
{
    public function earnings(Request $request): JsonResponse
    {
        $user = $request->user();
        $affiliate = Affiliate::query()
            ->where('user_id', $user->id)
            ->firstOrFail();

        $earnings = CommissionEntry::query()
            ->where('affiliate_id', $affiliate->id)
            ->with(['order' => function ($query): void {
                $query->select('id', 'external_id', 'total_denars', 'occurred_at');
            }])
            ->latest('occurred_at')
            ->paginate(20)
            ->through(fn ($entry): array => [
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
