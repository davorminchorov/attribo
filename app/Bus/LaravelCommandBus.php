<?php

namespace App\Bus;

use Illuminate\Container\Container;

class LaravelCommandBus implements CommandBus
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
        $commandClass = get_class($command);

        return str_replace('Command', 'Handler', $commandClass);
    }
}
