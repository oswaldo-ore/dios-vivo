<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * Root URL redirects unauthenticated visitors to /admin/ (then to login).
     */
    public function test_root_redirects(): void
    {
        $response = $this->get('/');
        $response->assertRedirect('admin/');
    }
}
