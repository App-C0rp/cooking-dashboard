<?php

declare(strict_types=1);

/*
| The module dependency graph. Each module lists the modules it may use; anything else is a boundary violation.
| Dependencies only point one way: add a module here when you create it.
*/
const MODULE_DEPENDENCIES = [
    'Catalog' => [],
    'Recipe' => ['Catalog'],
    'Explore' => ['Recipe'],
];

it('declares the dependencies of every module', function (): void {
    $modulesOnDisk = array_map('basename', glob(dirname(__DIR__, 2).'/Modules/*', GLOB_ONLYDIR));

    expect(array_keys(MODULE_DEPENDENCIES))->toEqualCanonicalizing($modulesOnDisk);
});

foreach (MODULE_DEPENDENCIES as $module => $allowedModules) {
    arch("{$module} uses strict types")
        ->expect("Modules\\{$module}")
        ->toUseStrictTypes();

    $forbiddenModules = array_diff(array_keys(MODULE_DEPENDENCIES), [$module, ...$allowedModules]);

    if ($forbiddenModules === []) {
        continue;
    }

    arch("{$module} uses only the modules it depends on")
        ->expect("Modules\\{$module}")
        ->not->toUse(array_map(fn (string $forbiddenModule): string => "Modules\\{$forbiddenModule}", $forbiddenModules));
}

arch('the shared kernel does not depend on any module')
    ->expect('App')
    ->not->toUse('Modules');
