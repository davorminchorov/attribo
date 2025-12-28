<?php

namespace MerchantPortal\UnattributedOrdersQueue;

use App\Bus\CommandBus;
use App\Bus\QueryBus;
use App\Database\TransactionManagerInterface;
use App\Http\Controllers\Controller;
use Attribution\ManuallyAttributeOrderCommand;
use Commission\RecordCommissionCommand;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use MerchantPortal\Affiliate;
use MerchantPortal\Order;
use MerchantPortal\PromoCodeManagement\PromoCode;

class UnattributedOrderController extends Controller
{
    public function __construct(
        private readonly QueryBus $queryBus,
        private readonly CommandBus $commandBus,
        private readonly TransactionManagerInterface $transactionManager,
    ) {}

    /**
     * List unattributed orders for the current workspace.
     */
    public function index(Request $request): JsonResponse
    {
        $orders = $this->queryBus->ask(
            new GetUnattributedOrdersQuery(
                workspaceId: $request->user()->workspace_id,
                page: $request->get('page', 1),
                perPage: $request->get('per_page', 15)
            )
        );

        return new JsonResponse($orders);
    }

    /**
     * Manually resolve attribution for an order.
     */
    public function resolve(Request $request, Order $order): JsonResponse
    {
        $validated = $request->validate([
            'affiliate_id' => ['required', 'exists:affiliates,id'],
            'promo_code_id' => ['nullable', 'exists:promo_codes,id'],
        ]);

        // Ensure the affiliate and promo code belong to the same workspace as the order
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
