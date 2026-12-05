<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_beranda_terbuka_walau_belum_ada_data(): void
    {
        $this->withoutVite();
        $this->get('/')->assertOk()->assertSee('Belum ada jadwal');
        $this->get('/up')->assertOk();
    }
}
