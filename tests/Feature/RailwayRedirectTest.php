<?php

namespace Tests\Feature;

use Tests\TestCase;

class RailwayRedirectTest extends TestCase
{
    public function test_domain_cutover_preserves_paths_and_queries(): void
    {
        config(['app.url' => 'https://seekhoza.com']);
        $this->get('https://tution.up.railway.app/register?role=teacher')
            ->assertStatus(308)->assertRedirect('https://seekhoza.com/register?role=teacher');
        $this->get('https://www.seekhoza.com/student/login?next=classes')
            ->assertStatus(308)->assertRedirect('https://seekhoza.com/student/login?next=classes');
        $this->get('https://seekhoza.com/up')->assertOk();
        $this->get('https://tution.up.railway.app/up')->assertOk();
    }
}
