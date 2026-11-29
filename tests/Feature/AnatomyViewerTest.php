<?php

namespace Tests\Feature;

use App\Models\AnatomicalStructure;
use Database\Seeders\AnatomySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AnatomyViewerTest extends TestCase
{
    use RefreshDatabase;

    public function test_anatomy_page_renders_the_livewire_viewer(): void
    {
        $this->withoutVite();
        $this->seed(AnatomySeeder::class);

        $response = $this->get('/');

        $response
            ->assertOk()
            ->assertSeeLivewire('anatomy-viewer')
            ->assertSee('Interactive 3D Anatomy')
            ->assertSee('Educational prototype');
    }

    public function test_selecting_a_published_structure_updates_details_and_dispatches_focus_event(): void
    {
        $this->seed(AnatomySeeder::class);

        Livewire::test('anatomy-viewer')
            ->call('selectStructure', 'brain')
            ->assertSet('selectedSlug', 'brain')
            ->assertSee('Integrates sensory information')
            ->assertDispatched('anatomy:focus-structure', slug: 'brain');
    }

    public function test_unpublished_structure_cannot_be_selected(): void
    {
        $this->seed(AnatomySeeder::class);
        $draft = AnatomicalStructure::factory()->create([
            'slug' => 'draft-organ',
            'mesh_key' => 'draft-organ',
            'review_status' => 'draft',
            'published_at' => null,
        ]);

        Livewire::test('anatomy-viewer')
            ->call('selectStructure', $draft->slug)
            ->assertSet('selectedSlug', 'heart')
            ->assertNotDispatched('anatomy:focus-structure');
    }

    public function test_search_filters_the_visible_structure_list(): void
    {
        $this->seed(AnatomySeeder::class);

        Livewire::test('anatomy-viewer')
            ->set('query', 'femur')
            ->assertSee('Left femur')
            ->assertSee('Right femur')
            ->assertDontSee('Brain');
    }
}
