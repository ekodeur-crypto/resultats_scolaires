<?php
declare(strict_types=1);

namespace App\Services;

/** Levée quand la configuration (.env) est incomplète. Le message peut être affiché. */
final class ConfigurationException extends \RuntimeException
{
}
