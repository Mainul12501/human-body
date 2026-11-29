import { createHash } from 'node:crypto';
import { copyFile, mkdir, readFile, rename, rm, writeFile } from 'node:fs/promises';
import { basename, dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';

const projectRoot = join(dirname(fileURLToPath(import.meta.url)), '..', '..', '..');
const outputRoot = join(projectRoot, 'public', 'models', 'anatomy', 'z-anatomy-web-v1');
const commit = '8ca3b7421bcfbe88b85859eb1983d5cf79f21749';
const repository = 'https://github.com/nqwrc/3d-anatomy';
const rawBase = `https://raw.githubusercontent.com/nqwrc/3d-anatomy/${commit}`;

// nervous.glb is intentionally excluded: the upstream NOTICE identifies embedded
// brain/white-matter work without a confirmed redistribution licence.
const publishedModels = [
    ['skeletal', 'skeletal.glb'],
    ['joints', 'joints.glb'],
    ['muscular', 'muscular.glb'],
    ['cardiovascular', 'cardiovascular.glb'],
    ['lymphatic', 'lymphatic.glb'],
    ['visceral', 'visceral.glb'],
];

const supportingFiles = [
    ['LICENSE', 'LICENSE'],
    ['NOTICE', 'NOTICE'],
    ['public/models/License.txt', 'UPSTREAM-ASSET-LICENSES.txt'],
    ['public/data/systems.json', 'data/systems.json'],
    ['public/data/lexicon.json', 'data/lexicon.json'],
];

async function download(source, destination) {
    const response = await fetch(`${rawBase}/${source}`);
    if (!response.ok) {
        throw new Error(`Download failed (${response.status}): ${source}`);
    }

    const bytes = Buffer.from(await response.arrayBuffer());
    const target = join(outputRoot, destination);
    const temporary = `${target}.download`;
    await mkdir(dirname(target), { recursive: true });
    await writeFile(temporary, bytes);
    await rename(temporary, target);

    return {
        path: destination.replaceAll('\\', '/'),
        bytes: bytes.length,
        sha256: createHash('sha256').update(bytes).digest('hex'),
    };
}

async function copyDracoDecoder() {
    const source = join(projectRoot, 'node_modules', 'three', 'examples', 'jsm', 'libs', 'draco');
    const target = join(projectRoot, 'public', 'draco');
    const files = ['draco_decoder.js', 'draco_decoder.wasm', 'draco_wasm_wrapper.js'];
    await mkdir(target, { recursive: true });
    await Promise.all(files.map((file) => copyFile(join(source, file), join(target, file))));
}

await rm(outputRoot, { recursive: true, force: true });
await mkdir(outputRoot, { recursive: true });

const assets = [];
for (const [system, filename] of publishedModels) {
    const file = await download(`public/models/${filename}`, filename);
    const magic = await readFile(join(outputRoot, filename));
    if (magic.subarray(0, 4).toString('ascii') !== 'glTF') {
        throw new Error(`${filename} is not a valid binary glTF file.`);
    }
    assets.push({ ...file, system, format: 'glb' });
}

for (const [source, destination] of supportingFiles) {
    await download(source, destination);
}

await copyDracoDecoder();

const manifest = {
    schemaVersion: 1,
    version: 'z-anatomy-web-v1',
    source: { repository, commit },
    licence: 'CC-BY-NC-SA-4.0',
    commercialUse: false,
    attributionPath: 'NOTICE',
    excluded: [{ path: 'nervous.glb', reason: 'Unresolved embedded asset provenance; not published.' }],
    assets,
};

await writeFile(join(outputRoot, 'manifest.json'), `${JSON.stringify(manifest, null, 2)}\n`);
console.log(`Downloaded ${assets.length} validated GLB assets to ${outputRoot}`);
console.log(`Total published bytes: ${assets.reduce((total, asset) => total + asset.bytes, 0)}`);
