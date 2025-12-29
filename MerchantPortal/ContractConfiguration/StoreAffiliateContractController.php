<?php

namespace MerchantPortal\ContractConfiguration;

use App\Bus\CommandBus;
use App\Http\Controllers\Controller;
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Http\JsonResponse;

final class StoreAffiliateContractController extends Controller
{
    public function __construct(
        private CommandBus $commandBus,
        private AffiliateContractTransformer $transformer,
        private Gate $gate
    ) {}

    public function __invoke(StoreAffiliateContractRequest $request): JsonResponse
    {
        $this->gate->authorize('create', AffiliateContract::class);

        $dto = $this->commandBus->dispatch(new CreateAffiliateContractCommand(
            workspaceId: $request->user()->workspace_id,
            affiliateId: $request->validated('affiliate_id'),
            status: $request->validated('status'),
            commissionType: $request->validated('commission_type'),
            config: $request->validated('config'),
            startsAt: $request->validated('starts_at'),
            endsAt: $request->validated('ends_at')
        ));

        return new JsonResponse($this->transformer->transform($dto), 201);
    }
}
