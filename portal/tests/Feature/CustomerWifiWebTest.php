<?php

namespace Tests\Feature;

use App\Models\Plan;
use App\Models\Router;
use App\Models\Subscriber;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CustomerWifiWebTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array{0: User, 1: Subscriber}
     */
    private function customer(?string $deviceId = null): array
    {
        $plan = Plan::query()->create(['name' => 'P50', 'speed_mbps' => 50, 'price' => 70, 'duration_days' => 30, 'is_active' => true]);
        $router = Router::query()->create(['name' => 'R1', 'host' => '10.0.0.1', 'api_port' => 8728, 'username' => 'admin', 'password' => 'secret', 'is_active' => true]);
        $user = User::factory()->create(['role' => 'subscriber', 'is_active' => true, 'phone' => '0599000111']);
        $subscriber = Subscriber::query()->create([
            'user_id' => $user->id, 'full_name' => 'عميل تجريبي', 'phone' => '0599000111',
            'pppoe_username' => 'u'.uniqid(), 'pppoe_password' => 'x', 'plan_id' => $plan->id, 'router_id' => $router->id,
            'monthly_price' => 70, 'start_date' => now()->subMonth()->toDateString(),
            'end_date' => now()->addDays(10)->toDateString(), 'status' => 'active',
            'acs_device_id' => $deviceId,
        ]);

        return [$user, $subscriber];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function acsDevice(): array
    {
        return [[
            '_id' => '00E0-HG-ABC123',
            '_lastInform' => now()->subMinutes(2)->toIso8601String(),
            '_deviceId' => ['_SerialNumber' => 'ABC123', '_Manufacturer' => 'Hikvision', '_ProductClass' => 'DS-3WR12C'],
            'InternetGatewayDevice' => ['LANDevice' => ['1' => [
                'WLANConfiguration' => ['1' => ['SSID' => ['_value' => 'MADD_Home'], 'KeyPassphrase' => ['_value' => 'secret12']]],
                'Hosts' => ['Host' => [
                    '1' => ['HostName' => ['_value' => 'iPhone 15 Pro'], 'MACAddress' => ['_value' => 'AA:BB:CC:DD:EE:FF'], 'IPAddress' => ['_value' => '192.168.1.10'], 'Active' => ['_value' => true]],
                    '2' => ['HostName' => ['_value' => 'Samsung TV'], 'MACAddress' => ['_value' => '11:22:33:44:55:66'], 'IPAddress' => ['_value' => '192.168.1.11'], 'Active' => ['_value' => false]],
                    '3' => ['HostName' => ['_value' => 'Windows-Laptop'], 'MACAddress' => ['_value' => '11:22:33:44:55:77'], 'IPAddress' => ['_value' => '192.168.1.12'], 'Active' => ['_value' => true]],
                ]],
            ]]],
        ]];
    }

    public function test_page_shows_notice_when_acs_unconfigured(): void
    {
        config(['services.genieacs.nbi_url' => '']);
        [$user] = $this->customer();

        $this->actingAs($user)->get('/my/wifi')
            ->assertOk()
            ->assertSee('راوتر البيت')
            ->assertSee('إدارة الراوتر المنزلي غير مفعّلة');
    }

    public function test_unlinked_subscriber_sees_claim_form(): void
    {
        config(['services.genieacs.nbi_url' => 'http://acs.test:7557']);
        Http::fake(['acs.test:7557/*' => Http::response([], 200)]);
        [$user] = $this->customer();

        $this->actingAs($user)->get('/my/wifi')
            ->assertOk()
            ->assertSee('اربط راوترك')
            ->assertSee(route('web.customer.wifi.claim'), false);
    }

    public function test_linked_dashboard_shows_network_and_devices(): void
    {
        config(['services.genieacs.nbi_url' => 'http://acs.test:7557']);
        Http::fake(['acs.test:7557/*' => Http::response($this->acsDevice(), 200)]);
        [$user] = $this->customer('00E0-HG-ABC123');

        $html = $this->actingAs($user)->get('/my/wifi')
            ->assertOk()
            ->assertSee('MADD_Home')
            ->assertSee('iPhone 15 Pro')
            ->assertSee('Samsung TV')
            ->assertSee('إعادة تشغيل الراوتر')
            ->getContent();

        if ($dump = getenv('WIFI_PAGE_DUMP')) {
            file_put_contents($dump, $html);
        }
    }

    public function test_update_requires_ssid_or_password(): void
    {
        config(['services.genieacs.nbi_url' => 'http://acs.test:7557']);
        Http::fake(['acs.test:7557/*' => Http::response($this->acsDevice(), 200)]);
        [$user] = $this->customer('00E0-HG-ABC123');

        $this->actingAs($user)->from('/my/wifi')->put('/my/wifi', ['ssid' => '', 'password' => ''])
            ->assertRedirect('/my/wifi')
            ->assertSessionHas('error');
    }

    public function test_update_wifi_redirects_with_success(): void
    {
        config(['services.genieacs.nbi_url' => 'http://acs.test:7557']);
        Http::fake(['acs.test:7557/*' => Http::response($this->acsDevice(), 200)]);
        [$user] = $this->customer('00E0-HG-ABC123');

        $this->actingAs($user)->put('/my/wifi', ['ssid' => 'New_Home', 'password' => ''])
            ->assertRedirect(route('web.customer.wifi'))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('activity_logs', ['type' => 'router.wifi_update']);
    }

    public function test_reboot_without_linked_router_shows_error(): void
    {
        config(['services.genieacs.nbi_url' => 'http://acs.test:7557']);
        [$user] = $this->customer();

        $this->actingAs($user)->post('/my/wifi/reboot')
            ->assertRedirect(route('web.customer.wifi'))
            ->assertSessionHas('error');
    }
}
