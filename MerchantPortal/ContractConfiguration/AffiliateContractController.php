<?php

namespace MerchantPortal\ContractConfiguration;

use App\Bus\CommandBus;
use App\Bus\QueryBus;
use App\Http\Controllers\Controller;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class AffiliateContractController extends Controller
{
    use AuthorizesRequests;

    public function __construct(
        private QueryBus $queryBus,
        private CommandBus $commandBus,
        private AffiliateContractTransformer $transformer
    ) {}

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', AffiliateContract::class);

        $contracts = $this->queryBus->ask(
            new GetAffiliateContractsQuery($request->user()->workspace_id)
        );

        return new JsonResponse($this->transformer->transformMany($contracts));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreAffiliateContractRequest $request): JsonResponse
    {
        $this->authorize('create', AffiliateContract::class);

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

    /**
     * Display the specified resource.
     */
    public function show(AffiliateContract $affiliateContract): JsonResponse
    {
        $this->authorize('view', $affiliateContract);

        $dto = $this->queryBus->ask(
            new GetAffiliateContractQuery($affiliateContract->id)
        );

        return new JsonResponse($this->transformer->transform($dto));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateAffiliateContractRequest $request, AffiliateContract $affiliateContract): JsonResponse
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

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(AffiliateContract $affiliateContract): JsonResponse
    {
        $this->authorize('delete', $affiliateContract);

        $this->commandBus->dispatch(
            new DeleteAffiliateContractCommand($affiliateContract->id)
        );

        return new JsonResponse(null, 204);
    }
}

