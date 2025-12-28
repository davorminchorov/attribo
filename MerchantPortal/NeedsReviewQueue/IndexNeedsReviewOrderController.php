<?php

namespace MerchantPortal\NeedsReviewQueue;

use App\Bus\QueryBus;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class IndexNeedsReviewOrderController extends Controller
{
    public function __construct(
        private QueryBus $queryBus
    ) {}

    public function __invoke(Request $request): JsonResponse
    {
        $orders = $this->queryBus->ask(
            new GetNeedsReviewOrdersQuery(
                workspaceId: $request->user()->workspace_id,
                page: $request->get('page', 1),
                perPage: $request->get('per_page', 15)
            )
        );

        return new JsonResponse($orders);
    }
}
