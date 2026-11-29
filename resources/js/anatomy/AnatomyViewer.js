import * as THREE from 'three';
import { OrbitControls } from 'three/addons/controls/OrbitControls.js';

const DEFAULT_CAMERA_POSITION = new THREE.Vector3(0, 1.1, 9.5);
const DEFAULT_TARGET = new THREE.Vector3(0, 0.8, 0);

export class AnatomyViewer {
    constructor(host) {
        this.host = host;
        this.status = document.querySelector('#anatomy-viewer-status');
        this.manifestUrl = host.dataset.manifestUrl;
        this.scene = new THREE.Scene();
        this.camera = new THREE.PerspectiveCamera(35, 1, 0.05, 100);
        this.renderer = new THREE.WebGLRenderer({ alpha: true, antialias: true });
        this.controls = new OrbitControls(this.camera, this.renderer.domElement);
        this.raycaster = new THREE.Raycaster();
        this.pointer = new THREE.Vector2();
        this.pointerStart = new THREE.Vector2();
        this.clock = new THREE.Clock();
        this.model = new THREE.Group();
        this.importedModel = new THREE.Group();
        this.systemGroups = new Map();
        this.structureObjects = new Map();
        this.selectableMeshes = [];
        this.selectedObject = null;
        this.selectedMaterials = [];
        this.animationFrame = null;
        this.destroyed = false;

        this.handlePointerDown = this.handlePointerDown.bind(this);
        this.handlePointerUp = this.handlePointerUp.bind(this);
        this.animate = this.animate.bind(this);
    }

    async init() {
        this.configureRenderer();
        this.configureScene();
        this.bindEvents();

        try {
            const response = await fetch(this.manifestUrl, {
                headers: { Accept: 'application/json' },
            });

            if (!response.ok) {
                throw new Error(`Anatomy manifest returned ${response.status}.`);
            }

            this.manifest = await response.json();
            this.createProceduralModel(this.manifest.structures);
            this.scene.add(this.model);
            if (this.manifest.assets?.length) {
                await this.loadAtlasAssets(this.manifest.assets);
            }
            this.focusStructure('heart', false);
            this.setStatus(this.manifest.assets?.length ? '3D anatomy atlas ready' : 'Illustrative model ready');
            this.animate();
        } catch (error) {
            this.setStatus('Viewer could not load');
            this.host.dispatchEvent(new CustomEvent('anatomy:asset-error', {
                bubbles: true,
                detail: { code: 'manifest-load-failed' },
            }));
            console.error('Unable to initialize the anatomy viewer.', error);
        }
    }

    configureRenderer() {
        this.renderer.setPixelRatio(Math.min(window.devicePixelRatio, 2));
        this.renderer.setSize(this.host.clientWidth, this.host.clientHeight, false);
        this.renderer.outputColorSpace = THREE.SRGBColorSpace;
        this.renderer.toneMapping = THREE.ACESFilmicToneMapping;
        this.renderer.toneMappingExposure = 1.05;
        this.renderer.shadowMap.enabled = true;
        this.renderer.shadowMap.type = THREE.PCFSoftShadowMap;
        this.renderer.domElement.className = 'anatomy-canvas';
        this.renderer.domElement.setAttribute('aria-label', 'Rotatable three-dimensional human anatomy model');
        this.renderer.domElement.setAttribute('role', 'img');
        this.host.append(this.renderer.domElement);

        this.camera.position.copy(DEFAULT_CAMERA_POSITION);
        this.controls.target.copy(DEFAULT_TARGET);
        this.controls.enableDamping = true;
        this.controls.dampingFactor = 0.06;
        this.controls.minDistance = 4.2;
        this.controls.maxDistance = 16;
        this.controls.maxPolarAngle = Math.PI * 0.96;
        this.controls.update();

        this.resizeObserver = new ResizeObserver(() => this.resize());
        this.resizeObserver.observe(this.host);
    }

