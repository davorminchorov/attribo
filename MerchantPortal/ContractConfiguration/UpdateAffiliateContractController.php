<?php

namespace MerchantPortal\ContractConfiguration;

use App\Bus\CommandBus;
use App\Http\Controllers\Controller;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;

final class UpdateAffiliateContractController extends Controller
{
    use AuthorizesRequests;

    public function __construct(
        private CommandBus $commandBus,
        private AffiliateContractTransformer $transformer
    ) {}

    public function __invoke(UpdateAffiliateContractRequest $request, AffiliateContract $affiliateContract): JsonResponse
    {
        $this->authorize('update', $affiliateContract);

        $dto = $this->commandBus->dispatch(new UpdateAffiliateContractCommand(
            contractId: $affiliateContract->id,
            status: $request->validated('status', $affiliateContract->status),
            commissionType: $request->validated('commission_type', $affiliateContract->commission_type),
            config: $request->validated('config', $affiliateContract->config),
            startsAt: $request->validated('starts_at') ?? $affiliateContract->starts_at->toDateTimeImmutable(),
            endsAt: $request->validated('ends_at') ?? $affiliateContract->ends_at?->toDateTimeImmutable()
        ));

        return new JsonResponse($this->transformer->transform($dto));
    }
}
