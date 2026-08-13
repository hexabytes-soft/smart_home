<?php

namespace App\Services\HomeAssistant;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class HomeAssistantClient
{
    public function baseUrl(): string
    {
        $url = (string) config('services.home_assistant.url');
        if ($url === '') {
            throw new RuntimeException('HOME_ASSISTANT_URL is not configured.');
        }

        return $url;
    }

    public function token(): string
    {
        $token = (string) config('services.home_assistant.token');
        if ($token === '') {
            throw new RuntimeException('HOME_ASSISTANT_TOKEN is not configured.');
        }

        return $token;
    }

    public function timeout(): int
    {
        return (int) config('services.home_assistant.timeout', 60);
    }

    public function verifySsl(): bool
    {
        return (bool) config('services.home_assistant.verify_ssl', true);
    }

    protected function http(): PendingRequest
    {
        $request = Http::withToken($this->token())
            ->timeout($this->timeout())
            ->acceptJson();

        if (! $this->verifySsl()) {
            $request = $request->withoutVerifying();
        }

        return $request;
    }

    /**
     * @return array{ok: bool, message: string, version?: string}
     */
    public function testConnection(): array
    {
        $attempts = 3;
        $lastMessage = 'Connection failed';

        for ($i = 1; $i <= $attempts; $i++) {
            try {
                $response = $this->http()->get($this->baseUrl().'/api/');

                if ($response->successful()) {
                    $data = $response->json();

                    return [
                        'ok' => true,
                        'message' => (string) ($data['message'] ?? 'Connected'),
                        'version' => isset($data['version']) ? (string) $data['version'] : null,
                    ];
                }

                $status = $response->status();
                $lastMessage = 'Home Assistant returned HTTP '.$status;

                // Cloudflare/tunnel blips — retry briefly.
                if (in_array($status, [502, 503, 504, 520, 521, 522, 523, 524, 530], true) && $i < $attempts) {
                    usleep(400000 * $i);
                    continue;
                }

                return ['ok' => false, 'message' => $lastMessage];
            } catch (\Throwable $e) {
                $lastMessage = $e->getMessage();
                if ($i < $attempts) {
                    usleep(400000 * $i);
                    continue;
                }
            }
        }

        return [
            'ok' => false,
            'message' => $lastMessage,
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function getStates(): array
    {
        $response = $this->http()->get($this->baseUrl().'/api/states');

        if (! $response->successful()) {
            throw new RuntimeException('Failed to fetch HA states (HTTP '.$response->status().').');
        }

        $data = $response->json();

        return is_array($data) ? $data : [];
    }

    /**
     * @return array<string, mixed>
     */
    public function getConfig(): array
    {
        $response = $this->http()->get($this->baseUrl().'/api/config');

        if (! $response->successful()) {
            throw new RuntimeException('Failed to fetch HA config (HTTP '.$response->status().').');
        }

        $data = $response->json();

        return is_array($data) ? $data : [];
    }

    /**
     * Fetch area/device/entity/floor/label registries via WebSocket API.
     *
     * @return array{
     *     areas: list<array<string, mixed>>,
     *     devices: list<array<string, mixed>>,
     *     entities: list<array<string, mixed>>,
     *     floors: list<array<string, mixed>>,
     *     labels: list<array<string, mixed>>
     * }
     */
    public function fetchRegistries(): array
    {
        $ws = new HomeAssistantWebSocket(
            $this->baseUrl(),
            $this->token(),
            $this->timeout(),
            $this->verifySsl()
        );

        return $ws->fetchRegistries();
    }

    /**
     * Create or update an automation config via WebSocket.
     *
     * @param  array<string, mixed>  $config
     */
    public function upsertAutomationConfig(string $automationId, array $config): void
    {
        $this->websocket()->upsertAutomation($automationId, $config);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listLovelaceDashboards(): array
    {
        return $this->websocket()->listLovelaceDashboards();
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function createLovelaceDashboard(array $data): array
    {
        return $this->websocket()->createLovelaceDashboard($data);
    }

    /**
     * @return array<string, mixed>
     */
    public function getLovelaceConfig(?string $urlPath = null): array
    {
        return $this->websocket()->getLovelaceConfig($urlPath);
    }

    /**
     * @param  array<string, mixed>  $config
     */
    public function saveLovelaceConfig(array $config, ?string $urlPath = null): void
    {
        $this->websocket()->saveLovelaceConfig($config, $urlPath);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listLovelaceResources(): array
    {
        return $this->websocket()->listLovelaceResources();
    }

    /**
     * @return array<string, mixed>
     */
    public function createLovelaceResource(string $url, string $type = 'module'): array
    {
        return $this->websocket()->createLovelaceResource($url, $type);
    }

    protected function websocket(): HomeAssistantWebSocket
    {
        return new HomeAssistantWebSocket(
            $this->baseUrl(),
            $this->token(),
            $this->timeout(),
            $this->verifySsl()
        );
    }

    /**
     * REST fallback for automation config (HA Core REST).
     *
     * @param  array<string, mixed>  $config
     */
    public function upsertAutomationConfigHttp(string $automationId, array $config): void
    {
        $response = $this->http()
            ->asJson()
            ->post($this->baseUrl().'/api/config/automation/config/'.$automationId, $config);

        if (! $response->successful()) {
            throw new RuntimeException(
                'Failed to upload automation (HTTP '.$response->status().'): '.$response->body()
            );
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function getAutomationConfig(string $automationId): array
    {
        $response = $this->http()
            ->get($this->baseUrl().'/api/config/automation/config/'.$automationId);

        if (! $response->successful()) {
            throw new RuntimeException(
                'Failed to fetch automation config (HTTP '.$response->status().'): '.$response->body()
            );
        }

        $data = $response->json();

        return is_array($data) ? $data : [];
    }

    /**
     * Reload Home Assistant automations and wait for the response.
     *
     * @throws RuntimeException
     */
    public function reloadAutomations(): void
    {
        $response = $this->http()
            ->asJson()
            ->post($this->baseUrl().'/api/services/automation/reload', (object) []);

        if (! $response->successful()) {
            throw new RuntimeException(
                'Home Assistant automation reload failed (HTTP '.$response->status().'): '.$response->body()
            );
        }
    }

    /**
     * Call a Home Assistant service, e.g. switch/turn_on.
     *
     * @param  array<string, mixed>  $data
     * @return list<array<string, mixed>>
     */
    public function callService(string $domain, string $service, array $data = []): array
    {
        $response = $this->http()
            ->asJson()
            ->post($this->baseUrl()."/api/services/{$domain}/{$service}", $data);

        if (! $response->successful()) {
            throw new RuntimeException(
                "HA service {$domain}/{$service} failed (HTTP ".$response->status().'): '.$response->body()
            );
        }

        $payload = $response->json();

        return is_array($payload) ? $payload : [];
    }

    /**
     * @return array<string, mixed>
     */
    public function getState(string $entityId): array
    {
        // Keep dots in entity_id; only encode unsafe path characters.
        $encoded = implode('/', array_map('rawurlencode', explode('/', $entityId)));

        $response = $this->http()->get($this->baseUrl().'/api/states/'.$encoded);

        if (! $response->successful()) {
            throw new RuntimeException(
                'Failed to fetch HA state for '.$entityId.' (HTTP '.$response->status().').'
            );
        }

        $data = $response->json();

        return is_array($data) ? $data : [];
    }
}
