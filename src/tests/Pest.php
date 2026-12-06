<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature', '../Modules/Core/tests/Feature');

pest()->extend(TestCase::class)
    ->in('Unit', '../Modules/Core/tests/Unit');
