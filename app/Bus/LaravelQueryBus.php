<?php

namespace App\Bus;

use Illuminate\Container\Container;

class LaravelQueryBus implements QueryBus
{
    public function __construct(private readonly Container $container) {}

    public function ask(Query $query): mixed
    {
        $handlerClass = $this->resolveHandler($query);
        $handler = $this->container->make($handlerClass);

        return $this->container->call([$handler, 'handle'], ['query' => $query]);
    }

    private function resolveHandler(Query $query): string
    {
        $queryClass = $query::class;

        return str_replace('Query', 'Handler', $queryClass);
    }
}
