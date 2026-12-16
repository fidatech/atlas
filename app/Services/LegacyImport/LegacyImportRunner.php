<?php

namespace App\Services\LegacyImport;

use App\Models\Tenant;
use App\Models\TenantImport;
use Illuminate\Support\Facades\Artisan;
use Throwable;

/**
 * Runs a whole import for one client: load the dump into staging, pre-check, wipe the client
 * database, import and reconcile. Used by the console command and by the control panel's job.
 */
class LegacyImportRunner
{
    /** @var callable|null */
    private $progress;

    public function onProgress(callable $cb): static
    {
        $this->progress = $cb;

        return $this;
    }

    private function say(string $message): void
    {
        $this->progress && ($this->progress)($message);
    }

    /** Load a dump into staging and pre-check it. */
    public function precheck(string $path): array
    {
        $loader = new SqlDumpLoader;
        $this->say('Loading the SQL file into the staging database');
        $loader->prepare();
        $statements = $loader->load($path);

        return (new PreCheck)->run() + ['statements' => $statements];
    }

    /**
     * @param  array{currency_codes?:array<int,string>, rates?:array<string,string>}  $options
     */
    public function import(Tenant $tenant, string $path, array $options = [], bool $alreadyLoaded = false, ?int $userId = null): TenantImport
    {
        $record = TenantImport::query()->create([
            'tenant_id' => $tenant->getTenantKey(),
            'file_name' => basename($path),
            'file_path' => $path,
            'file_hash' => hash_file('sha256', $path),
            'file_size' => filesize($path) ?: 0,
            'status' => 'importing',
            'options' => $options,
            'started_by' => $userId,
            'started_at' => now(),
        ]);

        try {
            $pre = $alreadyLoaded ? (new PreCheck)->run() : $this->precheck($path);
            $record->update(['precheck' => $pre]);

            $unmatched = array_filter($pre['currencies'] ?? [], fn ($c) => $c['code'] === null && ! isset($options['currency_codes'][$c['legacy_id']]));
            if (! empty($pre['blocking']) && (! isset($pre['currencies']) || $unmatched)) {
                throw new ImportFailed(implode(' ', $pre['blocking']));
            }

            $this->say('Resetting the client database');
            Artisan::call('tenants:migrate-fresh', ['--tenants' => [$tenant->getTenantKey()]]);

            tenancy()->initialize($tenant);
            try {
                $report = (new LegacyImporter($options))->onProgress(fn ($m) => $this->say($m))->run();
            } finally {
                tenancy()->end();
            }

            $record->update(['status' => 'succeeded', 'report' => $report, 'finished_at' => now()]);
        } catch (ImportFailed $e) {
            $record->update(['status' => 'failed', 'error' => $e->getMessage(), 'report' => $e->report ?: null, 'finished_at' => now()]);
        } catch (Throwable $e) {
            $record->update(['status' => 'failed', 'error' => get_class($e).': '.$e->getMessage(), 'finished_at' => now()]);
            report($e);
        }

        return $record->fresh();
    }
}
