<?php

namespace MerchantPortal\UnattributedOrdersQueue;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use MerchantPortal\Order;

final readonly class GetUnattributedOrdersHandler
{
    public function handle(GetUnattributedOrdersQuery $query): LengthAwarePaginator
    {
        return Order::query()
            ->where('workspace_id', $query->workspaceId)
            ->where('attribution_status', 'unattributed')
            ->latest()
            ->paginate(
                perPage: $query->perPage,
                page: $query->page
            );
    }
}
