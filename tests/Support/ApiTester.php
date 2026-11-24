<?php

declare(strict_types=1);

namespace App\Tests\Support;

use Doctrine\Bundle\DoctrineBundle\Middleware\DebugMiddleware;
use Doctrine\DBAL\Connection;
use Symfony\Bridge\Doctrine\Middleware\Debug\DebugDataHolder;

class ApiTester extends \Codeception\Actor
{
    use _generated\ApiTesterActions;

    /**
     * Sends the GET and gives the number of SQL queries it ran.
     */
    public function countQueriesOfGet(string $url): int
    {
        $queries = $this->queryLog();
        $queries->reset();

        $this->sendGet($url);

        return \count($queries->getData()['default'] ?? []);
    }

    /**
     * The Doctrine module keeps the connection of the first kernel for the whole run, so the
     * queries go to the debug holder of that kernel, not to the one of the current container.
     */
    private function queryLog(): DebugDataHolder
    {
        /** @var Connection $connection */
        $connection = $this->grabService('doctrine.dbal.default_connection');
        foreach ($connection->getConfiguration()->getMiddlewares() as $middleware) {
            if ($middleware instanceof DebugMiddleware) {
                /** @var DebugDataHolder $queries */
                $queries = new \ReflectionProperty($middleware, 'debugDataHolder')->getValue($middleware);

                return $queries;
            }
        }

        throw new \LogicException('No query log: the test kernel runs without debug.');
    }
}
