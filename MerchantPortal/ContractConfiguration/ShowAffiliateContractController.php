<?php

namespace MerchantPortal\ContractConfiguration;

use App\Bus\QueryBus;
use App\Http\Controllers\Controller;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;

final class ShowAffiliateContractController extends Controller
{
    use AuthorizesRequests;

    public function __construct(
        private QueryBus $queryBus,
        private AffiliateContractTransformer $transformer
    ) {}

    public function __invoke(AffiliateContract $affiliateContract): JsonResponse
    {
        $this->authorize('view', $affiliateContract);

        $dto = $this->queryBus->ask(
            new GetAffiliateContractQuery($affiliateContract->id)
        );

        return new JsonResponse($this->transformer->transform($dto));
    }
}
