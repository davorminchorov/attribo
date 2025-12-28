<?php

namespace MerchantPortal\UnattributedOrdersQueue;

use App\Bus\CommandBus;
use App\Database\TransactionManagerInterface;
use App\Http\Controllers\Controller;
use Attribution\ManuallyAttributeOrderCommand;
use Commission\RecordCommissionCommand;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use MerchantPortal\Affiliate;
use MerchantPortal\Order;
use MerchantPortal\PromoCodeManagement\PromoCode;

final class ResolveUnattributedOrderController extends Controller
{
    public function __construct(
        private CommandBus $commandBus,
        private TransactionManagerInterface $transactionManager
    ) {}

    public function __invoke(Request $request, Order $order): JsonResponse
    {
        $validated = $request->validate([
            'affiliate_id' => ['required', 'exists:affiliates,id'],
            'promo_code_id' => ['nullable', 'exists:promo_codes,id'],
        ]);

        $affiliate = Affiliate::where('workspace_id', $order->workspace_id)
            ->findOrFail($validated['affiliate_id']);

        $promoCode = null;
        if ($validated['promo_code_id']) {
            $promoCode = PromoCode::where('workspace_id', $order->workspace_id)
                ->where('affiliate_id', $affiliate->id)
                ->findOrFail($validated['promo_code_id']);
        }

        return $this->transactionManager->transaction(function () use ($order, $affiliate, $promoCode) {
            $attributionResult = $this->commandBus->dispatch(
                new ManuallyAttributeOrderCommand(
                    orderId: $order->id,
                    affiliateId: $affiliate->id,
                    promoCodeId: $promoCode?->id
                )
            );

            $commissionResult = $this->commandBus->dispatch(
                new RecordCommissionCommand(
                    orderId: $order->id,
                    attributionId: $attributionResult->attribution->id
                )
            );

            return new JsonResponse([
                'message' => 'Order attributed successfully.',
                'attribution' => $attributionResult->attribution,
                'commission' => $commissionResult->commission,
            ]);
        });
    }
}
