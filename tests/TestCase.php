<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /** HTML d'une page sans le nonce de la CSP (différent à chaque requête), pour comparer deux affichages. */
    protected function sansNonce(string $html): string
    {
        return preg_replace('/nonce="[^"]*"/', 'nonce=""', $html);
    }
}
