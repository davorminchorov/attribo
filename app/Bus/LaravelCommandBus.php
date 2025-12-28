<?php

namespace App\Bus;

use Illuminate\Container\Container;

final readonly class LaravelCommandBus implements CommandBus
{
    public function __construct(private Container $container) {}

    public function dispatch(Command $command): mixed
    {
        $handlerClass = $this->resolveHandler($command);
        $handler = $this->container->make($handlerClass);

        return $this->container->call([$handler, 'handle'], ['command' => $command]);
    }

    private function resolveHandler(Command $command): string
    {
        $commandClass = $command::class;

        return str_replace('Command', 'Handler', $commandClass);
    }
}
