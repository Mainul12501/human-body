# Interactive 3D Human Anatomy Platform — Master Plan

## 1. Document Control

| Field | Value |
|---|---|
| Status | Phase 2 implementation in progress |
| Product type | Educational interactive 3D anatomy web application |
| Distribution model | Non-commercial educational project |
| Backend | Laravel |
| UI | Blade, Livewire, and Alpine.js |
| 3D engine | Three.js using WebGL/WebGPU where supported |
| Primary 3D format | glTF 2.0 / binary GLB |
| Initial anatomy source | BodyParts3D, supplemented only by licence-compatible assets |
| Safety classification | Educational; not diagnostic, treatment-planning, or patient-specific software |

This is the controlling implementation plan. Update it when an architectural decision, data source, licence, milestone, or acceptance criterion changes.

### 1.1 Implemented baseline (2026-11-29)

- Laravel, Livewire, Alpine.js, Tailwind CSS, and Three.js viewer lifecycle are operational.
- Database-backed anatomical systems and reviewed prototype structure details are searchable and selectable.
- Six pinned, modular GLBs are published for skeletal, joint, muscular, cardiovascular, lymphatic, and visceral anatomy.
- An asset release registry records source revision, licence, attribution, byte size, and SHA-256 checksums.
- A reproducible `npm run anatomy:fetch-assets` pipeline downloads and validates the approved model bundle and installs the Draco decoder.
- The nervous-system GLB remains blocked because embedded brain/white-matter provenance is incomplete; illustrative fallback geometry is used instead.
- Attribution is visible at `/attribution`, and the viewer/API fall back safely when no release is installed.

This baseline does not complete the full product. Per-mesh content expansion, medical review, blood-flow routes, administration workflows, guided learning, accessibility audit, performance profiling, and release hardening remain governed by the phases below.

## 2. Product Vision

Build a browser-based human anatomy platform in which users can explore the body by system, region, and named structure; select an anatomical structure in 3D; read medically reviewed information about it; understand relationships with nearby structures; and view simplified educational animations such as systemic and pulmonary blood flow.

The application must be usable on modern desktop and mobile browsers without requiring a native application or browser plugin.

## 3. Product Boundaries

### 3.1 In scope

- Full-body 3D exploration with orbit, pan, zoom, focus, reset, and fullscreen controls.
- Anatomical layers for bones, muscles, organs, arteries, veins, nerves, lymphatics, fascia, and skin when source data is available.
- Search and hierarchical browsing by body system, body region, and structure name.
- Click or tap selection of individually named structures.
- Hide, show, isolate, fade, and X-ray operations.
- A medically reviewed information page/panel for each supported structure.
- Structure relationships, including parent, child, nearby, supplied-by, drains-to, innervated-by, and connects-to.
- Educational blood-flow routes with direction, oxygenation state, sequence, and narration.
- Labels, bookmarks, guided tours, and basic quizzes.
- An administration interface for anatomical content, citations, review status, translations, and asset mappings.
- Desktop and mobile responsive layouts.
- Accessibility fallbacks for information that cannot be conveyed through the canvas alone.

### 3.2 Explicitly out of scope for the initial product

- Medical diagnosis, treatment recommendations, surgical planning, or emergency guidance.
- Patient-specific anatomy generated from CT or MRI data.
- Computational fluid dynamics or clinically accurate haemodynamic simulation.
- Representation of every microscopic capillary, arteriole, venule, neuron, or lymphatic vessel.
- Claims that animated speed, pressure, pulse, colour, or particle density represents a particular patient.
- Multiplayer, VR/AR, native mobile applications, and offline installation in the first release.

### 3.3 Anatomical level-of-detail policy

Use four explicit levels so that “all parts” has a testable meaning:

1. **Core:** major systems, organs, bones, muscles, nerves, arteries, and veins.
2. **Regional:** named branches and structures commonly taught in undergraduate anatomy.
3. **Advanced:** smaller clinically relevant named structures where reliable meshes and reviewed content exist.
4. **Microscopic:** diagrams or explanatory content only; not individual 3D meshes unless a dedicated module is later approved.

## 4. Success Criteria

The first public release is successful when:

