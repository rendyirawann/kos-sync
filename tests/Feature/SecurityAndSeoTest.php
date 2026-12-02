<?php

namespace Tests\Feature;

use App\Http\Middleware\ProtectAgainstSpam;
use App\Models\User;
use Database\Seeders\FacilitySeeder;
use Database\Seeders\KosDemoSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

/**
 * Header keamanan, halaman error, format JSON, CSRF, anti-spam, robots/sitemap, SEO.
 */
class SecurityAndSeoTest extends TestCase
{
    use RefreshDatabase;

    /** @var list<int> */
    private const ERROR_CODES = [400, 401, 403, 404, 405, 408, 413, 419, 422, 429, 500, 502, 503, 504];

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([RolePermissionSeeder::class, FacilitySeeder::class, KosDemoSeeder::class]);

        // Route sementara khusus test untuk memicu setiap kode error.
        Route::middleware('web')->get('/__test/error/{code}', function (int $code) {
            throw new HttpException($code, $code === 403 ? 'Kamar ini bukan milik Anda.' : '');
        });
    }

    public function test_security_headers_are_present_on_pages_json_and_errors(): void
    {
        foreach (['/', '/tidak-ada', '/up'] as $url) {
            $response = $this->get($url);
            $response->assertHeader('X-Content-Type-Options', 'nosniff')
                ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
                ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
                ->assertHeader('Content-Security-Policy');
            $this->assertStringContainsString("frame-ancestors 'self'", $response->headers->get('Content-Security-Policy'));
            $this->assertFalse($response->headers->has('Cross-Origin-Resource-Policy'));
        }

        $this->getJson('/tidak-ada')->assertHeader('X-Content-Type-Options', 'nosniff');
    }

    public function test_every_error_page_renders_with_correct_status(): void
    {
        foreach (self::ERROR_CODES as $code) {
            $this->get('/__test/error/' . $code)
                ->assertStatus($code)
                ->assertSee((string) $code)
                ->assertSee('noindex, nofollow', false)
                ->assertDontSee('Symfony');
        }

        $this->get('/__test/error/403')->assertSee('Kamar ini bukan milik Anda.');
    }

    public function test_json_errors_use_consistent_shape(): void
    {
        $this->getJson('/__test/error/404')->assertStatus(404)->assertJsonStructure(['status', 'message']);
        $this->getJson('/__test/error/500')->assertStatus(500)->assertJson(['status' => 'error', 'message' => 'Terjadi kesalahan pada server. Silakan coba lagi.']);

        $this->postJson(route('booking.lookup.submit'), [
            ProtectAgainstSpam::HONEYPOT_FIELD => '',
            ProtectAgainstSpam::TIMESTAMP_FIELD => Crypt::encryptString((string) (time() - 10)),
        ])->assertStatus(422)->assertJsonStructure(['status', 'message', 'errors' => ['code', 'phone']]);
    }

    public function test_web_validation_redirects_back_with_field_errors(): void
    {
        $this->from(route('booking.lookup'))->post(route('booking.lookup.submit'), [
            'code' => 'salah',
            ProtectAgainstSpam::HONEYPOT_FIELD => '',
            ProtectAgainstSpam::TIMESTAMP_FIELD => Crypt::encryptString((string) (time() - 10)),
        ])->assertRedirect(route('booking.lookup'))->assertSessionHasErrors(['code', 'phone']);
    }

    public function test_public_forms_include_csrf_and_honeypot(): void
    {
        foreach ([route('booking.lookup'), route('login'), route('password.request')] as $url) {
            $this->get($url)->assertOk()->assertSee('name="_token"', false)->assertSee(ProtectAgainstSpam::HONEYPOT_FIELD, false);
        }
    }

    public function test_honeypot_and_time_trap_reject_bots(): void
    {
        $this->post(route('login'), ['email' => 'a@b.c', 'password' => 'x', ProtectAgainstSpam::HONEYPOT_FIELD => 'spam'])
            ->assertRedirect();
        $this->assertGuest();

        $this->postJson(route('login'), [
            'email' => 'a@b.c', 'password' => 'x',
            ProtectAgainstSpam::TIMESTAMP_FIELD => Crypt::encryptString((string) time()),
        ])->assertStatus(422);
    }

    public function test_protected_routes_reject_guests_and_unauthorized_users(): void
    {
        $this->get(route('owner.dashboard'))->assertRedirect(route('login'));
        $this->get(route('users.index'))->assertRedirect(route('login'));

        $user = User::factory()->create();
        $this->actingAs($user)->get(route('owner.dashboard'))->assertForbidden();
        $this->actingAs($user)->get(route('settings.index'))->assertForbidden();
        $this->actingAs($user)->get(route('kos-settings.edit'))->assertForbidden();
    }

    public function test_robots_sitemap_and_seo_meta(): void
    {
        $this->get('/robots.txt')->assertOk()->assertHeader('Content-Type', 'text/plain; charset=UTF-8')->assertSee('Sitemap:');
        $this->get('/sitemap.xml')->assertOk()->assertSee('<urlset', false)->assertSee(route('kos.show', 'kos-melati'), false);

        $this->get('/')->assertOk()
            ->assertSee('<html lang="id"', false)
            ->assertSee('<meta name="description"', false)
            ->assertSee('<link rel="canonical"', false)
            ->assertSee('property="og:title"', false)
            ->assertSee('twitter:card', false)
            ->assertSee('application/ld+json', false)
            ->assertSee(config('app.name'));
    }
}
