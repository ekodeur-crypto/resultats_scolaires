<?php
/** Couleur de l'établissement (si fournie) injectée dans le CSS. Le <style> porte le nonce exigé par la CSP. */
$brandColor = $brand['color'] ?? null;
if ($brandColor !== null): ?>
<style nonce="<?= e(\App\Helpers\Http::nonce()) ?>">:root{--primary:<?= e($brandColor) ?>;--primary-dark:<?= e(darken_hex($brandColor)) ?>;--primary-soft:<?= e($brandColor) ?>1a}</style>
<?php endif; ?>
