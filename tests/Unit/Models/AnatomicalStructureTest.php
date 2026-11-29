<?php

namespace Tests\Unit\Models;

use App\Models\AnatomicalStructure;
use App\Models\AnatomicalSystem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AnatomicalStructureTest extends TestCase
{
    use RefreshDatabase;

    public function test_published_scope_requires_an_approved_published_structure_and_system(): void
    {
        $publishedSystem = AnatomicalSystem::factory()->create(['is_published' => true]);
        $hiddenSystem = AnatomicalSystem::factory()->create(['is_published' => false]);
        $published = AnatomicalStructure::factory()->for($publishedSystem, 'system')->create();
        AnatomicalStructure::factory()->for($publishedSystem, 'system')->create([
            'review_status' => 'draft',
            'published_at' => null,
        ]);
        AnatomicalStructure::factory()->for($hiddenSystem, 'system')->create();

        $structures = AnatomicalStructure::query()->published()->get();

        $this->assertCount(1, $structures);
        $this->assertTrue($structures->first()->is($published));
    }

    public function test_uses_slug_for_route_model_binding(): void
    {
        $structure = AnatomicalStructure::factory()->make(['slug' => 'heart']);

        $this->assertSame('slug', $structure->getRouteKeyName());
    }
}
