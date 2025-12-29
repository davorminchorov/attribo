<?php

namespace Commission\Tests\Feature;

use App\Bus\CommandBus;
use App\Shared\Currency;
use Commission\Listeners\AdjustCommissionOnRefund;
use Commission\RecordRefundAdjustmentCommand;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Integration\Events\OrderRefunded;
use Integration\Money;
use Mockery;
use Tests\TestCase;

class AdjustCommissionOnRefundListenerTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_dispatches_record_refund_adjustment_command_when_order_is_refunded(): void
    {
        $occurredAt = new \DateTimeImmutable;
        $commandBus = Mockery::mock(CommandBus::class);
        $commandBus->shouldReceive('dispatch')
            ->once()
            ->with(Mockery::on(function ($command) use ($occurredAt) {
                return $command instanceof RecordRefundAdjustmentCommand
                    && $command->orderId === 789
                    && $command->refundedAmount === 500
                    && $command->currency === Currency::MKD
                    && $command->externalEventId === "refund:789:{$occurredAt->getTimestamp()}";
            }));

        $listener = new AdjustCommissionOnRefund($commandBus);

        $event = new OrderRefunded(
            orderId: 789,
            refundAmount: Money::fromMinorUnits(500, Currency::MKD),
            newStatus: 'partially_refunded',
            occurredAt: $occurredAt
        );

        $listener->handle($event);

        $this->assertTrue(true); // Mock expectation verified
    }

    public function test_it_handles_full_refunds(): void
    {
        $occurredAt = new \DateTimeImmutable;
        $commandBus = Mockery::mock(CommandBus::class);
        $commandBus->shouldReceive('dispatch')
            ->once()
            ->with(Mockery::on(function ($command) {
                return $command->refundedAmount === 1000
                    && $command->currency === Currency::MKD;
            }));

        $listener = new AdjustCommissionOnRefund($commandBus);

        $event = new OrderRefunded(
            orderId: 100,
            refundAmount: Money::fromMinorUnits(1000, Currency::MKD),
            newStatus: 'refunded',
            occurredAt: $occurredAt
        );

        $listener->handle($event);

        $this->assertTrue(true); // Mock expectation verified
    }

    public function test_it_generates_unique_event_id_for_idempotency(): void
    {
        $occurredAt1 = new \DateTimeImmutable('2024-01-01 10:00:00');
        $occurredAt2 = new \DateTimeImmutable('2024-01-01 11:00:00');

        $commandBus = Mockery::mock(CommandBus::class);

        // First event
        $commandBus->shouldReceive('dispatch')
            ->once()
            ->with(Mockery::on(function ($command) use ($occurredAt1) {
                return $command->externalEventId === "refund:1:{$occurredAt1->getTimestamp()}";
            }));

        // Second event with different timestamp
        $commandBus->shouldReceive('dispatch')
            ->once()
            ->with(Mockery::on(function ($command) use ($occurredAt2) {
                return $command->externalEventId === "refund:1:{$occurredAt2->getTimestamp()}";
            }));

        $listener = new AdjustCommissionOnRefund($commandBus);

        $event1 = new OrderRefunded(
            orderId: 1,
            refundAmount: Money::fromMinorUnits(500, Currency::MKD),
            newStatus: 'partially_refunded',
            occurredAt: $occurredAt1
        );
        $listener->handle($event1);

        $event2 = new OrderRefunded(
            orderId: 1,
            refundAmount: Money::fromMinorUnits(500, Currency::MKD),
            newStatus: 'refunded',
            occurredAt: $occurredAt2
        );
        $listener->handle($event2);

        $this->assertTrue(true); // Mock expectations verified
    }

    public function test_it_is_configured_for_async_queue_processing(): void
    {
        $commandBus = Mockery::mock(CommandBus::class);
        $listener = new AdjustCommissionOnRefund($commandBus);

        $this->assertEquals('commissions', $listener->queue);
        $this->assertEquals(3, $listener->tries);
        $this->assertInstanceOf(\Illuminate\Contracts\Queue\ShouldQueue::class, $listener);
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }
}
