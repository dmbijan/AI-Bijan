<?php

namespace Tests\Feature;

use App\Http\Controllers\AppController;
use ReflectionClass;
use Tests\TestCase;

/**
 * Halaman jualan lanjutan — COD, Pesanan, Penjadualan, Peringatan, Sales Copilot.
 *
 * Setiap halaman mesti dipetakan dalam AppController::$map dan memaparkan
 * tajuk utama yang dijangka supaya pautan navigasi tidak menjadi 404.
 */
class SalesScreensTest extends TestCase
{
    /**
     * slug => tajuk utama yang mesti muncul dalam HTML.
     *
     * @return array<string, string>
     */
    private function halaman(): array
    {
        return [
            'cod' => 'COD — Bayar Semasa Terima',
            'orders' => 'Pesanan Bersepadu',
            'scheduling' => 'Penjadualan',
            'reminders' => 'Peringatan',
            'sales-copilot' => 'Sales Copilot',
        ];
    }

    public function test_sales_screens_render_with_expected_headings(): void
    {
        foreach ($this->halaman() as $slug => $tajuk) {
            $this->get("/app/{$slug}")
                ->assertOk()
                ->assertSee($tajuk)
                ->assertSee('id="moduleSearch"', false);
        }
    }

    public function test_sales_slugs_are_registered_in_the_module_map(): void
    {
        $reflection = new ReflectionClass(AppController::class);
        $method = $reflection->getMethod('module');
        $source = file_get_contents($reflection->getFileName());
        $start = strpos($source, $method->getName());
        $this->assertNotFalse($start, 'Kaedah module() tidak dijumpai dalam AppController.');

        $body = substr($source, $start);

        foreach (array_keys($this->halaman()) as $slug) {
            $this->assertMatchesRegularExpression(
                '/[\'"]' . preg_quote($slug, '/') . '[\'"]\s*=>/',
                $body,
                "Slug {$slug} tiada dalam peta AppController::module()."
            );
        }
    }

    public function test_sales_screens_link_to_verified_api_endpoints_only(): void
    {
        $expected = [
            'cod' => ['/api/v1/cod/settings', '/api/v1/cod/orders', '/api/v1/cod/check', '/api/v1/cod/analysis', '/api/v1/cod/reconcile', '/api/v1/cod/collections'],
            'orders' => ['/api/v1/orders/summary', '/api/v1/orders/needs-action', '/api/v1/orders/channels/list', '/api/v1/orders/sync/logs', '/api/v1/orders/sync'],
            'scheduling' => ['/api/v1/scheduling/links'],
            'reminders' => ['/api/v1/reminders/summary', '/api/v1/reminders/inbox/list', '/api/v1/reminders/schedules/list', '/api/v1/reminders/types'],
            'sales-copilot' => ['/api/v1/sales-copilot/requires-attention', '/api/v1/sales-copilot/follow-up-queue', '/api/v1/sales-copilot/analyze-reply'],
        ];

        foreach ($expected as $slug => $paths) {
            $html = $this->get("/app/{$slug}")->assertOk()->getContent();

            foreach ($paths as $path) {
                $this->assertStringContainsString(
                    $path,
                    $html,
                    "Halaman {$slug} tidak merujuk laluan {$path}."
                );
            }
        }
    }
}
