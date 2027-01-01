<?php
ini_set('display_errors','0');
ob_start();
try {
    require __DIR__.'/../app.php';
    require __DIR__.'/../view.php';
    ob_end_flush();
} catch (Throwable $e) {
    if (ob_get_level()) ob_end_clean();
    // Keep database credentials and stack traces out of the browser.
    error_log('Sillage: '.get_class($e).' at '.basename($e->getFile()).':'.$e->getLine());
    http_response_code(500);
    if (!headers_sent()) header('Content-Type: text/html; charset=utf-8');
    echo '<!doctype html><html lang="fr"><meta charset="utf-8"><title>Sillage — erreur</title><main><h1>Service temporairement indisponible</h1><p>Vérifiez la configuration de la base de données et redémarrez Sillage.</p></main></html>';
}
