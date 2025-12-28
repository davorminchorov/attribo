<?php

namespace MerchantPortal\ContractConfiguration;

use App\Bus\CommandBus;
use App\Http\Controllers\Controller;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;

final class DestroyAffiliateContractController extends Controller
{
    use AuthorizesRequests;

    public function __construct(
        private CommandBus $commandBus
    ) {}

    public function __invoke(AffiliateContract $affiliateContract): JsonResponse
    {
        $this->authorize('delete', $affiliateContract);

        $this->commandBus->dispatch(
            new DeleteAffiliateContractCommand($affiliateContract->id)
        );

        return new JsonResponse(null, 204);
    }
}
