@props([
    'title' => __('Pesan lebih dulu, ambil saat pesanan siap.'),
    'description' => __('Pesanan, stok, dan status tercatat rapi dari pemesan sampai dapur.'),
])

<div class="relative h-full min-h-[32rem] overflow-hidden bg-black">
    <img
        src="{{ asset('images/auth/kantin-kita.jpg') }}"
        alt=""
        class="absolute inset-0 h-full w-full object-cover object-center"
    >

    <div class="absolute inset-0 bg-gradient-to-t from-black/85 via-black/35 to-black/5" aria-hidden="true"></div>

    <div class="relative flex h-full flex-col justify-end p-10 xl:p-12">
        <div class="max-w-sm">
            <p class="text-sm font-semibold text-brand-300">{{ __('Kantin Kampus') }}</p>
            <h2 class="mt-3 font-display text-3xl font-semibold leading-tight text-white xl:text-4xl">
                {{ $title }}
            </h2>
            <p class="mt-4 text-sm leading-relaxed text-white/80">
                {{ $description }}
            </p>
        </div>

        <p class="mt-8 text-xs leading-relaxed text-white/70">
            {{ __('Foto:') }}
            <a
                href="https://commons.wikimedia.org/wiki/File:Nasi_Campur_dengan_Lauk_beraneka_Ragam.jpg"
                class="underline decoration-white/30 underline-offset-2 hover:text-white"
                target="_blank"
                rel="noopener noreferrer"
            >Astari28 / Wikimedia Commons</a>,
            <a
                href="https://creativecommons.org/licenses/by/4.0"
                class="underline decoration-white/30 underline-offset-2 hover:text-white"
                target="_blank"
                rel="noopener noreferrer"
            >CC BY 4.0</a>
        </p>
    </div>
</div>
