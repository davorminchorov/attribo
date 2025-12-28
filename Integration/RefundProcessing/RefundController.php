<?php

namespace Integration\RefundProcessing;

use App\Bus\CommandBus;
use App\Http\Controllers\Controller;
use App\Models\Workspace;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Integration\Money;

class RefundController extends Controller
{
    public function __construct(
        private readonly CommandBus $commandBus
    ) {}

    public function refund(RefundOrderRequest $request, string $external_id): JsonResponse
    {
        /** @var Workspace $workspace */
        $workspace = $request->attributes->get('workspace');

        $validated = $request->validated();

        $command = new ProcessRefundCommand(
            workspaceId: $workspace->id,
            orderExternalId: $external_id,
            eventId: $validated['event_id'],
            refundAmount: Money::fromDenars($validated['amount']),
            occurredAt: Carbon::parse($validated['occurred_at'] ?? now())
        );

        $result = $this->commandBus->dispatch($command);

        if ($result->isIdempotent) {
            return response()->json(['message' => 'Refund event already processed.'], 200);
        }

        return response()->json([
            'message' => 'Refund processed successfully.',
        ], 200);
    }
}
