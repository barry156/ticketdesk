<?php

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

// Tests that run migrations themselves cannot be wrapped in a transaction.
pest()->extend(TestCase::class)
    ->use(DatabaseMigrations::class)
    ->in('Integration');
