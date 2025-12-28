<?php

namespace MerchantPortal\ContractConfiguration;

use App\Bus\QueryBus;
use App\Http\Controllers\Controller;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class IndexAffiliateContractController extends Controller
{
    use AuthorizesRequests;

    public function __construct(
        private QueryBus $queryBus,
        private AffiliateContractTransformer $transformer
    ) {}

    public function __invoke(Request $request): JsonResponse
    {
        $this->authorize('viewAny', AffiliateContract::class);

        $contracts = $this->queryBus->ask(
            new GetAffiliateContractsQuery($request->user()->workspace_id)
        );

        return new JsonResponse($this->transformer->transformMany($contracts));
    }
}
