<?php

namespace Integration\OrderIngestion;

final readonly class IngestOrderResultTransformer
{
    public function transformIdempotent(): array
    {
        return [
            'message' => 'Event already processed.',
        ];
    }

    public function transformSuccess(IngestOrderResult $result): array
    {
        return [
            'message' => 'Order processed successfully.',
            'id' => $result->order->id,
            'needs_review' => $result->order->needs_review,
        ];
    }
}
