<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Anatomy model attribution</title>
    @vite(['resources/css/app.css'])
</head>
<body class="min-h-screen bg-slate-950 text-slate-200">
    <main class="mx-auto grid max-w-3xl gap-6 px-5 py-12">
        <a href="{{ route('anatomy.index') }}" class="text-sm text-cyan-300 hover:text-cyan-200">&larr; Return to the anatomy viewer</a>
        <header class="grid gap-2">
            <p class="text-xs font-semibold tracking-[0.18em] text-cyan-300 uppercase">Licensing</p>
            <h1 class="text-3xl font-semibold text-white">Anatomy model attribution</h1>
            <p class="leading-7 text-slate-400">This non-commercial educational prototype uses modified anatomy assets. It is not a diagnostic or clinical tool.</p>
        </header>
        <section class="grid gap-4 rounded-3xl border border-white/10 bg-slate-900/70 p-6">
            <h2 class="text-xl font-semibold text-white">Published model release</h2>
            <p>Model bundle: <a class="text-cyan-300 underline" href="https://github.com/nqwrc/3d-anatomy">3D Anatomy</a>, derived from BodyParts3D and Z-Anatomy.</p>
            <p>Distributed under <a class="text-cyan-300 underline" href="https://creativecommons.org/licenses/by-nc-sa/4.0/">CC BY-NC-SA 4.0</a>. Changes include web packaging, system-level selection, and excluding the nervous-system bundle pending provenance review.</p>
            <ul class="list-disc space-y-2 pl-5 text-slate-300">
                <li>BodyParts3D — The Database Center for Life Science — CC BY-SA 2.1 Japan.</li>
                <li>Z-Anatomy — the open-source atlas of anatomy — CC BY-SA 4.0.</li>
                <li>Cranial nerves — University of Dundee — CC BY 4.0.</li>
                <li>Inner ear — University of Dundee — CC BY-NC-SA 4.0.</li>
                <li>Kidney model — Lissie Cowley — CC BY-NC 4.0.</li>
            </ul>
            <p class="text-sm text-amber-200">The nervous-system GLB is not distributed by this application because the source bundle includes material whose redistribution terms require further verification.</p>
        </section>
    </main>
</body>
</html>
