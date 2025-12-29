<?php

namespace Attribution\Tests\Feature;

use App\Bus\CommandBus;
use App\Shared\Currency;
use Attribution\AttributeOrderCommand;
use Attribution\Listeners\AttributeOrderOnIngestion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Integration\Events\OrderIngested;
use Integration\Money;
use Mockery;
use Tests\TestCase;

class AttributeOrderOnIngestionListenerTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_dispatches_attribute_command_when_order_has_promo_code(): void
    {
        $commandBus = Mockery::mock(CommandBus::class);
        $commandBus->shouldReceive('dispatch')
            ->once()
            ->with(Mockery::on(function ($command) {
                return $command instanceof AttributeOrderCommand
                    && $command->orderId === 123;
            }));

        $listener = new AttributeOrderOnIngestion($commandBus);

        $event = new OrderIngested(
            orderId: 123,
            externalId: 'order_ext_123',
            promoCode: 'SAVE10',
            total: Money::fromMinorUnits(1000, Currency::MKD),
            occurredAt: new \DateTimeImmutable
        );

        $listener->handle($event);

        $this->assertTrue(true); // Mock expectation verified
    }

    public function test_it_does_not_dispatch_command_when_order_has_no_promo_code(): void
    {
        $commandBus = Mockery::mock(CommandBus::class);
        $commandBus->shouldNotReceive('dispatch');

        $listener = new AttributeOrderOnIngestion($commandBus);

        $event = new OrderIngested(
            orderId: 123,
            externalId: 'order_ext_123',
            promoCode: null,
            total: Money::fromMinorUnits(1000, Currency::MKD),
            occurredAt: new \DateTimeImmutable
        );

        $listener->handle($event);

        $this->assertTrue(true); // Mock expectation verified (no dispatch)
    }

    public function test_it_is_configured_for_async_queue_processing(): void
    {
        $commandBus = Mockery::mock(CommandBus::class);
        $listener = new AttributeOrderOnIngestion($commandBus);

        $this->assertEquals('attribution', $listener->queue);
        $this->assertEquals(3, $listener->tries);
        $this->assertInstanceOf(\Illuminate\Contracts\Queue\ShouldQueue::class, $listener);
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }
}
