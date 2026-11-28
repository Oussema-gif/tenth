<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_boots_with_public_brand_props(): void
    {
        $this->withoutVite()->get('/')->assertOk()->assertSee('Tenth');
    }
}
