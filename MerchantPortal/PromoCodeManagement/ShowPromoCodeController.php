<?php

namespace MerchantPortal\PromoCodeManagement;

use App\Bus\QueryBus;
use App\Http\Controllers\Controller;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;

final class ShowPromoCodeController extends Controller
{
    use AuthorizesRequests;

    public function __construct(
        private QueryBus $queryBus,
        private PromoCodeTransformer $transformer
    ) {}

    public function __invoke(PromoCode $promoCode): JsonResponse
    {
        $this->authorize('view', $promoCode);

        $dto = $this->queryBus->ask(
            new GetPromoCodeQuery($promoCode->id)
        );

        return new JsonResponse($this->transformer->transform($dto));
    }
}
