<?php
declare(strict_types=1);

namespace Tests\Integration;

use App\Models\ClasseRef;

final class ClasseRefTest extends DatabaseTestCase
{
    public function testCreationRechercheEtNomUniqueSansCasseNiAccents(): void
    {
        $admin = self::createAdmin();
        $id = ClasseRef::create('Terminale D1', null, $admin);
        $classe = ClasseRef::findById($id);
        self::assertSame('Terminale D1', $classe['nom']);
        self::assertSame('Admin Test', $classe['cree_par_nom']);

        self::assertTrue(ClasseRef::nomExists('terminale d1'));
        self::assertFalse(ClasseRef::nomExists('Terminale D1', $id), 'Sa propre ligne est exclue (modification)');
        self::assertCount(1, ClasseRef::all('minale'));
        self::assertCount(0, ClasseRef::all('%'), '% saisi par l\'utilisateur est pris littéralement');

        try {
            ClasseRef::create('TERMINALE d1', null, $admin);
            self::fail('Doublon accepté');
        } catch (\PDOException $e) {
            self::assertSame(1062, (int) $e->errorInfo[1]);
        }
    }

    public function testDesactivationEtReactivation(): void
    {
        $id = ClasseRef::create('Première A4', 'Littéraire', self::createAdmin());
        self::assertTrue(ClasseRef::deactivate($id));
        self::assertFalse(ClasseRef::deactivate($id), 'Déjà désactivée');
        self::assertNotNull(ClasseRef::findById($id)['desactivee_le']);
        self::assertSame(['actives' => 0, 'desactivees' => 1], ClasseRef::counts());
        self::assertCount(1, ClasseRef::all('', 'desactivees'));

        self::assertTrue(ClasseRef::reactivate($id));
        self::assertFalse(ClasseRef::reactivate($id), 'Déjà active');
        self::assertNull(ClasseRef::findById($id)['desactivee_le']);
    }
}
