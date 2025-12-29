<?php

namespace Integration\RefundProcessing;

use App\Bus\CommandBus;
use App\Http\Controllers\Controller;
use App\Models\Workspace;
use App\Shared\Currency;
use App\Time\ClockInterface;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Integration\Money;

final class RefundController extends Controller
{
    public function __construct(
        private readonly CommandBus $commandBus,
        private readonly ClockInterface $clock,
        private readonly ProcessRefundResultTransformer $transformer
    ) {}

    public function __invoke(RefundOrderRequest $request, string $external_id): JsonResponse
    {
        /** @var Workspace $workspace */
        $workspace = $request->attributes->get('workspace');

        $validated = $request->validated();
        $currency = Currency::from($validated['currency']);

        $command = new ProcessRefundCommand(
            workspaceId: $workspace->id,
            orderExternalId: $external_id,
            eventId: $validated['event_id'],
            refundAmount: Money::fromMinorUnits($validated['amount'], $currency),
            occurredAt: Carbon::parse($validated['occurred_at'] ?? $this->clock->now()->format('Y-m-d H:i:s'))
        );

        $result = $this->commandBus->dispatch($command);

        if ($result->isIdempotent) {
            return new JsonResponse($this->transformer->transformIdempotent(), 200);
        }

        return new JsonResponse($this->transformer->transformSuccess(), 200);
    }
}
