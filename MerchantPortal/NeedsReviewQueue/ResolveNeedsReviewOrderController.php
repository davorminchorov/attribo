<?php

namespace MerchantPortal\NeedsReviewQueue;

use App\Bus\CommandBus;
use App\Database\TransactionManagerInterface;
use App\Http\Controllers\Controller;
use Commission\RecordCommissionCommand;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use MerchantPortal\Order;

final class ResolveNeedsReviewOrderController extends Controller
{
    public function __construct(
        private CommandBus $commandBus,
        private TransactionManagerInterface $transactionManager
    ) {}

    public function __invoke(Request $request, Order $order): JsonResponse
    {
        $validated = $request->validate([
            'recalculate_commission' => ['boolean'],
        ]);

        return $this->transactionManager->transaction(function () use ($order, $validated) {
            $order->needs_review = false;
            $order->save();

            $commission = null;
            if (($validated['recalculate_commission'] ?? false) && $order->attribution) {
                $commissionResult = $this->commandBus->dispatch(
                    new RecordCommissionCommand(
                        orderId: $order->id,
                        attributionId: $order->attribution->id
                    )
                );
                $commission = $commissionResult->commission;
            }

            return new JsonResponse([
                'message' => 'Order review resolved.',
                'order' => $order,
                'commission' => $commission,
            ]);
        });
    }
}
