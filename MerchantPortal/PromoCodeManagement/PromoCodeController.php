<?php

namespace MerchantPortal\PromoCodeManagement;

use App\Bus\CommandBus;
use App\Bus\QueryBus;
use App\Http\Controllers\Controller;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class PromoCodeController extends Controller
{
    use AuthorizesRequests;

    public function __construct(
        private QueryBus $queryBus,
        private CommandBus $commandBus,
        private PromoCodeTransformer $transformer
    ) {}

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', PromoCode::class);

        $promoCodes = $this->queryBus->ask(
            new GetPromoCodesQuery($request->user()->workspace_id)
        );

        return new JsonResponse($this->transformer->transformMany($promoCodes));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StorePromoCodeRequest $request): JsonResponse
    {
        $this->authorize('create', PromoCode::class);

        $dto = $this->commandBus->dispatch(new CreatePromoCodeCommand(
            workspaceId: $request->user()->workspace_id,
            affiliateId: $request->validated('affiliate_id'),
            code: $request->validated('code'),
            status: $request->validated('status')
        ));

        return new JsonResponse($this->transformer->transform($dto), 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(PromoCode $promoCode): JsonResponse
    {
        $this->authorize('view', $promoCode);

        $dto = $this->queryBus->ask(
            new GetPromoCodeQuery($promoCode->id)
        );

        return new JsonResponse($this->transformer->transform($dto));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdatePromoCodeRequest $request, PromoCode $promoCode): JsonResponse
    {
        $this->authorize('update', $promoCode);

        $dto = $this->commandBus->dispatch(new UpdatePromoCodeCommand(
            promoCodeId: $promoCode->id,
            affiliateId: $request->validated('affiliate_id', $promoCode->affiliate_id),
            code: $request->validated('code', $promoCode->code),
            status: $request->validated('status', $promoCode->status)
        ));

        return new JsonResponse($this->transformer->transform($dto));
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(PromoCode $promoCode): JsonResponse
    {
        $this->authorize('delete', $promoCode);

        $this->commandBus->dispatch(
            new DeletePromoCodeCommand($promoCode->id)
        );

        return new JsonResponse(null, 204);
    }
}
