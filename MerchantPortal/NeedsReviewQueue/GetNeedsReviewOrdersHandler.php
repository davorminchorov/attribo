<?php

namespace MerchantPortal\NeedsReviewQueue;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use MerchantPortal\Order;

final readonly class GetNeedsReviewOrdersHandler
{
    public function handle(GetNeedsReviewOrdersQuery $query): LengthAwarePaginator
    {
        return Order::query()
            ->where('workspace_id', $query->workspaceId)
            ->where('needs_review', true)
            ->latest()
            ->paginate(
                perPage: $query->perPage,
                page: $query->page
            );
    }
}