- A user can load the viewer, select a system, find a named structure, isolate it, and read its reviewed details.
- Every selectable production mesh maps to exactly one stable anatomical record or an explicitly documented composite record.
- Every published anatomical description has at least one source citation and a recorded review state.
- Systemic and pulmonary circulation can be played, paused, stepped, and explained without implying clinical simulation.
- The experience remains usable with keyboard navigation and without relying solely on colour.
- Target devices meet the agreed performance budgets in Section 15.
- No production asset lacks recorded provenance, attribution, and redistribution terms.

## 5. Users and Roles

### 5.1 Public user

- Explore anatomy and circulation.
- Search, filter, isolate, and compare structures.
- Follow guided lessons and take quizzes.
- Open citations and safety information.

### 5.2 Registered learner

- All public capabilities.
- Save bookmarks, viewer state, tour progress, and quiz attempts.

### 5.3 Content editor

- Draft and edit descriptions, labels, relationships, and learning content.
- Attach citations and media.
- Cannot publish medically sensitive content unless also assigned as a reviewer.

### 5.4 Medical reviewer

- Review, approve, reject, and retire anatomical content.
- Record review notes, source edition, and review date.

### 5.5 Administrator

- Manage users, roles, datasets, model releases, mesh mappings, translations, and system configuration.
- Publish only asset releases that pass validation and licence checks.

## 6. Technical Architecture

```text
Browser
├── Blade layout
├── Livewire components
│   ├── search and filters
│   ├── structure details
│   ├── bookmarks, tours, and quizzes
│   └── admin/content workflows
├── Alpine.js
│   └── small local UI state and menus
└── Three.js viewer (client-owned state)
    ├── renderer, scene, camera, lights, controls
    ├── GLB loading and caching
    ├── selection and highlighting
    ├── layer visibility and clipping
    └── flow-path and particle animation

Laravel
├── web routes and Livewire actions
├── JSON endpoints for viewer metadata
├── models, policies, validation, and review workflow
├── queues for imports, validation, and asset processing
├── relational database
└── object storage/CDN for versioned GLB assets
```

### 6.1 Ownership boundary

Livewire owns server-backed interface and content state. Three.js owns all high-frequency 3D state, including the render loop, camera, pointer movement, animation time, particles, clipping planes, materials, and transient selection effects.

Never send camera movement, animation frames, pointer movement, or particle updates through Livewire. Use `wire:ignore` on the canvas host. Exchange only meaningful domain events such as `structure-selected`, `system-visibility-changed`, `focus-structure`, and `play-flow-route`.

### 6.2 Proposed source layout

```text
app/
├── Domain/Anatomy/
├── Domain/Learning/
├── Domain/Assets/
├── Livewire/Viewer/
├── Livewire/Admin/
├── Http/Controllers/Api/
├── Jobs/Anatomy/
├── Policies/
└── Services/

resources/
├── js/anatomy/
│   ├── AnatomyViewer.js
│   ├── AssetLoader.js
│   ├── SelectionManager.js
│   ├── LayerManager.js
│   ├── FlowAnimator.js
│   ├── ClippingManager.js
│   ├── ViewerEventBridge.js
│   └── dispose.js
├── views/livewire/
└── css/

storage/app/anatomy-source/       # private source assets; never public directly
public/build/                     # Vite output only
```

Production GLBs should normally be delivered from versioned object storage or a CDN, not committed to Git and not served through PHP.

## 7. Core Technology Decisions

| Concern | Decision | Reason |
|---|---|---|
| Server application | Laravel | Existing application and suitable content/admin/API platform |
| Reactive UI | Livewire | Server-driven content and forms without a separate SPA |
| Small browser interactions | Alpine.js | Lightweight companion for Livewire |
| 3D runtime | Three.js modules | Mature glTF loading, picking, controls, animation, materials, and clipping |
| Asset format | GLB/glTF 2.0 | Browser-oriented, compact, structured, and widely supported |
| Source editing | Blender | Mesh cleaning, naming, grouping, decimation, materials, and export |
| Mesh compression | Meshopt or Draco after device testing | Reduce transfer size while preserving acceptable decode time |
| Texture compression | KTX2/Basis where beneficial | Reduce GPU memory and download size |
| Stable identifiers | Internal anatomy slug plus source identifiers | Prevent UI/content breakage when meshes are re-exported |
| Content delivery | Versioned asset manifest | Atomic releases, cacheability, rollback, and integrity checking |

Do not introduce Vue merely to host Three.js. Reconsider an SPA framework only if later requirements demand extensive offline-first editing or large amounts of cross-page browser-only state that become awkward in Livewire.

