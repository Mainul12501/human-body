<?php

namespace Database\Seeders;

use App\Models\AssetRelease;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;

class AnatomyAssetSeeder extends Seeder
{
    public function run(): void
    {
        $manifestPath = public_path('models/anatomy/z-anatomy-web-v1/manifest.json');

        if (! File::exists($manifestPath)) {
            $this->command?->warn('Anatomy GLBs are not installed. Run: npm run anatomy:fetch-assets');

            return;
        }

        $manifest = json_decode(File::get($manifestPath), true, flags: JSON_THROW_ON_ERROR);
        $notice = File::get(dirname($manifestPath).DIRECTORY_SEPARATOR.'NOTICE');

        $release = AssetRelease::query()->updateOrCreate(
            ['version' => $manifest['version']],
            [
                'status' => 'published',
                'source_name' => 'Z-Anatomy web model derivative',
                'source_url' => $manifest['source']['repository'],
                'source_version' => $manifest['source']['commit'],
                'license_identifier' => $manifest['licence'],
                'attribution' => $notice,
                'manifest_path' => 'models/anatomy/z-anatomy-web-v1/manifest.json',
                'manifest_sha256' => hash_file('sha256', $manifestPath),
                'published_at' => now(),
            ],
        );

        foreach ($manifest['assets'] as $asset) {
            $release->assets()->updateOrCreate(
                ['path' => 'models/anatomy/z-anatomy-web-v1/'.$asset['path']],
                [
                    'system_slug' => $asset['system'],
                    'format' => $asset['format'],
                    'bytes' => $asset['bytes'],
                    'sha256' => $asset['sha256'],
                    'is_published' => true,
                ],
            );
        }
    }
}
