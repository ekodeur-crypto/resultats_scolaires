<?php
declare(strict_types=1);

namespace Tests\Integration;

use App\Models\AnneeScolaire;
use App\Services\Database;

/** Changements d'état des années : courante / non courante / clôturée. */
final class AnneeScolaireTest extends DatabaseTestCase
{
    private function statut(int $id): string
    {
        return AnneeScolaire::statut(AnneeScolaire::findById($id));
    }

    public function testUneSeuleAnneeCourante(): void
    {
        $a = AnneeScolaire::create('2025-2026', '2025-09-01', '2026-07-31');
        $b = AnneeScolaire::create('2026-2027', '2026-09-01', '2027-07-31');
        self::assertSame(AnneeScolaire::NON_COURANTE, $this->statut($a));

        self::assertTrue(AnneeScolaire::activate($a)['ok']);
        self::assertSame(AnneeScolaire::COURANTE, $this->statut($a));

        $r = AnneeScolaire::activate($b);
        self::assertTrue($r['ok']);
        self::assertSame($a, (int) $r['previous']['id']);
        self::assertSame(AnneeScolaire::NON_COURANTE, $this->statut($a));
        self::assertSame($b, (int) AnneeScolaire::current()['id']);

        self::assertSame('deja_courante', AnneeScolaire::activate($b)['code']);
        self::assertSame('introuvable', AnneeScolaire::activate(999999)['code']);
    }

    public function testClotureEtReouverture(): void
    {
        $admin = self::createAdmin();
        $a = AnneeScolaire::create('2025-2026', '2025-09-01', '2026-07-31');
        AnneeScolaire::activate($a);

        $r = AnneeScolaire::close($a, $admin);
        self::assertTrue($r['ok']);
        self::assertTrue($r['was_current']);
        self::assertSame(AnneeScolaire::CLOTUREE, $this->statut($a));
        self::assertNull(AnneeScolaire::current(), "Une année clôturée n'est plus courante");
        self::assertSame($admin, (int) AnneeScolaire::findById($a)['cloturee_par']);

        self::assertSame('deja_cloturee', AnneeScolaire::close($a, $admin)['code']);
        self::assertSame('cloturee', AnneeScolaire::activate($a)['code']);
        self::assertSame('cloturee', AnneeScolaire::update($a, '2025-2026', '2025-09-02', '2026-07-31'));

        self::assertTrue(AnneeScolaire::reopen($a)['ok']);
        self::assertSame(AnneeScolaire::NON_COURANTE, $this->statut($a));
        self::assertNull(AnneeScolaire::findById($a)['cloturee_par']);
        self::assertSame('non_cloturee', AnneeScolaire::reopen($a)['code']);
        self::assertSame('ok', AnneeScolaire::update($a, '2025-2026', '2025-09-02', '2026-07-31'));
    }

    public function testLaBaseRefuseUneAnneeClotureeEtCourante(): void
    {
        $a = AnneeScolaire::create('2025-2026', '2025-09-01', '2026-07-31');
        $this->expectException(\PDOException::class);
        Database::run('UPDATE annees_scolaires SET est_courante = 1, cloturee = 1 WHERE id = ?', [$a]);
    }

    public function testLibelleUnique(): void
    {
        AnneeScolaire::create('2025-2026', '2025-09-01', '2026-07-31');
        self::assertTrue(AnneeScolaire::libelleExists('2025-2026'));
        $this->expectException(\PDOException::class);
        AnneeScolaire::create('2025-2026', '2025-09-01', '2026-07-31');
    }
}
