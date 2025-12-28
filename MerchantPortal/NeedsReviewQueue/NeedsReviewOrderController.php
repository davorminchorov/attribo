<?php

namespace MerchantPortal\NeedsReviewQueue;

use App\Bus\CommandBus;
use App\Bus\QueryBus;
use App\Database\TransactionManagerInterface;
use App\Http\Controllers\Controller;
use Commission\RecordCommissionCommand;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use MerchantPortal\Order;

class NeedsReviewOrderController extends Controller
{
    public function __construct(
        private readonly QueryBus $queryBus,
        private readonly CommandBus $commandBus,
        private readonly TransactionManagerInterface $transactionManager,
    ) {}

    /**
     * List orders that need review for the current workspace.
     */
    public function index(Request $request): JsonResponse
    {
        $orders = $this->queryBus->ask(
            new GetNeedsReviewOrdersQuery(
                workspaceId: $request->user()->workspace_id,
                page: $request->get('page', 1),
                perPage: $request->get('per_page', 15)
            )
        );

        return response()->json($orders);
    }

    /**
     * Resolve a "Needs Review" flag for an order.
     */
    public function resolve(Request $request, Order $order): JsonResponse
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

            return response()->json([
                'message' => 'Order review resolved.',
                'order' => $order,
                'commission' => $commission,
            ]);
        });
    }
}
