<?php

use App\Models\AnatomicalStructure;
use App\Models\AnatomicalSystem;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component
{
    public string $query = '';

    public string $activeSystem = 'all';

    public ?string $selectedSlug = 'heart';

    #[Computed]
    public function systems(): Collection
    {
        return AnatomicalSystem::query()
            ->where('is_published', true)
            ->orderBy('display_order')
            ->orderBy('id')
            ->get();
    }

    #[Computed]
    public function structures(): Collection
    {
        return AnatomicalStructure::query()
            ->published()
            ->with('system:id,slug,name,color')
            ->when(
                $this->activeSystem !== 'all',
                fn (Builder $query): Builder => $query->whereHas(
                    'system',
                    fn (Builder $systemQuery): Builder => $systemQuery->where('slug', $this->activeSystem),
                ),
            )
            ->when(
                filled($this->query),
                function (Builder $query): Builder {
                    $search = '%'.str($this->query)->trim()->toString().'%';

                    return $query->where(function (Builder $query) use ($search): void {
                        $query
                            ->whereLike('name', $search)
                            ->orWhereLike('latin_name', $search)
                            ->orWhereLike('body_region', $search);
                    });
                },
            )
            ->orderBy('name')
            ->get();
    }

    #[Computed]
    public function selectedStructure(): ?AnatomicalStructure
    {
        if ($this->selectedSlug === null) {
            return null;
        }

        return AnatomicalStructure::query()
            ->published()
            ->with('system:id,slug,name,color')
            ->where('slug', $this->selectedSlug)
            ->first();
    }

    public function selectStructure(string $slug): void
    {
        $structure = AnatomicalStructure::query()
            ->published()
            ->where('slug', $slug)
            ->first();

        if ($structure === null) {
            return;
        }

        $this->selectedSlug = $structure->slug;
        unset($this->selectedStructure);
        $this->dispatch('anatomy:focus-structure', slug: $structure->slug);
    }

    public function selectSystem(string $system): void
    {
        $isValidSystem = $system === 'all'
            || AnatomicalSystem::query()->where('is_published', true)->where('slug', $system)->exists();

        if (! $isValidSystem) {
            return;
        }

        $this->activeSystem = $system;
        unset($this->structures);
        $this->dispatch('anatomy:set-system', system: $system);
    }
};
?>

<div
    class="min-h-screen bg-[radial-gradient(circle_at_top_left,_#183449_0,_#07111d_42%,_#030712_100%)]"
    x-data
    x-on:anatomy:structure-selected.window="$wire.selectStructure($event.detail.slug)"