## 8. Anatomy Data and Licensing Strategy

### 8.1 Preferred starting dataset

Start with the reduced BodyParts3D PART-OF dataset from the [official BodyParts3D download archive](https://dbarchive.biosciencedbc.jp/en/bodyparts3d/download.html). Preserve the source identifiers and hierarchy files. The archive currently states that BodyParts3D download data is under CC BY 4.0; retain a dated copy of the applicable licence and attribution statement with each imported release.

### 8.2 Supplementary datasets

- Use [Z-Anatomy](https://github.com/Z-Anatomy/Models-of-human-anatomy) as the preferred supplementary dataset for this non-commercial project, subject to per-asset review. Record and comply with CC BY-SA, CC BY-NC, and CC BY-NC-SA attribution and share-alike requirements; do not assume every included mesh has the same licence.
- Use [NIH 3D](https://3d.nih.gov/) for carefully selected individual structures only when provenance, consistency, and the item-specific licence are acceptable.
- Use [Open Anatomy Atlas](https://github.com/CognitionLabSNUC/open-anatomy-atlas) as a reference for import, hierarchy, picking, and web optimization. Its application licence does not replace the licences of its downloaded anatomy datasets.
- Evaluate a hosted commercial platform such as BioDigital separately if licensing a ready-made catalogue is preferable to owning the full asset pipeline. Do not assume viewer/API access grants raw-model redistribution rights.

### 8.3 Mandatory asset registry fields

Every source file, derived GLB, texture, and imported description must record:

- Source name and stable source URL.
- Original creator/provider.
- Source version and download date.
- Original filename and cryptographic checksum.
- Licence identifier and stored licence text/snapshot.
- Required attribution.
- Commercial-use status.
- Modification and redistribution conditions.
- Derivative files and processing history.
- Medical review status.
- Approver and approval date.

An asset without complete provenance must not enter a production manifest.

### 8.4 Content sources

Choose authoritative anatomy textbooks, peer-reviewed references, recognized anatomical terminology, or suitably licensed open educational resources. Do not copy arbitrary web summaries. Store citations at the statement or section level where practical. Separate factual content from translations so reviews can be tracked independently.

## 9. Asset Processing Pipeline

### 9.1 Pipeline stages

1. Download the source release into private source storage.
2. Verify checksum and capture source/licence metadata.
3. Import meshes and hierarchy data into a staging workspace.
4. Normalize units, origin, orientation, naming, normals, transforms, and material conventions.
5. Remove duplicates, invalid geometry, hidden helpers, and unsupported data.
6. Preserve or map the source anatomical ID to the internal stable slug.
7. Classify each mesh by system, region, side, tissue type, and level of detail.
8. Decimate only within approved visual tolerances; do not alter medically important landmarks without review.
9. Combine draw calls where appropriate while retaining per-structure selection metadata.
10. Export modular GLBs, not one monolithic full-body file.
11. Apply and compare compression variants.
12. Generate an asset manifest containing URLs, byte sizes, hashes, bounding volumes, mesh counts, and structure mappings.
13. Run automated geometry, mapping, licence, size, and load tests.
14. Perform visual and anatomical review.
15. Publish an immutable asset release and activate it atomically.

### 9.2 Proposed asset modules

```text
anatomy/{release}/
├── manifest.json
├── skeleton.glb
├── muscles.glb
├── organs.glb
├── arteries.glb
├── veins.glb
├── nervous-system.glb
├── lymphatic-system.glb
├── fascia.glb
├── skin.glb
└── flow-paths.json
```

Split modules further by region if real-device profiling shows unacceptable memory use. The manifest must allow lazy loading by system and region.

### 9.3 Mesh naming contract

- GLB node names are implementation details, not database primary keys.
- Each selectable primitive/node must carry a stable internal anatomy ID in glTF extras or the release manifest.
- IDs must not encode display language.
- Left/right and adult/sex/specimen distinctions must be explicit metadata, not inferred from names.
- A validation build must fail for duplicate IDs, missing mappings, orphan database records, or a mapping to an unpublished structure.

## 10. Domain and Database Design

Use migrations, foreign keys, indexes, factories, and seeders. Final column types should follow the project’s database conventions.

### 10.1 Primary tables

#### `anatomical_systems`

- `id`, `slug`, `name`, `description`, `display_order`, `color_token`, `is_published`

#### `anatomical_structures`

- `id`, `slug`, `preferred_name`, `latin_name`, `definition`, `function`
- `system_id`, `region_id`, `parent_id`
- `laterality`, `structure_type`, `detail_level`
- `review_status`, `reviewed_by`, `reviewed_at`, `published_at`
- timestamps and soft deletion where appropriate

#### `anatomical_identifiers`

- `structure_id`, `scheme`, `external_id`, `source_version`
- Examples: BodyParts3D/FMA/source-specific identifiers

#### `anatomical_relationships`

- `source_structure_id`, `target_structure_id`, `relationship_type`
- `direction`, `description`, `evidence_citation_id`, `review_status`
- Unique constraint covering the relationship identity

#### `structure_sections`

- `structure_id`, `section_type`, `body`, `display_order`, review fields
- Section types can include overview, location, function, blood supply, venous drainage, innervation, lymphatic drainage, clinical note, and variation

#### `citations`

- Bibliographic fields, URL/DOI/ISBN, edition, pages, licence, accessed date

#### `citation_links`

- Polymorphic link from a citation to a structure, section, relationship, route, or lesson

#### `asset_releases`

- `version`, `status`, `manifest_url`, `manifest_hash`, `source_summary`
- licence snapshot, validation report, approved/published/retired fields

#### `model_assets`

- `asset_release_id`, `system_id`, `region_id`, `url`, `hash`, `bytes`
- compression, level of detail, bounding box, mesh/triangle counts

#### `mesh_mappings`

- `model_asset_id`, `mesh_key`, `structure_id`, selection mode, material group
- Unique constraint on asset and mesh key

#### `flow_routes`

- `slug`, `name`, `description`, `route_type`, `is_educational_approximation`
- playback defaults, review and publication fields

#### `flow_segments`

- `flow_route_id`, `from_structure_id`, `to_structure_id`
- sequence, oxygenation state, direction, duration weight, path asset key
- narration, citation, and review fields

#### Learning tables

- `guided_tours`, `tour_steps`, `quizzes`, `questions`, `question_options`
- `bookmarks`, `tour_progress`, `quiz_attempts`, `quiz_answers`

#### Governance tables

- `content_revisions`, `review_assignments`, `asset_sources`, `asset_licences`, `audit_events`

### 10.2 Content lifecycle

```text
draft → in_review → approved → published → retired
                    ↘ rejected → draft
```

Published content must not be edited in place without creating a revision. Changes to published facts, structure mappings, or routes require re-review.

## 11. Viewer Features

### 11.1 Viewer foundation

- Perspective camera with constrained orbit controls.
- Canvas resizing and device-pixel-ratio cap.
- Neutral lighting and materials that preserve anatomical differentiation.
- Loading progress, retry, cancellation, and meaningful error messages.
- Proper disposal of geometry, materials, textures, event handlers, and animation frames.
- Context-loss detection and recovery guidance.

### 11.2 Selection and navigation

- Pointer raycasting on selectable meshes.
- Hover feedback only on devices that support hover.
- Click/tap selection with keyboard-accessible equivalents in the structure tree.
- Focus camera on selection using its bounding volume.
- Selection outline/highlight that remains perceivable without relying on colour alone.
- Browser history or shareable state for structure/system selection where practical.

### 11.3 Layers and dissection tools

- Show/hide systems and regions.
- Isolate selected structure.
- Fade or X-ray surrounding structures.
- Restore previous visibility state.
- Optional sagittal, coronal, and axial clipping after the core viewer is stable.
- Preset views and guided layer combinations.

### 11.4 Search

- Search preferred name, synonyms, Latin name, source identifier, system, and region.
- Return only published, mapped structures for public users.
- Selecting a result loads its asset module if necessary, makes it visible, and focuses it.

## 12. Blood-Flow Feature

### 12.1 Product definition

Blood flow is a curated directed graph and an illustrative particle/path animation. It is not computational fluid dynamics and must not display unsupported clinical measurements.

Initial routes:

- Pulmonary circulation.
- Systemic circulation overview.
- Coronary circulation.
- Cerebral circulation overview.
- Upper-limb and lower-limb overview routes.
- Hepatic portal circulation after expert review.

### 12.2 Flow data

Each segment needs a start structure, end structure, direction, oxygenation state, display path, sequence/branch information, narrative, and citation. Support branching and merging rather than assuming every route is a single line.

### 12.3 Rendering approach

- Author paths as curves or centerlines separate from vessel surface meshes.
- Move instanced particles or animate a shader along these paths.
- Use labels/patterns and text in addition to red/blue colour conventions.
- Provide play, pause, restart, previous, next, speed, and reduced-motion behavior.
- Narrate the current segment and highlight the corresponding structures.
- Suspend or reduce animation when the page is hidden or the canvas is off-screen.

## 13. Livewire–Three.js Integration Contract

### 13.1 Canvas boundary

Place the viewer host inside `wire:ignore`. Initialize the Three.js application once, make initialization idempotent, and destroy it when navigation removes the host.

### 13.2 Browser-to-Livewire events

- `anatomy:structure-selected` with stable structure ID.
- `anatomy:viewer-ready` with viewer capabilities and asset release.
- `anatomy:asset-error` with a non-sensitive error code.
- `anatomy:visibility-changed` only when persistence or content behavior needs it.

### 13.3 Livewire-to-browser events

- `anatomy:focus-structure`
- `anatomy:set-system-visibility`
- `anatomy:isolate-structure`
- `anatomy:reset-view`
- `anatomy:play-flow-route`
- `anatomy:stop-flow-route`
- `anatomy:apply-viewer-state`

Validate event payloads on both sides. Do not pass HTML through events. Treat model metadata as untrusted input when using it to construct UI.

## 14. API and Delivery Contracts

Use Livewire for page interactions and small JSON endpoints for cacheable viewer data. Candidate endpoints:

```text
GET /api/anatomy/manifest
GET /api/anatomy/structures/{structure:slug}
GET /api/anatomy/structures/{structure:slug}/relationships
GET /api/anatomy/search?q=
GET /api/anatomy/flow-routes/{flowRoute:slug}
GET /api/anatomy/viewer-state/{token}
```

Requirements:

- Return stable IDs and explicit schema versions.
- Apply authorization and publication scopes.
- Add ETags/cache headers to immutable or versioned responses.
- Avoid returning drafts, private review notes, storage credentials, or source-file paths.
- Use signed or public CDN URLs according to the asset’s redistribution rights.
- Rate-limit public search and state-sharing endpoints appropriately.

## 15. Performance Budgets

Confirm budgets through representative-device testing before finalizing them. Initial targets:

- The shell and first meaningful viewer UI appear without waiting for the complete body.
- Initial anatomical payload should target 10–20 MB compressed or less; load other systems on demand.
- No single production GLB should exceed the agreed mobile memory/transfer budget without an approved exception.
- Maintain approximately 50–60 FPS on the reference desktop device and a usable 30 FPS minimum on the reference mid-range mobile device during normal exploration.
- Cap renderer pixel ratio on high-density screens.
- Keep draw calls, texture dimensions, GPU memory, and triangle counts in the release validation report.
- Dispose unloaded modules and provide a low-detail mode for constrained devices.
- Use immutable filenames/hashes and long-lived CDN caching.

Automated performance assertions should catch significant asset-size, draw-call, and load-time regressions.

## 16. Accessibility and Responsive Design

- Provide a fully navigable structure tree and text details outside the canvas.
- All canvas-only actions need accessible buttons or list alternatives.
- Maintain visible keyboard focus and logical focus order.
- Do not use colour as the only indicator of system, oxygenation, selection, or error.
- Respect `prefers-reduced-motion`; default flow animation to reduced or static behavior when requested.
- Supply text narration/transcripts for guided flow animations.
- Ensure panels work with zoomed text and narrow screens.
- Use proper landmarks, headings, labels, live regions, and error summaries.
- Test with keyboard-only navigation and at least one major screen reader.

On mobile, prioritize the viewer plus a collapsible bottom sheet. Avoid small mesh-only tap targets by pairing the canvas with search and hierarchy selection.

## 17. Security, Privacy, and Safety

- Use Laravel authentication, authorization policies, CSRF protection, validated requests, and output escaping.
- Apply least privilege to editor, reviewer, and administrator roles.
- Store admin and review actions in an audit trail.
- Sanitize any allowed rich text and restrict embeds.
- Do not expose private source assets or licence-restricted files.
- Do not collect health data in the initial release.
- Display a clear educational-use disclaimer without using it as a substitute for accurate content.
- Establish a correction/reporting workflow for anatomical or content errors.
- Back up database content and retain immutable published asset releases for rollback.

If patient data or diagnostic features are proposed later, stop and conduct separate legal, privacy, security, and medical-device assessments before implementation.

## 18. Testing Strategy

### 18.1 Laravel tests

- Feature tests for public visibility, search, details, relationships, citations, bookmarks, quizzes, and admin workflows.
- Policy tests for editors, reviewers, and administrators.
- Validation tests for content lifecycle and asset publication gates.
- API schema and cache behavior tests.
- Queue/job tests for imports and validation.
- Factory-backed tests; do not depend on production datasets for routine test execution.

### 18.2 JavaScript tests

- Unit tests for manifests, mapping, viewer state, flow graph traversal, events, and resource disposal.
- Tests for duplicate initialization and Livewire navigation teardown.
- Tests for invalid or missing meshes and failed asset downloads.

### 18.3 Browser tests

- Load viewer and recover from a failed asset request.
- Search for and select a structure.
- Select a mesh and update the Livewire detail panel.
- Hide, isolate, fade, reset, and focus.
- Play/pause/step a flow route.
- Keyboard and reduced-motion scenarios.
- Mobile viewport and touch interaction.
- Verify that back/forward navigation does not create duplicate canvases or render loops.

### 18.4 Asset validation

Every release must validate:

- Manifest schema and hashes.
- GLB parse/load success.
- Unique stable IDs and complete database mappings.
- Expected system/region classification.
- No missing required attribution or licence record.
- Geometry bounds, orientation, scale, and acceptable visual appearance.
- Triangle count, draw calls, textures, transfer size, and decode/load timing.
- Medical review approval for changed landmarks, structure identity, or route paths.

## 19. Delivery Phases and Exit Gates

### Phase 0 — Discovery and governance

Deliverables:

- Confirm educational audience, commercial/non-commercial distribution, supported languages, and target devices.
- Appoint anatomical content owner and qualified medical reviewers.
- Select authoritative terminology and content sources.
- Approve licence and attribution policy.
- Establish reference desktop and mobile test devices.

Exit gate: the team can legally obtain, modify, host, and redistribute the selected initial dataset.

### Phase 1 — Technical vertical slice

Deliverables:

- Install/configure Livewire, Alpine.js, and Three.js through Vite.
- Create viewer lifecycle and Livewire event bridge.
- Load one small GLB containing several selectable structures.
- Select/focus/isolate a mesh and display a database-backed detail panel.
- Add automated feature and browser tests for this path.

Exit gate: one structure works end-to-end on desktop and mobile without duplicate render loops.

### Phase 2 — Dataset pipeline and skeleton MVP

Deliverables:

- Asset registry and release tables.
- Reproducible BodyParts3D import/conversion pipeline.
- Skeleton module with stable mesh mappings.
- Search, hierarchy, layer visibility, loading/error UI, and citations.
- Licence/attribution page and validation report.

Exit gate: all published skeletal meshes are selectable, mapped, attributed, performant, and reviewed at the agreed level.

### Phase 3 — Core body systems

Deliverables:

- Muscles, organs, arteries, veins, and nervous-system modules.
- Lazy loading and low-detail behavior.
- Hide, isolate, fade/X-ray, related structures, and bookmarks.
- Content/review admin workflow.

Exit gate: core systems meet performance, accessibility, mapping, licensing, and content-review gates.

### Phase 4 — Circulation experience

Deliverables:

- Directed flow graph and route authoring workflow.
- Pulmonary and systemic routes with reviewed narration.
- Particle/shader animation, controls, labels, transcript, and reduced-motion mode.
- Flow-route automated and anatomical review tests.

Exit gate: routes are directionally correct, cited, controllable, accessible, and clearly presented as educational approximations.

### Phase 5 — Learning and engagement

Deliverables:

- Guided tours, quizzes, saved progress, bookmarks, and shareable viewer state.
- Additional reviewed regional/advanced structures.
- Translation workflow if approved.

Exit gate: learning progress is reliable, authorized, tested, and does not expose draft content.

### Phase 6 — Production readiness

Deliverables:

- Security, accessibility, performance, browser, and content audits.
- CDN/object-storage deployment, monitoring, backups, and rollback procedure.
- Error reporting, analytics with privacy review, and support/correction workflow.
- Production runbook and release checklist.

Exit gate: all release-blocking findings are closed or formally accepted by the responsible owner.

## 20. Initial Prioritized Backlog

1. ~~Decide whether the product will be commercial; this controls allowable datasets.~~ Resolved: the project is non-commercial and educational.
2. Appoint medical/content reviewer and define sources.
3. Download and archive the selected BodyParts3D release with licence evidence and checksums.
4. Prototype conversion of a small skeletal region to GLB.
5. Record real transfer size, triangle count, draw calls, GPU memory, and mobile FPS.
6. Implement the viewer lifecycle and Livewire event bridge.
7. Implement anatomy schema, seed a small hierarchy, and map prototype meshes.
8. Deliver selection → Livewire details as the first vertical slice.
9. Add publication/review and asset-release gates before importing the full catalogue.
10. Expand one body system at a time, measuring and reviewing every release.
11. Build the circulation graph only after vessel IDs and mappings are stable.
12. Add guided learning features after the viewer and content workflow are reliable.

## 21. Risks and Mitigations

| Risk | Impact | Mitigation |
|---|---|---|
| Mixed or incompatible asset licences | Product cannot be distributed | Asset registry, legal review, per-asset release gate |
| Large anatomy model exhausts mobile GPU memory | Crashes or unusable frame rate | Modular loading, LOD, compression, texture limits, device profiling |
| Mesh names change during export | Content maps to wrong structures | Stable IDs in metadata, automated mapping validation |
| Medical inaccuracies | User harm and loss of trust | Authoritative sources, qualified review, revisions, correction workflow |
| Livewire re-renders the canvas | Lost state or duplicate render loops | `wire:ignore`, explicit lifecycle, idempotent initialization, teardown tests |
| “Blood flow” implies clinical accuracy | Misleading experience | Educational labeling, reviewed narration, no unsupported measurements |
| Too much scope in the first release | Delayed or incomplete delivery | Skeleton vertical slice, system-by-system gates, explicit level-of-detail policy |
| Source data lacks a needed vessel/path | Incomplete routes | Curated centerlines, reviewed supplemental assets, disclose simplification |
| Browser/device variation | Visual or input failures | Capability detection and reference-device/browser test matrix |

## 22. Release Checklist

A production release is blocked unless all applicable items pass:

- [ ] Database migrations and rollback path reviewed.
- [ ] Automated Laravel, JavaScript, and browser tests pass.
- [ ] Asset validation report passes.
- [ ] All new/changed meshes have stable mappings.
- [ ] All source assets have provenance and compatible licences.
- [ ] Required attribution is visible and included in distribution records.
- [ ] New/changed anatomical content and flow routes are medically reviewed.
- [ ] Performance budgets pass on reference devices.
- [ ] Keyboard, reduced-motion, colour-independent, and screen-reader checks pass.
- [ ] Security and authorization checks pass.
- [ ] Monitoring, backups, and rollback are ready.
- [ ] Educational-use scope and correction contact are visible.
- [ ] Asset manifest and application release versions are recorded together.

## 23. Definition of Done for a Structure

A structure is complete only when:

- It has a stable slug and applicable source identifiers.
- Its production mesh mapping is unique and validated.
- It is correctly classified by system, region, type, side, and detail level.
- Selection, focus, hide, isolate, fade, search, and hierarchy navigation work.
- Its overview and applicable function/location/supply/drainage/innervation sections are reviewed.
- Factual claims have citations.
- Its asset provenance, licence, and attribution are recorded.
- Desktop, mobile, keyboard, and failure-path tests pass.
- It is included in a versioned, validated asset release.

## 24. Decisions Required Before Full Implementation

- **Resolved:** non-commercial educational distribution.
- Intended learners: general public, school, university medical education, or clinicians?
- Adult male only initially, or must female and paediatric anatomy be included?
- Required languages at launch?
- Is account/login functionality required for the first release?
- Hosting/storage/CDN preference and budget?
- Which qualified person or organization approves medical content?
- Required minimum mobile device and browser versions?
- Should advanced tools such as clipping planes and quizzes be in MVP or a later release?

The distribution decision is resolved, so Phase 2 BodyParts3D and Z-Anatomy import experiments may proceed. Production publication remains gated on per-asset licence verification, complete attribution records, medical review, target-audience confirmation, and the remaining decisions above.
