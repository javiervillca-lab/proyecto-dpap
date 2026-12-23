<?php

namespace App\Infrastructure\Persistence\Doctrine;

use App\Application\Shared\TransactionManager;
use Doctrine\DBAL\Connection;

final class DoctrineTransactionManager implements TransactionManager
{
    public function __construct(private readonly Connection $connection)
    {
    }

    public function transactional(callable $operation): mixed
    {
        return $this->connection->transactional($operation);
    }
}
