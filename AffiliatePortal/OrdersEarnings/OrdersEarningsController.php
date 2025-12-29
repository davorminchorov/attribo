<?php

namespace AffiliatePortal\OrdersEarnings;

use AffiliatePortal\Affiliate;
use App\Bus\QueryBus;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class OrdersEarningsController extends Controller
{
    public function __construct(
        private QueryBus $queryBus,
        private CommissionEntryTransformer $transformer
    ) {}

    public function __invoke(Request $request): JsonResponse
    {
        $user = $request->user();
        $affiliate = Affiliate::query()
            ->where('user_id', $user->id)
            ->firstOrFail();

        $earnings = $this->queryBus->ask(
            new GetAffiliateEarningsQuery($affiliate->id)
        );

        return new JsonResponse($this->transformer->transformPaginated($earnings));
    }
}
