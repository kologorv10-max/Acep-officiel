<?php

namespace Tests\Feature;

use Tests\TestCase;

/** Tant que le site public n'est pas construit, l'accueil mène à la maquette officielle (alias Apache /maquette). */
class AccueilProvisoireTest extends TestCase
{
    public function test_l_accueil_mene_a_la_maquette(): void
    {
        $this->get('/')->assertRedirect('/maquette/');
    }
}
