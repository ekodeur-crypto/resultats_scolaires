<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Helpers\Env;
use PHPUnit\Framework\TestCase;

final class EnvTest extends TestCase
{
    private static function load(string $content): void
    {
        $file = tempnam(sys_get_temp_dir(), 'env');
        file_put_contents($file, $content);
        Env::load($file);
        unlink($file);
    }

    public function testValeurVideSuivieDUnCommentaire(): void
    {
        // Lignes telles qu'elles sont dans .env.example
        self::load("T_KEY=                      # OBLIGATOIRE : chaîne aléatoire secrète (voir README, étape 4)\nT_TOKEN=   # code\n");
        self::assertSame('', Env::get('T_KEY'));
        self::assertSame('', Env::get('T_TOKEN'));
    }

    public function testFormatsDeValeur(): void
    {
        self::load(implode("\n", [
            '# commentaire',
            'T_SIMPLE=abc',
            'T_COMMENT=local      # local ou production',
            'T_QUOTED="Plateforme # de résultats"',
            "T_SINGLE='a b'",
            'T_HASH=abc#def',
            'T_BOOL=true',
            'T_INT=42',
        ]));
        self::assertSame('abc', Env::get('T_SIMPLE'));
        self::assertSame('local', Env::get('T_COMMENT'));
        self::assertSame('Plateforme # de résultats', Env::get('T_QUOTED'));
        self::assertSame('a b', Env::get('T_SINGLE'));
        self::assertSame('abc#def', Env::get('T_HASH'));
        self::assertTrue(Env::bool('T_BOOL'));
        self::assertSame(42, Env::int('T_INT'));
        self::assertSame('defaut', Env::get('T_ABSENTE', 'defaut'));
    }
}
