<?php

namespace App\Database;

use Illuminate\Database\Connectors\MySqlConnector;
use Illuminate\Support\Sleep;
use PDOException;

/**
 * Hostinger refuses more than 20 new database connections per second ("2002 Operation not permitted").
 * A refused visitor waits a moment and tries again instead of getting an error page.
 */
class PatientMySqlConnector extends MySqlConnector
{
    private const TRIES = 5;

    protected function createPdoConnection($dsn, $username, #[\SensitiveParameter] $password, $options)
    {
        for ($try = 1; ; $try++) {
            try {
                return $this->open($dsn, $username, $password, $options);
            } catch (PDOException $e) {
                if ($try >= self::TRIES || ! str_contains($e->getMessage(), '[2002] Operation not permitted')) throw $e;
                Sleep::for(random_int(300, 900))->milliseconds(); // spread out, so they do not all come back at once
            }
        }
    }

    protected function open($dsn, $username, #[\SensitiveParameter] $password, $options)
    {
        return parent::createPdoConnection($dsn, $username, $password, $options);
    }
}