    configureScene() {
        this.scene.background = new THREE.Color('#07111d');
        this.scene.fog = new THREE.FogExp2('#07111d', 0.035);

        const hemisphere = new THREE.HemisphereLight('#dff8ff', '#142032', 2.2);
        const key = new THREE.DirectionalLight('#ecfbff', 4.2);
        const rim = new THREE.DirectionalLight('#67e8f9', 2.2);

        key.position.set(4, 7, 6);
        key.castShadow = true;
        key.shadow.mapSize.set(1024, 1024);
        rim.position.set(-5, 3, -4);
        this.scene.add(hemisphere, key, rim);

        const floor = new THREE.Mesh(
            new THREE.CircleGeometry(3.8, 64),
            new THREE.MeshStandardMaterial({
                color: '#0d1d2b',
                metalness: 0.15,
                roughness: 0.82,
                transparent: true,
                opacity: 0.75,
            }),
        );
        floor.rotation.x = -Math.PI / 2;
        floor.position.y = -3.05;
        floor.receiveShadow = true;
        this.scene.add(floor);

        const grid = new THREE.GridHelper(7.5, 18, '#1b6172', '#153142');
        grid.position.y = -3.035;
        grid.material.transparent = true;
        grid.material.opacity = 0.24;
        this.scene.add(grid);
    }

    createProceduralModel(structures) {
        const structureBySlug = new Map(structures.map((structure) => [structure.slug, structure]));

        for (const structure of structures) {
            if (!this.systemGroups.has(structure.system)) {
                const group = new THREE.Group();
                group.name = `${structure.system}-system`;
                this.systemGroups.set(structure.system, group);
                this.model.add(group);
            }
        }

        this.createBodyShell();

        this.addStructure(structureBySlug.get('skull'), new THREE.SphereGeometry(0.59, 40, 28), {
            position: [0, 3.17, 0], scale: [0.92, 1.08, 0.9], opacity: 0.42, roughness: 0.72,
        });
        this.addStructure(structureBySlug.get('brain'), new THREE.SphereGeometry(0.43, 40, 28), {
            position: [0, 3.2, 0.08], scale: [0.95, 0.82, 0.9], roughness: 0.8,
        });
        this.addStructure(structureBySlug.get('vertebral-column'), new THREE.CapsuleGeometry(0.09, 2.7, 8, 16), {
            position: [0, 0.65, -0.3], roughness: 0.75,
        });
        this.createRibCage(structureBySlug.get('rib-cage'));
        this.addLimbBone(structureBySlug.get('left-humerus'), -1.12, 1.1, -0.13);
        this.addLimbBone(structureBySlug.get('right-humerus'), 1.12, 1.1, 0.13);
        this.addLimbBone(structureBySlug.get('left-femur'), -0.42, -1.42, -0.025, 1.65, 0.14);
        this.addLimbBone(structureBySlug.get('right-femur'), 0.42, -1.42, 0.025, 1.65, 0.14);

        this.addStructure(structureBySlug.get('left-lung'), new THREE.CapsuleGeometry(0.33, 0.72, 12, 24), {
            position: [-0.34, 1.42, 0.2], rotation: [0, 0, -0.08], scale: [0.78, 1, 0.58], opacity: 0.82,
        });
        this.addStructure(structureBySlug.get('right-lung'), new THREE.CapsuleGeometry(0.36, 0.78, 12, 24), {
            position: [0.36, 1.42, 0.2], rotation: [0, 0, 0.08], scale: [0.82, 1, 0.62], opacity: 0.82,
        });
        this.addStructure(structureBySlug.get('heart'), new THREE.SphereGeometry(0.31, 36, 24), {
            position: [-0.08, 1.06, 0.5], rotation: [0, 0, -0.35], scale: [0.85, 1.18, 0.78], metalness: 0.05,
        });
        this.addStructure(structureBySlug.get('aorta'), new THREE.CapsuleGeometry(0.075, 1.8, 8, 16), {
            position: [0.07, 0.46, 0.18], roughness: 0.38, metalness: 0.08,
        });
        this.addStructure(structureBySlug.get('liver'), new THREE.SphereGeometry(0.49, 36, 24), {
            position: [0.31, 0.25, 0.32], rotation: [0.08, 0, -0.08], scale: [1.35, 0.5, 0.72], roughness: 0.72,
        });
        this.addStructure(structureBySlug.get('stomach'), new THREE.CapsuleGeometry(0.22, 0.48, 12, 24), {
            position: [-0.3, 0.15, 0.34], rotation: [0, 0, -0.38], scale: [0.84, 1, 0.72], roughness: 0.68,
        });

        this.model.rotation.y = -0.08;
    }

