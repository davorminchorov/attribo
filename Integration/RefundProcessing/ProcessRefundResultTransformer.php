<?php

namespace Integration\RefundProcessing;

final readonly class ProcessRefundResultTransformer
{
    public function transformIdempotent(): array
    {
        return [
            'message' => 'Refund event already processed.',
        ];
    }

    public function transformSuccess(): array
    {
        return [
            'message' => 'Refund processed successfully.',
        ];
    }
}
