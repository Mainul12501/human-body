<?php

namespace App\Http\Controllers;

use App\Models\AnatomicalStructure;
use App\Models\AssetRelease;
use Illuminate\Http\JsonResponse;

class AnatomyManifestController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $release = AssetRelease::query()
            ->where('status', 'published')
            ->whereNotNull('published_at')
            ->with(['assets' => fn ($query) => $query->where('is_published', true)->orderBy('id')])
            ->latest('published_at')
            ->first();

        $structures = AnatomicalStructure::query()
            ->published()
            ->with('system:id,slug,name,color')
            ->orderBy('name')
            ->get()
            ->map(fn (AnatomicalStructure $structure): array => [
                'slug' => $structure->slug,
                'meshKey' => $structure->mesh_key,
                'name' => $structure->name,
                'system' => $structure->system->slug,
                'systemName' => $structure->system->name,
                'color' => $structure->color,
                'region' => $structure->body_region,
                'type' => $structure->structure_type,
                'laterality' => $structure->laterality,
                'isPlaceholder' => $structure->is_placeholder,
            ]);

        return response()->json([
            'schemaVersion' => 1,
            'assetRelease' => $release?->version ?? 'procedural-demo-v1',
            'modelType' => $release === null ? 'procedural-placeholder' : 'glb-atlas',
            'medicalAccuracy' => 'educational-not-diagnostic',
            'licence' => $release?->license_identifier,
            'attributionUrl' => $release === null ? null : route('anatomy.attribution'),
            'assets' => $release?->assets->map(fn ($asset): array => [
                'system' => $asset->system_slug,
                'url' => asset($asset->path),
                'bytes' => $asset->bytes,
                'sha256' => $asset->sha256,
                'format' => $asset->format,
            ])->values() ?? [],
            'structures' => $structures,
        ])->setPublic()->setMaxAge(300);
    }
}
