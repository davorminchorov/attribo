<?php

namespace MerchantPortal\PromoCodeManagement;

use App\Bus\CommandBus;
use App\Http\Controllers\Controller;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;

final class UpdatePromoCodeController extends Controller
{
    use AuthorizesRequests;

    public function __construct(
        private CommandBus $commandBus,
        private PromoCodeTransformer $transformer
    ) {}

    public function __invoke(UpdatePromoCodeRequest $request, PromoCode $promoCode): JsonResponse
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
}
