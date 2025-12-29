<?php

namespace Integration\OrderIngestion;

use App\Bus\CommandBus;
use App\Http\Controllers\Controller;
use App\Models\Workspace;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Integration\Money;
use Integration\OrderStatus;

final class OrderController extends Controller
{
    public function __construct(
        private readonly CommandBus $commandBus,
        private readonly IngestOrderResultTransformer $transformer
    ) {}

    public function __invoke(StoreOrderRequest $request): JsonResponse
    {
        /** @var Workspace $workspace */
        $workspace = $request->attributes->get('workspace');

        $validated = $request->validated();

        $command = new IngestOrderCommand(
            workspaceId: $workspace->id,
            externalId: $validated['external_id'],
            eventId: $validated['event_id'],
            status: OrderStatus::from($validated['status']),
            promoCode: $validated['promo_code'] ?? null,
            subtotal: Money::fromDenars($validated['subtotal']),
            discount: Money::fromDenars($validated['discount']),
            tax: Money::fromDenars($validated['tax']),
            shipping: Money::fromDenars($validated['shipping']),
            total: Money::fromDenars($validated['total']),
            occurredAt: Carbon::parse($validated['occurred_at'])
        );

        $result = $this->commandBus->dispatch($command);

        if ($result->isIdempotent) {
            return new JsonResponse($this->transformer->transformIdempotent(), 200);
        }

        return new JsonResponse($this->transformer->transformSuccess($result), 201);
    }
}
