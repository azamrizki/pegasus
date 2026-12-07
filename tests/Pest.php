<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Every feature test runs on the application's TestCase with a fresh database. Unit tests stay
 * plain PHPUnit cases: they cover code that does not need the framework.
 */
pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');
