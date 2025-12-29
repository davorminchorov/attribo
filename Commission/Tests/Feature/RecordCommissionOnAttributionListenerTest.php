<?php

namespace Commission\Tests\Feature;

use App\Bus\CommandBus;
use Attribution\Events\OrderAttributed;
use Commission\Listeners\RecordCommissionOnAttribution;
use Commission\RecordCommissionCommand;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class RecordCommissionOnAttributionListenerTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_dispatches_record_commission_command_when_order_is_attributed(): void
    {
        $commandBus = Mockery::mock(CommandBus::class);
        $commandBus->shouldReceive('dispatch')
            ->once()
            ->with(Mockery::on(function ($command) {
                return $command instanceof RecordCommissionCommand
                    && $command->orderId === 456
                    && $command->attributionId === 789;
            }));

        $listener = new RecordCommissionOnAttribution($commandBus);

        $event = new OrderAttributed(
            orderId: 456,
            attributionId: 789,
            affiliateId: 101,
            attributionMethod: 'promo_code',
            occurredAt: new \DateTimeImmutable()
        );

        $listener->handle($event);

        $this->assertTrue(true); // Mock expectation verified
    }

    public function test_it_is_configured_for_async_queue_processing(): void
    {
        $commandBus = Mockery::mock(CommandBus::class);
        $listener = new RecordCommissionOnAttribution($commandBus);

        $this->assertEquals('commissions', $listener->queue);
        $this->assertEquals(3, $listener->tries);
        $this->assertInstanceOf(\Illuminate\Contracts\Queue\ShouldQueue::class, $listener);
    }

    public function test_it_handles_attribution_for_different_methods(): void
    {
        $commandBus = Mockery::mock(CommandBus::class);
        $commandBus->shouldReceive('dispatch')->twice();

        $listener = new RecordCommissionOnAttribution($commandBus);

        // Test with promo_code method
        $event1 = new OrderAttributed(
            orderId: 1,
            attributionId: 1,
            affiliateId: 1,
            attributionMethod: 'promo_code',
            occurredAt: new \DateTimeImmutable()
        );
        $listener->handle($event1);

        // Test with manual method
        $event2 = new OrderAttributed(
            orderId: 2,
            attributionId: 2,
            affiliateId: 2,
            attributionMethod: 'manual',
            occurredAt: new \DateTimeImmutable()
        );
        $listener->handle($event2);

        $this->assertTrue(true); // Mock expectations verified
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }
}
