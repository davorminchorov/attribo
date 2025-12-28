<?php

namespace MerchantPortal\PromoCodeManagement;

use App\Bus\CommandBus;
use App\Http\Controllers\Controller;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;

final class DestroyPromoCodeController extends Controller
{
    use AuthorizesRequests;

    public function __construct(
        private CommandBus $commandBus
    ) {}

    public function __invoke(PromoCode $promoCode): JsonResponse
    {
        $this->authorize('delete', $promoCode);

        $this->commandBus->dispatch(
            new DeletePromoCodeCommand($promoCode->id)
        );

        return new JsonResponse(null, 204);
    }
}