    async loadAtlasAssets(assets) {
        this.importedModel.name = 'imported-anatomy-atlas';
        this.model.add(this.importedModel);
        const results = await Promise.allSettled(assets.map(async (asset) => {
            this.setStatus(`Loading ${asset.system}…`);
            const scene = await this.loadGlb(asset.url);
            scene.name = `${asset.system}-atlas`;
            scene.userData.visibleForSystems = this.visibleSystemsForAsset(asset.system);
            this.prepareImportedScene(scene, asset.system);
            this.importedModel.add(scene);
            this.systemGroups.set(`atlas:${asset.system}`, scene);
        }));

        const loaded = results.filter((result) => result.status === 'fulfilled').length;
        if (loaded === 0) {
            throw new Error('No published anatomy GLB could be loaded.');
        }

        this.normalizeImportedModel();
        if (loaded < assets.length) {
            this.setStatus(`${loaded} of ${assets.length} anatomy systems ready`);
        }
    }

    visibleSystemsForAsset(system) {
        return system === 'visceral' ? ['respiratory', 'digestive'] : [system];
    }

    prepareImportedScene(scene, sourceSystem) {
        const structures = new Map(this.manifest.structures.map((structure) => [structure.slug, structure]));
        const aliases = new Map([
            ['humerus-l', 'left-humerus'], ['humerus-r', 'right-humerus'],
            ['femur-l', 'left-femur'], ['femur-r', 'right-femur'],
            ['heart', 'heart'], ['aorta', 'aorta'], ['abdominal-aorta', 'aorta'],
            ['liver', 'liver'], ['stomach', 'stomach'],
            ['superior-lobe-of-left-lung', 'left-lung'], ['inferior-lobe-of-left-lung', 'left-lung'],
            ['superior-lobe-of-right-lung', 'right-lung'], ['middle-lobe-of-right-lung', 'right-lung'],
            ['inferior-lobe-of-right-lung', 'right-lung'],
        ]);

        scene.traverse((object) => {
            if (!object.isMesh) {
                return;
            }

            object.castShadow = true;
            object.receiveShadow = true;
            object.userData.sourceSystem = sourceSystem;
            const key = object.name.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '');
            let slug = aliases.get(key);
            if (sourceSystem === 'cardiovascular' && /^(left|right)-(atrium|ventricle)$/.test(key)) {
                slug = 'heart';
            }
            if (sourceSystem === 'cardiovascular' && key.endsWith('aorta')) {
                slug = 'aorta';
            }
            if (!slug || !structures.has(slug)) {
                return;
            }

            const existing = this.structureObjects.get(slug);
            if (existing && !existing.userData.sourceSystem) {
                existing.visible = false;
            }
            object.userData.structureSlug = slug;
            this.structureObjects.set(slug, object);
            this.selectableMeshes.push(object);
        });
    }

    normalizeImportedModel() {
        const box = new THREE.Box3().setFromObject(this.importedModel);
        if (box.isEmpty()) {
            return;
        }

        const size = box.getSize(new THREE.Vector3());
        const center = box.getCenter(new THREE.Vector3());
        const scale = 6 / Math.max(size.y, 0.001);
        this.importedModel.scale.setScalar(scale);
        this.importedModel.position.set(-center.x * scale, -3 - box.min.y * scale, -center.z * scale);
    }

    createBodyShell() {
        const shell = new THREE.Group();
        shell.name = 'body-reference-shell';
        const material = new THREE.MeshPhysicalMaterial({
            color: '#d7b5a3',
            transparent: true,
            opacity: 0.12,
            depthWrite: false,
            roughness: 0.72,
            transmission: 0.08,
            side: THREE.DoubleSide,
        });

        const addPart = (geometry, position, scale = [1, 1, 1], rotation = [0, 0, 0]) => {
            const mesh = new THREE.Mesh(geometry, material);
            mesh.position.set(...position);
            mesh.scale.set(...scale);
            mesh.rotation.set(...rotation);
            shell.add(mesh);
        };

        addPart(new THREE.SphereGeometry(0.64, 32, 24), [0, 3.18, 0], [0.95, 1.08, 0.92]);
        addPart(new THREE.CylinderGeometry(0.25, 0.29, 0.42, 24), [0, 2.55, 0]);
        addPart(new THREE.CapsuleGeometry(0.78, 1.55, 12, 28), [0, 1.35, 0], [1, 1, 0.62]);
        addPart(new THREE.SphereGeometry(0.72, 28, 20), [0, -0.02, 0], [1, 0.62, 0.65]);
        addPart(new THREE.CapsuleGeometry(0.22, 1.65, 8, 20), [-1.05, 1.16, 0], [1, 1, 1], [0, 0, -0.12]);
        addPart(new THREE.CapsuleGeometry(0.22, 1.65, 8, 20), [1.05, 1.16, 0], [1, 1, 1], [0, 0, 0.12]);
        addPart(new THREE.CapsuleGeometry(0.3, 2.15, 8, 20), [-0.42, -1.44, 0], [1, 1, 1], [0, 0, -0.03]);
        addPart(new THREE.CapsuleGeometry(0.3, 2.15, 8, 20), [0.42, -1.44, 0], [1, 1, 1], [0, 0, 0.03]);
        addPart(new THREE.SphereGeometry(0.33, 24, 16), [-0.42, -2.78, 0.16], [0.9, 0.42, 1.65]);
        addPart(new THREE.SphereGeometry(0.33, 24, 16), [0.42, -2.78, 0.16], [0.9, 0.42, 1.65]);

        this.model.add(shell);
    }

    createRibCage(structure) {
        if (!structure) {
            return;
        }

        const group = this.createStructureGroup(structure);
        for (let index = 0; index < 6; index += 1) {
            const rib = new THREE.Mesh(
                new THREE.TorusGeometry(0.62 - index * 0.025, 0.035, 10, 42),
                this.createMaterial(structure.color, 0.68),
            );
            rib.rotation.x = Math.PI / 2;
            rib.scale.z = 0.58;
            rib.position.y = 1.85 - index * 0.22;
            this.registerSelectableMesh(rib, structure.slug);
            group.add(rib);
        }

        const sternum = new THREE.Mesh(
            new THREE.CapsuleGeometry(0.045, 0.88, 6, 12),
            this.createMaterial(structure.color, 0.68),
        );
        sternum.position.set(0, 1.3, 0.56);
        this.registerSelectableMesh(sternum, structure.slug);
        group.add(sternum);
    }

    addLimbBone(structure, x, y, rotationZ, length = 1.25, radius = 0.105) {
        this.addStructure(structure, new THREE.CapsuleGeometry(radius, length, 8, 16), {
            position: [x, y, -0.02], rotation: [0, 0, rotationZ], roughness: 0.72,
        });
    }

    addStructure(structure, geometry, options = {}) {
        if (!structure) {
            geometry.dispose();
            return;
        }

        const group = this.createStructureGroup(structure);
        const material = this.createMaterial(structure.color, options.roughness, options.opacity, options.metalness);
        const mesh = new THREE.Mesh(geometry, material);
        mesh.position.set(...(options.position ?? [0, 0, 0]));
        mesh.rotation.set(...(options.rotation ?? [0, 0, 0]));
        mesh.scale.set(...(options.scale ?? [1, 1, 1]));
        mesh.castShadow = true;
        mesh.receiveShadow = true;
        this.registerSelectableMesh(mesh, structure.slug);
        group.add(mesh);
    }

    createStructureGroup(structure) {
        const group = new THREE.Group();
        group.name = structure.meshKey;
        group.userData.structureSlug = structure.slug;
        group.userData.system = structure.system;
        this.structureObjects.set(structure.slug, group);
        this.systemGroups.get(structure.system)?.add(group);
        return group;
    }

    createMaterial(color, roughness = 0.55, opacity = 1, metalness = 0.02) {
        return new THREE.MeshStandardMaterial({
            color,
            emissive: color,
            emissiveIntensity: 0.025,
            roughness,
            metalness,
            transparent: opacity < 1,
            opacity,
        });
    }

    registerSelectableMesh(mesh, slug) {
        mesh.userData.structureSlug = slug;
        this.selectableMeshes.push(mesh);
    }

    handlePointerDown(event) {
        this.pointerStart.set(event.clientX, event.clientY);
    }

    handlePointerUp(event) {
        if (this.pointerStart.distanceTo(new THREE.Vector2(event.clientX, event.clientY)) > 5) {
            return;
        }

        const bounds = this.renderer.domElement.getBoundingClientRect();
        this.pointer.x = ((event.clientX - bounds.left) / bounds.width) * 2 - 1;
        this.pointer.y = -((event.clientY - bounds.top) / bounds.height) * 2 + 1;
        this.raycaster.setFromCamera(this.pointer, this.camera);

        const hit = this.raycaster.intersectObjects(this.selectableMeshes, false)
            .find((intersection) => intersection.object.visible && intersection.object.parent?.visible);

        if (!hit) {
            return;
        }

        const slug = hit.object.userData.structureSlug;
        this.selectStructure(slug);
        window.dispatchEvent(new CustomEvent('anatomy:structure-selected', { detail: { slug } }));
    }

    selectStructure(slug) {
        this.clearSelection();
        const object = this.structureObjects.get(slug);

        if (!object) {
            return;
        }

        this.selectedObject = object;
        object.traverse((child) => {
            if (!child.isMesh || !child.material) {
                return;
            }

            const materials = Array.isArray(child.material) ? child.material : [child.material];
            for (const material of materials) {
                if ('emissiveIntensity' in material) {
                    this.selectedMaterials.push({ material, emissiveIntensity: material.emissiveIntensity });
                    material.emissiveIntensity = 0.42;
                }
            }
        });
    }

    clearSelection() {
        for (const selection of this.selectedMaterials) {
            selection.material.emissiveIntensity = selection.emissiveIntensity;
        }

        this.selectedMaterials = [];
        this.selectedObject = null;
    }

    focusStructure(slug, moveCamera = true) {
        const object = this.structureObjects.get(slug);
        if (!object) {
            return;
        }

        this.selectStructure(slug);

        if (!moveCamera) {
            return;
        }

        const box = new THREE.Box3().setFromObject(object);
        const center = box.getCenter(new THREE.Vector3());
        const size = Math.max(box.getSize(new THREE.Vector3()).length(), 0.8);
        const direction = this.camera.position.clone().sub(this.controls.target).normalize();
        const distance = THREE.MathUtils.clamp(size * 3.2, 3.8, 8);

        this.controls.target.copy(center);
        this.camera.position.copy(center).add(direction.multiplyScalar(distance));
        this.controls.update();
    }

    setSystem(system) {
        for (const [slug, group] of this.systemGroups) {
            const visibleForSystems = group.userData.visibleForSystems;
            group.visible = system === 'all'
                || slug === system
                || (Array.isArray(visibleForSystems) && visibleForSystems.includes(system));
        }

        if (this.selectedObject && !this.selectedObject.parent?.visible) {
            this.clearSelection();
        }
    }

    resetView() {
        this.camera.position.copy(DEFAULT_CAMERA_POSITION);
        this.controls.target.copy(DEFAULT_TARGET);
        this.controls.update();
    }

    async loadGlb(url) {
        const { GLTFLoader } = await import('three/addons/loaders/GLTFLoader.js');
        const { DRACOLoader } = await import('three/addons/loaders/DRACOLoader.js');
        const draco = new DRACOLoader();
        draco.setDecoderPath('/draco/');
        const loader = new GLTFLoader();
        loader.setDRACOLoader(draco);
        try {
            const gltf = await loader.loadAsync(url);
            return gltf.scene;
        } finally {
            draco.dispose();
        }
    }

    bindEvents() {
        this.renderer.domElement.addEventListener('pointerdown', this.handlePointerDown);
        this.renderer.domElement.addEventListener('pointerup', this.handlePointerUp);

        this.resetButton = document.querySelector('[data-viewer-action="reset"]');
        this.fullscreenButton = document.querySelector('[data-viewer-action="fullscreen"]');
        this.resetHandler = () => this.resetView();
        this.fullscreenHandler = () => this.host.closest('section')?.requestFullscreen?.();
        this.resetButton?.addEventListener('click', this.resetHandler);
        this.fullscreenButton?.addEventListener('click', this.fullscreenHandler);

        this.focusHandler = (event) => this.focusStructure(event.detail.slug);
        this.systemHandler = (event) => this.setSystem(event.detail.system);
        window.addEventListener('anatomy:focus-structure', this.focusHandler);
        window.addEventListener('anatomy:set-system', this.systemHandler);
    }

    resize() {
        const width = this.host.clientWidth;
        const height = this.host.clientHeight;
        if (width === 0 || height === 0) {
            return;
        }

        this.camera.aspect = width / height;
        this.camera.updateProjectionMatrix();
        this.renderer.setSize(width, height, false);
    }

    animate() {
        if (this.destroyed) {
            return;
        }

        this.animationFrame = requestAnimationFrame(this.animate);
        const elapsed = this.clock.getElapsedTime();
        const heart = this.structureObjects.get('heart');
        if (heart) {
            const pulse = 1 + Math.max(0, Math.sin(elapsed * 4.4)) * 0.035;
            heart.scale.setScalar(pulse);
        }

        this.controls.update();
        this.renderer.render(this.scene, this.camera);
    }

    setStatus(message) {
        if (this.status) {
            this.status.textContent = message;
        }
    }

    destroy() {
        this.destroyed = true;
        cancelAnimationFrame(this.animationFrame);
        this.resizeObserver?.disconnect();
        this.controls.dispose();
        this.renderer.domElement.removeEventListener('pointerdown', this.handlePointerDown);
        this.renderer.domElement.removeEventListener('pointerup', this.handlePointerUp);
        this.resetButton?.removeEventListener('click', this.resetHandler);
        this.fullscreenButton?.removeEventListener('click', this.fullscreenHandler);
        window.removeEventListener('anatomy:focus-structure', this.focusHandler);
        window.removeEventListener('anatomy:set-system', this.systemHandler);

        this.scene.traverse((object) => {
            object.geometry?.dispose();
            const materials = Array.isArray(object.material) ? object.material : [object.material];
            for (const material of materials) {
                if (!material) {
                    continue;
                }
                for (const value of Object.values(material)) {
                    if (value?.isTexture) {
                        value.dispose();
                    }
                }
                material.dispose?.();
            }
        });

        this.renderer.dispose();
        this.renderer.domElement.remove();
    }
}
