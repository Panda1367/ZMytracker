<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_the_home_page_redirects_to_trackers(): void
    {
        $response = $this->get('/');

        $response->assertRedirectToRoute('trackers.index');
    }
}
