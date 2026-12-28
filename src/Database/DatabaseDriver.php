<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Database;

enum DatabaseDriver: string
{
    case MySql = 'mysql';
    case PostgreSql = 'pgsql';
    case Sqlite = 'sqlite';
}
