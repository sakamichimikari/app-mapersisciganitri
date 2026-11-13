<?php

namespace App\Livewire;

use App\Models\ContactMessage;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Form kontak website (docs 01 §3.1, 06 §5). Anti-spam berlapis:
 * honeypot, jebakan waktu (< 3 detik = bot), batas 3 pesan / 10 menit per IP,
 * dan Cloudflare Turnstile bila kuncinya diisi (TURNSTILE_SITE_KEY / TURNSTILE_SECRET_KEY).
 */
class ContactForm extends Component
{
    public const MAX_PER_WINDOW = 3;

    /** Verifikasi Turnstile yang gagal per IP per 10 menit sebelum diblokir sementara. */
    public const MAX_FAILED_VERIFICATIONS = 10;

    public string $name = '';

    public string $contact = '';

    public string $subject = '';

    public string $message = '';

    /** Honeypot: manusia tidak melihat field ini. */
    public string $website = '';

    public string $turnstileToken = '';

    #[Locked]
    public int $renderedAt = 0;

    public bool $sent = false;

    public function mount(): void
    {
        $this->renderedAt = now()->getTimestamp();
    }

    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'contact' => ['required', 'string', 'max:150'],
            'subject' => ['nullable', 'string', 'max:150'],
            'message' => ['required', 'string', 'min:10', 'max:2000'],
        ];
    }

    protected function validationAttributes(): array
    {
        return [
            'name' => 'nama',
            'contact' => 'email atau nomor HP',
            'subject' => 'perihal',
            'message' => 'pesan',
        ];
    }

    protected function messages(): array
    {
        return [
            'message.min' => 'Pesan terlalu pendek. Tuliskan sedikit lebih jelas supaya kami bisa membantu.',
        ];
    }

    public function send(): void
    {
        $data = $this->validate();
        $limiterKey = 'contact-form:'.sha1((string) request()->ip());

        // Bot: isi honeypot atau mengirim terlalu cepat. Pura-pura berhasil, tidak disimpan.
        if ($this->website !== '' || now()->getTimestamp() - $this->renderedAt < 3) {
            $this->sent = true;

            return;
        }

        if (RateLimiter::tooManyAttempts($limiterKey, self::MAX_PER_WINDOW)) {
            $this->addError('message', 'Pesan dari perangkat ini sudah cukup banyak. Coba lagi sekitar '.ceil(RateLimiter::availableIn($limiterKey) / 60).' menit lagi, atau hubungi sekolah lewat telepon.');

            return;
        }

        // SEC-25: percobaan verifikasi yang gagal dihitung terpisah. Tanpa ini penyerang bisa mengirim
        // ratusan token palsu, tiap request memicu HTTP keluar sinkron dan menghabiskan worker PHP.
        $failKey = 'contact-form-fail:'.sha1((string) request()->ip());

        if (RateLimiter::tooManyAttempts($failKey, self::MAX_FAILED_VERIFICATIONS)) {
            $this->addError('message', 'Terlalu banyak percobaan verifikasi. Coba lagi beberapa menit lagi, atau hubungi sekolah lewat telepon.');

            return;
        }

        if (! $this->turnstilePasses()) {
            RateLimiter::hit($failKey, 600);
            $this->addError('message', 'Verifikasi keamanan gagal. Muat ulang halaman lalu coba lagi.');

            return;
        }

        RateLimiter::hit($limiterKey, 600);

        ContactMessage::create([
            ...$data,
            'ip' => request()->ip(),
            'status' => 'baru',
        ]);

        $this->reset(['name', 'contact', 'subject', 'message']);
        $this->sent = true;
    }

    private function turnstilePasses(): bool
    {
        $secret = config('services.turnstile.secret');

        if (blank($secret)) {
            // Fail-closed di produksi (SEC-25): secret yang lupa diisi tidak boleh mematikan proteksi
            // spam secara diam-diam. Di lokal/test tetap lolos supaya form bisa dicoba tanpa akun Cloudflare.
            return ! app()->isProduction();
        }

        // Tanpa token tidak perlu memanggil Cloudflare.
        if (blank($this->turnstileToken)) {
            return false;
        }

        return (bool) Http::asForm()->timeout(5)->post('https://challenges.cloudflare.com/turnstile/v0/siteverify', [
            'secret' => $secret,
            'response' => $this->turnstileToken,
            'remoteip' => request()->ip(),
        ])->json('success', false);
    }

    public function render(): View
    {
        return view('livewire.contact-form', [
            'turnstileSiteKey' => config('services.turnstile.site_key'),
        ]);
    }
}
