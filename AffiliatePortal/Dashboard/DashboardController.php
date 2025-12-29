<?php

namespace AffiliatePortal\Dashboard;

use AffiliatePortal\Affiliate;
use App\Bus\QueryBus;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class DashboardController extends Controller
{
    public function __construct(
        private QueryBus $queryBus,
        private AffiliateDashboardTransformer $transformer
    ) {}

    public function __invoke(Request $request): JsonResponse
    {
        $user = $request->user();
        $affiliate = Affiliate::query()
            ->where('user_id', $user->id)
            ->firstOrFail();

        $dashboard = $this->queryBus->ask(
            new GetAffiliateDashboardQuery($affiliate->id)
        );

        return new JsonResponse($this->transformer->transform($dashboard));
    }
}
