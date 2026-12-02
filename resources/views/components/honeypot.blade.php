{{--
    Anti-spam untuk form publik: honeypot tersembunyi + time-trap terenkripsi,
    dan widget Cloudflare Turnstile bila TURNSTILE_ENABLED=true.
    Pasangan dari middleware App\Http\Middleware\ProtectAgainstSpam ("antispam").
--}}
<div aria-hidden="true" style="position:absolute!important;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;border:0;">
    <label for="{{ \App\Http\Middleware\ProtectAgainstSpam::HONEYPOT_FIELD }}">Jangan isi kolom ini</label>
    <input type="text" name="{{ \App\Http\Middleware\ProtectAgainstSpam::HONEYPOT_FIELD }}"
        id="{{ \App\Http\Middleware\ProtectAgainstSpam::HONEYPOT_FIELD }}" value="" tabindex="-1" autocomplete="off" />
</div>
<input type="hidden" name="{{ \App\Http\Middleware\ProtectAgainstSpam::TIMESTAMP_FIELD }}"
    value="{{ \Illuminate\Support\Facades\Crypt::encryptString((string) time()) }}" />

@if (\App\Rules\Turnstile::enabled())
    <div class="cf-turnstile" data-sitekey="{{ config('services.turnstile.site_key') }}" data-language="id"></div>
    @once
        <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
    @endonce
    @error('cf-turnstile-response')
        <p class="text-danger small mt-1" role="alert">{{ $message }}</p>
    @enderror
@endif
