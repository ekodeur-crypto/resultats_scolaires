<?php
declare(strict_types=1);

namespace App\Services;

/** Levée quand MySQL est injoignable. Son message est volontairement générique. */
final class DatabaseConnectionException extends \RuntimeException
{
}
