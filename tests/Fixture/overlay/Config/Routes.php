<?php

declare(strict_types=1);

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->get('hello', static fn () => service('response')->setBody('hello'));

$routes->get('output', static function () {
    echo 'prefix';

    return service('response')->setBody('body');
});

$routes->get('exception', static function () {
    throw new RuntimeException('fixture route failed');
});

$routes->get('locked-buffer', static function () {
    ob_start(null, 0, PHP_OUTPUT_HANDLER_STDFLAGS & ~PHP_OUTPUT_HANDLER_REMOVABLE);
    echo 'locked';

    return service('response')->setBody('ok');
});

$routes->get('mutate', static function () {
    service('leakyService')->value = 'dirty';
    service('fixturePersistent')->count++;
    service('superglobals')->setServer('SPECTATOR_LEAK', 'dirty');

    return service('response')->setJSON(['count' => service('fixturePersistent')->count]);
});

$routes->get('inspect', static function () {
    return service('response')->setJSON([
        'leaky' => service('leakyService')->value,
        'persistent' => service('fixturePersistent')->count,
        'serverLeak' => service('superglobals')->server('SPECTATOR_LEAK'),
        'queryLeak' => service('request')->getGet('leak'),
    ]);
});

$routes->get('leaky-session', static function () {
    $session = service('session');
    $session->start();
    // CI4 skips the native session start in the testing environment.
    session_start();
    $_SESSION['spectator-session-probe'] = 'uncommitted';

    return service('response')->setBody(session_status() === PHP_SESSION_ACTIVE ? 'active' : 'inactive');
});

$routes->get('session-set', static function () {
    service('session')->set('spectator-session-probe', 'uncommitted');

    return service('response')->setBody('set');
});

$routes->get('session-state', static function () {
    return service('response')->setJSON([
        'probe' => $_SESSION['spectator-session-probe'] ?? null,
        'sessionId' => session_id(),
    ]);
});

$routes->get('uncommitted-transaction', static function () {
    $db = db_connect('tests');
    $db->query('CREATE TABLE IF NOT EXISTS spectator_transaction_probe (value INTEGER NOT NULL)');
    $db->query('DELETE FROM spectator_transaction_probe');
    $db->transBegin();
    $db->table('spectator_transaction_probe')->insert(['value' => 1]);

    return service('response')->setBody($db->transDepth > 0 ? 'open' : 'closed');
});

$routes->get('inspect-transaction', static function () {
    $count = db_connect('tests')->table('spectator_transaction_probe')->countAllResults();

    return service('response')->setBody((string) $count);
});
