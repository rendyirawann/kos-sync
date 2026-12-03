<?php

namespace Tests\Feature;

use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Route as RouteFacade;
use Tests\TestCase;

/**
 * Swagger UI (/api/documentation) & dokumen OpenAPI (/docs) untuk aplikasi mobile.
 */
class ApiDocumentationTest extends TestCase
{
    public function test_swagger_ui_is_served(): void
    {
        $this->get('/api/documentation')
            ->assertOk()
            ->assertSee('Kos Sync API');
    }

    /** Endpoint API baru wajib diberi atribut #[OA\...] agar muncul di Swagger. */
    public function test_every_api_v1_route_is_documented(): void
    {
        $spec = $this->getJson('/docs')->assertOk()->json();

        $this->assertSame('/api/v1', $spec['servers'][0]['url']);
        $this->assertArrayHasKey('sanctum', $spec['components']['securitySchemes']);

        $operations = collect(RouteFacade::getRoutes()->getRoutes())
            ->filter(fn (Route $route) => str_starts_with($route->uri(), 'api/v1/'))
            ->flatMap(fn (Route $route) => collect($route->methods())
                ->reject(fn (string $method) => $method === 'HEAD')
                ->map(fn (string $method) => [strtolower($method), '/'.substr($route->uri(), strlen('api/v1/'))]));

        $this->assertGreaterThanOrEqual(20, $operations->count(), 'Route api/v1 tidak terbaca.');

        $missing = $operations
            ->reject(fn (array $operation) => isset($spec['paths'][$operation[1]][$operation[0]]))
            ->map(fn (array $operation) => strtoupper($operation[0]).' '.$operation[1])
            ->values()
            ->all();

        $this->assertSame([], $missing, 'Endpoint belum terdokumentasi di Swagger.');
    }

    public function test_owner_endpoints_declare_the_bearer_token(): void
    {
        $spec = $this->getJson('/docs')->json();

        $this->assertSame([['sanctum' => []]], $spec['paths']['/owner/dashboard']['get']['security']);
        $this->assertArrayNotHasKey('security', $spec['paths']['/properties']['get']);
    }
}
