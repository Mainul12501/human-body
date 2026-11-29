<?php

namespace Tests\Feature;

use App\Models\AnatomicalStructure;
use App\Models\AssetRelease;
use App\Models\ModelAsset;
use Database\Seeders\AnatomySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AnatomyManifestControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_manifest_returns_published_structure_metadata(): void
    {
        $this->seed(AnatomySeeder::class);

        $response = $this->getJson(route('anatomy.manifest'));

        $response
            ->assertOk()
            ->assertJsonPath('schemaVersion', 1)
            ->assertJsonPath('modelType', 'procedural-placeholder')
            ->assertJsonFragment([
                'slug' => 'heart',
                'meshKey' => 'heart',
                'system' => 'cardiovascular',
                'isPlaceholder' => true,
            ]);
    }

    public function test_manifest_does_not_expose_draft_structures(): void
    {
        $draft = AnatomicalStructure::factory()->create([
            'slug' => 'private-draft',
            'mesh_key' => 'private-draft',
            'review_status' => 'draft',
            'published_at' => null,
        ]);

        $response = $this->getJson(route('anatomy.manifest'));

        $response
            ->assertOk()
            ->assertJsonMissing(['slug' => $draft->slug]);
    }

    public function test_manifest_exposes_only_assets_from_the_published_release(): void
    {
        $published = AssetRelease::factory()->create(['version' => 'published-v1']);
        ModelAsset::factory()->for($published, 'release')->create([
            'system_slug' => 'cardiovascular',
            'path' => 'models/anatomy/published/cardiovascular.glb',
        ]);
        ModelAsset::factory()->for($published, 'release')->create([
            'path' => 'models/anatomy/published/private.glb',
            'is_published' => false,
        ]);

        $draft = AssetRelease::factory()->create([
            'version' => 'draft-v2',
            'status' => 'draft',
            'published_at' => null,
        ]);
        ModelAsset::factory()->for($draft, 'release')->create([
            'path' => 'models/anatomy/draft/secret.glb',
        ]);

        $this->getJson(route('anatomy.manifest'))
            ->assertOk()
            ->assertJsonPath('assetRelease', 'published-v1')
            ->assertJsonPath('modelType', 'glb-atlas')
            ->assertJsonCount(1, 'assets')
            ->assertJsonPath('assets.0.system', 'cardiovascular')
            ->assertJsonMissing(['url' => asset('models/anatomy/published/private.glb')])
            ->assertJsonMissing(['url' => asset('models/anatomy/draft/secret.glb')]);
    }
}
