<?php

use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;

require __DIR__.'/../vendor/autoload.php';

$command = [PHP_BINARY, __DIR__.'/../vendor/bin/phpunit', ...array_slice($argv, 1)];

if (!extension_loaded('pdo_sqlite')) {
    $postgres = (new ExecutableFinder())->find('pg_virtualenv');
    if (!$postgres || !extension_loaded('pdo_pgsql')) {
        fwrite(STDERR, "Tests require pdo_sqlite or pdo_pgsql with pg_virtualenv.\n");
        exit(1);
    }

    array_unshift($command, $postgres, '-t');
}

$process = new Process($command);
$process->setTimeout(null);
exit($process->run(static function ($type, $output) {
    fwrite($type === Process::ERR ? STDERR : STDOUT, $output);
}));
