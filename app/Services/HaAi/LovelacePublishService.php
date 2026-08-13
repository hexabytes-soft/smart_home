<?php

namespace App\Services\HaAi;

use App\Models\HaDashboardDraft;
use App\Models\Project;
use App\Services\HomeAssistant\HomeAssistantClient;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class LovelacePublishService
{
    public function __construct(
        private readonly HomeAssistantClient $client,
        private readonly LovelaceDashboardBuilder $builder,
    ) {}

    /**
     * @param  array<string, mixed>  $document
     * @return array{draft: HaDashboardDraft, url_path: string}
     */
    public function saveDraft(Project $project, array $document): array
    {
        $document = $this->normalizeDocument($project, $document);

        $draft = HaDashboardDraft::query()->updateOrCreate(
            ['project_id' => $project->id],
            [
                'title' => (string) $document['title'],
                'url_path' => (string) $document['url_path'],
                'icon' => (string) ($document['icon'] ?? 'mdi:home-assistant'),
                'document' => $document,
                'lovelace_config' => $this->builder->toLovelaceConfig($document),
            ]
        );

        return ['draft' => $draft, 'url_path' => (string) $document['url_path']];
    }

    /**
     * One-click publish to Home Assistant (native Lovelace only).
     *
     * @param  array<string, mixed>  $document
     * @return array{draft: HaDashboardDraft, url_path: string, mode: string, warnings: list<string>}
     */
    public function publish(Project $project, array $document): array
    {
        $saved = $this->saveDraft($project, $document);
        $draft = $saved['draft'];
        $urlPath = $saved['url_path'];
        $document = is_array($draft->document) ? $draft->document : $document;
        $config = $this->builder->toLovelaceConfig($document);
        $draft->update(['lovelace_config' => $config]);

        $lastError = null;
        for ($attempt = 1; $attempt <= 3; $attempt++) {
            try {
                $probe = $this->client->testConnection();
                if (! ($probe['ok'] ?? false)) {
                    throw new RuntimeException(
                        'Home Assistant is unreachable ('.($probe['message'] ?? 'connection failed').'). '
                        .'Draft was saved — retry Publish when the tunnel is up.'
                    );
                }

                $this->ensureDashboard($draft);
                $this->client->saveLovelaceConfig($config, $urlPath);
                $lastError = null;
                break;
            } catch (Throwable $e) {
                $lastError = $e;
                $msg = strtolower($e->getMessage());
                $transient = str_contains($msg, '502')
                    || str_contains($msg, '503')
                    || str_contains($msg, '504')
                    || str_contains($msg, '530')
                    || str_contains($msg, 'handshake')
                    || str_contains($msg, 'unreachable');

                if ($transient && $attempt < 3) {
                    usleep(500000 * $attempt);
                    continue;
                }
                break;
            }
        }

        if ($lastError instanceof Throwable) {
            $draft->update(['last_error' => $lastError->getMessage()]);

            throw new RuntimeException(
                'Failed to publish dashboard to Home Assistant: '.$lastError->getMessage(),
                0,
                $lastError
            );
        }

        $draft->update([
            'published_at' => now(),
            'last_error' => null,
        ]);

        return [
            'draft' => $draft->fresh(),
            'url_path' => $urlPath,
            'mode' => 'native',
            'warnings' => [],
        ];
    }

    protected function ensureDashboard(HaDashboardDraft $draft): void
    {
        $urlPath = (string) $draft->url_path;
        $dashboards = $this->client->listLovelaceDashboards();
        foreach ($dashboards as $dashboard) {
            if (($dashboard['url_path'] ?? null) === $urlPath) {
                return;
            }
        }

        $this->client->createLovelaceDashboard([
            'url_path' => $urlPath,
            'title' => (string) $draft->title,
            'icon' => (string) ($draft->icon ?: 'mdi:home-assistant'),
            'show_in_sidebar' => true,
            'require_admin' => false,
        ]);
    }

    /**
     * @param  array<string, mixed>  $document
     * @return array<string, mixed>
     */
    protected function normalizeDocument(Project $project, array $document): array
    {
        $title = trim((string) ($document['title'] ?? ''));
        if ($title === '') {
            $title = ($project->client_name ?: $project->name).' Home';
        }

        $urlPath = Str::slug((string) ($document['url_path'] ?? ''));
        if ($urlPath === '') {
            $urlPath = 'client-'.Str::slug($project->slug ?: 'home');
        }
        if (! str_contains($urlPath, '-')) {
            $urlPath .= '-home';
        }

        $document['title'] = $title;
        $document['url_path'] = $urlPath;
        $document['icon'] = (string) ($document['icon'] ?? 'mdi:home-assistant');
        if (! is_array($document['theme'] ?? null)) {
            $document['theme'] = app(LovelaceThemeCatalog::class)->defaultThemeState();
        }
        $document['views'] = array_values(array_filter(
            is_array($document['views'] ?? null) ? $document['views'] : [],
            'is_array'
        ));

        return $document;
    }
}
