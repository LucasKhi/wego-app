<?php

namespace Tests\Feature;

use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DesignSystemShowcaseTest extends TestCase
{
    public function test_design_system_showcase_renders_via_inertia(): void
    {
        $this->get(route('design-system'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('DesignSystem/Showcase'));
    }
}
