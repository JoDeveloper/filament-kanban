<?php

use Jodeveloper\FilamentKanban\Pages\KanbanBoard;

$root = dirname(__DIR__);
$source = $root . '/build/baseline/src';
$loader = require $root . '/vendor/autoload.php';
$loader->addPsr4('Jodeveloper\\FilamentKanban\\', $source, true);

if ((new ReflectionClass(KanbanBoard::class))->getFileName() !== $source . '/Pages/KanbanBoard.php') {
    throw new RuntimeException('Extract the 1.0.2 baseline into build/baseline first.');
}

fwrite(STDOUT, "Baseline source: $source\n");
