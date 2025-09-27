<?php
// Ejecutar por CLI: php tools/test_router_cli.php
require __DIR__ . '/../app/core/bootstrap.php';
require __DIR__ . '/../app/core/router.php';

$patterns = [
    '/c/{slug}',
    '/posts/{id:\\d+}',
    '/u/{name}',
    '/a/b',
];

$tests = [
    ['/c/solana', true],
    ['/c/sphere', true],
    ['/c/', false],

    ['/posts/123', true],
    ['/posts/abc', false],

    ['/u/alice', true],
    ['/u/', false],

    ['/a/b', true],
    ['/a/c', false],
];

function compile(string $p) { return compile_route_regex($p); }

$compiled = array_map(fn($p) => ['p'=>$p] + compile($p), $patterns);

echo "== Compiled Patterns ==\n";
foreach ($compiled as $c) {
    echo $c['p'] . " => regex= " . $c['regex'] . ", vars=[" . implode(',', $c['vars']) . "]\n";
}

echo "\n== Test Matches ==\n";
foreach ($tests as [$uri, $should]) {
    $ok = false;
    foreach ($compiled as $c) {
        if (preg_match($c['regex'], $uri, $m)) { $ok = true; break; }
    }
    $status = ($ok === $should) ? 'OK ' : 'FAIL';
    echo sprintf("[%s] %-12s => %s\n", $status, $uri, $ok ? 'matched' : 'no match');
}
