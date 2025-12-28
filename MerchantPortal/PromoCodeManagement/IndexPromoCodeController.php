<?php

namespace MerchantPortal\PromoCodeManagement;

use App\Bus\QueryBus;
use App\Http\Controllers\Controller;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class IndexPromoCodeController extends Controller
{
    use AuthorizesRequests;

    public function __construct(
        private QueryBus $queryBus,
        private PromoCodeTransformer $transformer
    ) {}

    public function __invoke(Request $request): JsonResponse
    {
        $this->authorize('viewAny', PromoCode::class);

        $promoCodes = $this->queryBus->ask(
            new GetPromoCodesQuery($request->user()->workspace_id)
        );

        return new JsonResponse($this->transformer->transformMany($promoCodes));
    }
}
