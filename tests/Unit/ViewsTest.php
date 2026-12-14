<?php
declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * Chaque View::render('...') des contrôleurs doit viser un fichier existant.
 * Aurait détecté les vues des années rangées dans views/admin/ au lieu de views/admin/annees/.
 */
final class ViewsTest extends TestCase
{
    public function testToutesLesVuesAppeleesExistent(): void
    {
        $files = array_merge(glob(BASE_DIR . '/app/Controllers/*.php') ?: [], glob(BASE_DIR . '/app/Helpers/*.php') ?: []);
        $checked = 0;
        foreach ($files as $file) {
            preg_match_all("/View::render\(\s*'([^']+)'(?:[^;]*?,\s*'(layouts\/[^']+)')?/s", (string) file_get_contents($file), $m, PREG_SET_ORDER);
            foreach ($m as $match) {
                foreach (array_filter([$match[1], $match[2] ?? '']) as $view) {
                    self::assertFileExists(BASE_DIR . "/views/{$view}.php", basename($file) . " affiche la vue « {$view} »");
                    $checked++;
                }
            }
        }
        self::assertGreaterThan(10, $checked, 'Aucune vue trouvée : le motif de recherche est à revoir.');
    }

    public function testLeGabaritParDefautExiste(): void
    {
        self::assertFileExists(BASE_DIR . '/views/layouts/admin.php');
    }
}
