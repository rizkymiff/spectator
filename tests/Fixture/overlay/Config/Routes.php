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