>
    <header class="border-b border-white/10 bg-slate-950/70 backdrop-blur-xl">
        <div class="mx-auto flex max-w-[1600px] items-center justify-between gap-6 px-4 py-4 sm:px-6 lg:px-8">
            <div class="flex items-center gap-3">
                <div class="grid size-10 place-items-center rounded-2xl bg-cyan-300 text-slate-950 shadow-lg shadow-cyan-500/20" aria-hidden="true">
                    <svg viewBox="0 0 24 24" class="size-6" fill="none" stroke="currentColor" stroke-width="1.8">
                        <path d="M12 3v18M8 5.5c-2 2-3 4.2-3 6.5s1 4.5 3 6.5M16 5.5c2 2 3 4.2 3 6.5s-1 4.5-3 6.5M7 9h10M7 15h10"/>
                    </svg>
                </div>
                <div>
                    <p class="text-xs font-semibold tracking-[0.2em] text-cyan-300 uppercase">Human Atlas</p>
                    <h1 class="text-lg font-semibold tracking-tight text-white">Interactive 3D Anatomy</h1>
                </div>
            </div>

            <div class="hidden items-center gap-2 rounded-full border border-amber-300/20 bg-amber-300/10 px-3 py-1.5 text-xs text-amber-100 md:flex">
                <span class="size-1.5 rounded-full bg-amber-300"></span>
                Educational prototype — real atlas + illustrative fallback
            </div>
        </div>
    </header>

    <main class="mx-auto grid max-w-[1600px] gap-4 p-4 sm:p-6 lg:grid-cols-[300px_minmax(0,1fr)_360px] lg:px-8">
        <aside class="order-2 overflow-hidden rounded-3xl border border-white/10 bg-slate-900/70 shadow-2xl shadow-black/20 lg:order-1 lg:h-[calc(100vh-7.5rem)]">
            <div class="border-b border-white/10 p-4">
                <label for="anatomy-search" class="mb-2 block text-xs font-semibold tracking-[0.14em] text-slate-400 uppercase">Find a structure</label>
                <div class="relative">
                    <svg viewBox="0 0 24 24" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-500" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>
                    </svg>
                    <input
                        id="anatomy-search"
                        type="search"
                        wire:model.live.debounce.250ms="query"
                        placeholder="Heart, brain, femur…"
                        class="w-full rounded-xl border border-white/10 bg-slate-950/80 py-2.5 pr-3 pl-10 text-sm text-white outline-none transition placeholder:text-slate-600 focus:border-cyan-300/60 focus:ring-2 focus:ring-cyan-300/10"
                    >
                </div>
            </div>

            <nav class="flex max-h-48 gap-2 overflow-x-auto border-b border-white/10 p-3 lg:max-h-none lg:flex-wrap" aria-label="Anatomical systems">
                <button
                    type="button"
                    wire:click="selectSystem('all')"
                    @class([
                        'shrink-0 rounded-full border px-3 py-1.5 text-xs font-medium transition',
                        'border-cyan-300 bg-cyan-300 text-slate-950' => $activeSystem === 'all',
                        'border-white/10 bg-white/5 text-slate-300 hover:border-white/20 hover:bg-white/10' => $activeSystem !== 'all',
                    ])
                >All systems</button>
                @foreach ($this->systems as $system)
                    <button
                        type="button"
                        wire:key="system-{{ $system->id }}"
                        wire:click="selectSystem('{{ $system->slug }}')"
                        @class([
                            'shrink-0 rounded-full border px-3 py-1.5 text-xs font-medium transition',
                            'border-white/40 bg-white/15 text-white' => $activeSystem === $system->slug,
                            'border-white/10 bg-white/5 text-slate-300 hover:border-white/20 hover:bg-white/10' => $activeSystem !== $system->slug,
                        ])
                    >
                        <span class="mr-1 inline-block size-2 rounded-full" style="background-color: {{ $system->color }}"></span>
                        {{ $system->name }}
                    </button>
                @endforeach
            </nav>

            <div class="max-h-[28rem] overflow-y-auto p-3 lg:max-h-[calc(100vh-20.5rem)]">
                <div class="grid gap-1.5" role="list">
                    @forelse ($this->structures as $structure)
                        <button
                            type="button"
                            wire:key="structure-{{ $structure->id }}"
                            wire:click="selectStructure('{{ $structure->slug }}')"
                            @class([
                                'group flex w-full items-center gap-3 rounded-2xl border px-3 py-2.5 text-left transition',
                                'border-cyan-300/50 bg-cyan-300/10' => $selectedSlug === $structure->slug,
                                'border-transparent hover:border-white/10 hover:bg-white/5' => $selectedSlug !== $structure->slug,
                            ])
                        >
                            <span class="size-2.5 shrink-0 rounded-full ring-4 ring-white/5" style="background-color: {{ $structure->color }}"></span>
                            <span class="min-w-0">
                                <span class="block truncate text-sm font-medium text-slate-100">{{ $structure->name }}</span>
                                <span class="block truncate text-xs text-slate-500">{{ $structure->body_region }}</span>
                            </span>
                            <svg viewBox="0 0 20 20" class="ml-auto size-4 shrink-0 text-slate-600 transition group-hover:translate-x-0.5 group-hover:text-cyan-300" fill="currentColor" aria-hidden="true"><path d="m7.5 4 6 6-6 6 1.4 1.4 7.4-7.4-7.4-7.4L7.5 4Z"/></svg>
                        </button>
                    @empty
                        <div class="rounded-2xl border border-dashed border-white/10 p-6 text-center text-sm text-slate-400">
                            No published structures match this search.
                        </div>
                    @endforelse
                </div>
            </div>
        </aside>

        <section class="order-1 min-h-[32rem] overflow-hidden rounded-3xl border border-white/10 bg-slate-950/50 shadow-2xl shadow-black/30 lg:order-2 lg:h-[calc(100vh-7.5rem)]" aria-label="Interactive 3D anatomy viewer">
            <div class="relative h-full min-h-[32rem]" wire:ignore>
                <div
                    id="anatomy-viewer"
                    class="absolute inset-0"
                    data-manifest-url="{{ route('anatomy.manifest') }}"
                ></div>

                <div class="pointer-events-none absolute inset-x-0 top-0 flex items-start justify-between gap-4 p-4">
                    <div class="rounded-2xl border border-white/10 bg-slate-950/65 px-3 py-2 text-xs text-slate-300 backdrop-blur-lg">
                        <span class="font-semibold text-white">Drag</span> rotate
                        <span class="mx-1.5 text-slate-600">•</span>
                        <span class="font-semibold text-white">Scroll</span> zoom
                        <span class="mx-1.5 text-slate-600">•</span>
                        <span class="font-semibold text-white">Click</span> inspect
                    </div>
                    <div id="anatomy-viewer-status" class="rounded-full border border-white/10 bg-slate-950/65 px-3 py-1.5 text-xs text-slate-300 backdrop-blur-lg" role="status" aria-live="polite">
                        Loading viewer…
                    </div>
                </div>

                <div class="absolute right-4 bottom-4 flex flex-col gap-2">
                    <button type="button" data-viewer-action="reset" class="grid size-10 place-items-center rounded-xl border border-white/10 bg-slate-950/70 text-slate-200 backdrop-blur transition hover:border-cyan-300/40 hover:text-cyan-300" aria-label="Reset 3D view">
                        <svg viewBox="0 0 24 24" class="size-5" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M4 4v6h6M20 20v-6h-6"/><path d="M20 9a8 8 0 0 0-13.5-3L4 10M4 15a8 8 0 0 0 13.5 3L20 14"/></svg>
                    </button>
                    <button type="button" data-viewer-action="fullscreen" class="grid size-10 place-items-center rounded-xl border border-white/10 bg-slate-950/70 text-slate-200 backdrop-blur transition hover:border-cyan-300/40 hover:text-cyan-300" aria-label="Toggle fullscreen viewer">
                        <svg viewBox="0 0 24 24" class="size-5" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M8 3H3v5M16 3h5v5M8 21H3v-5M16 21h5v-5"/></svg>
                    </button>
                </div>

                <noscript>
                    <div class="absolute inset-0 grid place-items-center bg-slate-950 p-8 text-center text-slate-300">JavaScript is required for the 3D viewer. The searchable structure list and educational information remain available.</div>
                </noscript>
            </div>
        </section>

        <aside class="order-3 rounded-3xl border border-white/10 bg-slate-900/70 shadow-2xl shadow-black/20 lg:h-[calc(100vh-7.5rem)] lg:overflow-y-auto">
            @if ($this->selectedStructure)
                <article class="p-5 sm:p-6" wire:key="details-{{ $this->selectedStructure->id }}">
                    <div class="mb-6 flex items-start justify-between gap-4">
                        <div>
                            <div class="mb-3 flex flex-wrap items-center gap-2">
                                <span class="rounded-full border border-white/10 bg-white/5 px-2.5 py-1 text-xs text-slate-300">{{ $this->selectedStructure->system->name }}</span>
                                @if ($this->selectedStructure->is_placeholder)
                                    <span class="rounded-full border border-amber-300/20 bg-amber-300/10 px-2.5 py-1 text-xs text-amber-200">Illustrative mesh</span>
                                @endif
                            </div>
                            <h2 class="text-3xl font-semibold tracking-tight text-white">{{ $this->selectedStructure->name }}</h2>
                            @if ($this->selectedStructure->latin_name)
                                <p class="mt-1 text-sm italic text-slate-400">{{ $this->selectedStructure->latin_name }}</p>
                            @endif
                        </div>
                        <span class="mt-1 size-4 shrink-0 rounded-full ring-8 ring-white/5" style="background-color: {{ $this->selectedStructure->color }}"></span>
                    </div>

                    <dl class="mb-6 grid grid-cols-2 gap-3">
                        <div class="rounded-2xl border border-white/10 bg-slate-950/40 p-3">
                            <dt class="text-[0.65rem] font-semibold tracking-[0.14em] text-slate-500 uppercase">Region</dt>
                            <dd class="mt-1 text-sm text-slate-200">{{ str($this->selectedStructure->body_region)->title() }}</dd>
                        </div>
                        <div class="rounded-2xl border border-white/10 bg-slate-950/40 p-3">
                            <dt class="text-[0.65rem] font-semibold tracking-[0.14em] text-slate-500 uppercase">Type</dt>
                            <dd class="mt-1 text-sm text-slate-200">{{ str($this->selectedStructure->structure_type)->title() }}</dd>
                        </div>
                    </dl>

                    <div class="grid gap-6">
                        <section>
                            <h3 class="mb-2 text-xs font-semibold tracking-[0.16em] text-cyan-300 uppercase">Overview</h3>
                            <p class="text-sm leading-6 text-slate-300">{{ $this->selectedStructure->overview }}</p>
                        </section>
                        @if ($this->selectedStructure->function)
                            <section>
                                <h3 class="mb-2 text-xs font-semibold tracking-[0.16em] text-cyan-300 uppercase">Primary function</h3>
                                <p class="text-sm leading-6 text-slate-300">{{ $this->selectedStructure->function }}</p>
                            </section>
                        @endif
                    </div>

                    <div class="mt-8 rounded-2xl border border-amber-300/15 bg-amber-300/5 p-4 text-xs leading-5 text-amber-100/80">
                        This prototype is for education only. Imported and fallback geometry must not be used for diagnosis, treatment, or surgical planning.
                        <a href="{{ route('anatomy.attribution') }}" class="mt-2 block font-medium text-cyan-300 underline hover:text-cyan-200">Model credits and licence</a>
                    </div>
                </article>
            @else
                <div class="grid min-h-72 place-items-center p-8 text-center">
                    <div>
                        <div class="mx-auto mb-4 grid size-12 place-items-center rounded-2xl bg-white/5 text-slate-500">
                            <svg viewBox="0 0 24 24" class="size-6" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/></svg>
                        </div>
                        <h2 class="font-medium text-white">Select a structure</h2>
                        <p class="mt-2 text-sm text-slate-400">Choose from the list or click the 3D model.</p>
                    </div>
                </div>
            @endif
        </aside>
    </main>
</div>
