<?php

namespace MerchantPortal\PromoCodeManagement;

use App\Bus\CommandBus;
use App\Http\Controllers\Controller;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;

final class StorePromoCodeController extends Controller
{
    use AuthorizesRequests;

    public function __construct(
        private CommandBus $commandBus,
        private PromoCodeTransformer $transformer
    ) {}

    public function __invoke(StorePromoCodeRequest $request): JsonResponse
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
}
