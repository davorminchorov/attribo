<?php

namespace AffiliatePortal\MyCodes;

use AffiliatePortal\Affiliate;
use App\Bus\QueryBus;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class MyPromoCodesController extends Controller
{
    public function __construct(
        private QueryBus $queryBus,
        private PromoCodeTransformer $transformer
    ) {}

    public function __invoke(Request $request): JsonResponse
    {
        $user = $request->user();
        $affiliate = Affiliate::query()
            ->where('user_id', $user->id)
            ->firstOrFail();

        $promoCodes = $this->queryBus->ask(
            new GetAffiliatePromoCodesQuery($affiliate->id)
        );

        return new JsonResponse($this->transformer->transformMany($promoCodes));
    }
}
