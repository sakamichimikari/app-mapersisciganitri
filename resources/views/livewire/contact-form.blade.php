<div>
    @if ($sent)
        <div class="mt-6 rounded-md border-l-4 border-garis bg-garis-muda/50 p-5" role="status">
            <p class="font-semibold">Terima kasih. Pesan Bapak/Ibu telah kami terima.</p>
            <p class="mt-1 text-tinta-pudar">Kami akan membalas melalui kontak yang Bapak/Ibu cantumkan.</p>
            <button type="button" wire:click="$set('sent', false)" class="mt-3 font-medium text-garis underline underline-offset-4 hover:text-merah">Kirim Pesan Lain</button>
        </div>
    @else
        <form wire:submit="send" class="mt-6 space-y-5" novalidate>
            @php
                $field = 'mt-1.5 block min-h-12 w-full rounded-md border bg-white px-3 py-2.5 text-base placeholder:text-tinta-pudar/60 focus:border-garis focus:outline-none';
            @endphp

            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="cf-name" class="font-medium">Nama Lengkap</label>
                    <input id="cf-name" type="text" wire:model="name" autocomplete="name"
                           @class([$field, 'border-merah' => $errors->has('name'), 'border-tinta/20' => ! $errors->has('name')])
                           @error('name') aria-invalid="true" aria-describedby="cf-name-error" @enderror>
                    @error('name')<p id="cf-name-error" class="mt-1 text-sm text-merah">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="cf-contact" class="font-medium">Email atau Nomor HP</label>
                    <input id="cf-contact" type="text" wire:model="contact" autocomplete="email" inputmode="email"
                           @class([$field, 'border-merah' => $errors->has('contact'), 'border-tinta/20' => ! $errors->has('contact')])
                           @error('contact') aria-invalid="true" aria-describedby="cf-contact-error" @enderror>
                    @error('contact')<p id="cf-contact-error" class="mt-1 text-sm text-merah">{{ $message }}</p>@enderror
                </div>
            </div>

            <div>
                <label for="cf-subject" class="font-medium">Perihal <span class="font-normal text-tinta-pudar">(opsional)</span></label>
                <input id="cf-subject" type="text" wire:model="subject" placeholder="Contoh: Pindah sekolah, SPMB, legalisir"
                       @class([$field, 'border-tinta/20'])>
            </div>

            <div>
                <label for="cf-message" class="font-medium">Pesan</label>
                <textarea id="cf-message" wire:model="message" rows="5"
                          @class([$field, 'border-merah' => $errors->has('message'), 'border-tinta/20' => ! $errors->has('message')])
                          @error('message') aria-invalid="true" aria-describedby="cf-message-error" @enderror></textarea>
                @error('message')<p id="cf-message-error" class="mt-1 text-sm text-merah">{{ $message }}</p>@enderror
            </div>

            {{-- Honeypot: disembunyikan dari manusia & pembaca layar. --}}
            <div class="absolute -left-[9999px]" aria-hidden="true">
                <label for="cf-website">Website</label>
                <input id="cf-website" type="text" wire:model="website" tabindex="-1" autocomplete="off">
            </div>

            @if ($turnstileSiteKey)
                <div wire:ignore x-data x-init="
                    const s = document.createElement('script');
                    s.src = 'https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit';
                    s.onload = () => turnstile.render($el, { sitekey: @js($turnstileSiteKey), language: 'id', callback: (t) => $wire.set('turnstileToken', t, false) });
                    document.head.appendChild(s);
                "></div>
            @endif

            <p class="text-sm text-tinta-pudar">Data yang Bapak/Ibu kirimkan hanya digunakan untuk menanggapi pesan ini dan dihapus setelah 1 tahun.</p>

            <button type="submit" wire:loading.attr="disabled"
                    class="inline-flex min-h-12 items-center gap-2 rounded-md bg-merah px-6 font-semibold text-white shadow-sm hover:bg-merah-tua disabled:opacity-70">
                <span wire:loading.remove wire:target="send">Kirim Pesan</span>
                <span wire:loading wire:target="send">Mengirim…</span>
            </button>
        </form>
    @endif
</div>
