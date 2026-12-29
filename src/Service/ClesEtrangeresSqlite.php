<?php

namespace App\Service;

use Doctrine\Bundle\DoctrineBundle\Attribute\AsMiddleware;
use Doctrine\DBAL\Driver;
use Doctrine\DBAL\Driver\Middleware;
use Doctrine\DBAL\Driver\Middleware\AbstractDriverMiddleware;

/** SQLite ignore les clés étrangères tant qu'on ne les active pas. Sans effet sur MySQL. */
#[AsMiddleware]
final class ClesEtrangeresSqlite implements Middleware
{
    public function wrap(Driver $driver): Driver
    {
        return new class($driver) extends AbstractDriverMiddleware {
            public function connect(#[\SensitiveParameter] array $params): Driver\Connection
            {
                $connexion = parent::connect($params);
                if (str_contains($params['driver'] ?? '', 'sqlite')) {
                    $connexion->exec('PRAGMA foreign_keys = ON');
                }

                return $connexion;
            }
        };
    }
}
