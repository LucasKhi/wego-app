<?php

namespace Tests\Feature;

use App\Support\AppRoutes;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DesignSystemShowcaseTest extends TestCase
{
    public function test_design_system_showcase_renders_via_inertia(): void
    {
        $this->assertSame(url(AppRoutes::DESIGN_SYSTEM), route(AppRoutes::NAME_DESIGN_SYSTEM));

        $this->get(AppRoutes::DESIGN_SYSTEM)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('DesignSystem/Showcase'));
    }
}
