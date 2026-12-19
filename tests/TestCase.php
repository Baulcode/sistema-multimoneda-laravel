<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /** Cada test parte de los datos de ejemplo: PEN (base), USD, CLP y 8 productos. */
    protected bool $seed = true;
}
