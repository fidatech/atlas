<?php

namespace App\Services\Central;

use App\Models\Central\AdminLog;
use App\Models\Central\Backup;
use App\Models\Tenant;
use App\Support\Central\Settings;
use Illuminate\Support\Facades\Cache;
use RuntimeException;
use Symfony\Component\Process\Process;

/**
 * Copies of each client's database: mysqldump | gzip into storage/app/backups/<client>/.
 * Restoring first takes a "safety" copy of the database as it is, so a restore can itself be undone.
 */
class Backups
{
    private function env(): array
    {
        $c = config('database.connections.'.config('tenancy.database.central_connection'));

        return ['MYSQL_PWD' => (string) $c['password'], 'DB_HOST' => (string) $c['host'], 'DB_PORT' => (string) $c['port'], 'DB_USER' => (string) $c['username']];
    }

    private function bin(string $name): string
    {
        foreach (['/usr/bin/', '/usr/local/bin/', '/usr/local/mysql/bin/'] as $dir) {
            if (is_executable($dir.$name)) {
                return $dir.$name;
            }
        }

        return $name;
    }

    public function create(Tenant $tenant, string $kind = 'manual'): Backup
    {
        $db = $tenant->database()->getName();
        $dir = storage_path('app/backups/'.$tenant->id);
        is_dir($dir) || mkdir($dir, 0750, true);
        $name = $tenant->id.'/'.$tenant->id.'-'.now()->format('Ymd-His').'-'.$kind.'.sql.gz';
        $path = storage_path('app/backups/'.$name);

        $cmd = 'set -o pipefail; "$DUMP" --host="$DB_HOST" --port="$DB_PORT" --user="$DB_USER" --single-transaction --quick --routines --no-tablespaces "$DB_NAME" | gzip -6 > "$OUT"';
        $p = Process::fromShellCommandline('bash -c '.escapeshellarg($cmd), null, $this->env() + ['DUMP' => $this->bin('mysqldump'), 'DB_NAME' => $db, 'OUT' => $path], null, 1800);
        $p->run();
        if (! $p->isSuccessful() || ! is_file($path) || filesize($path) < 100) {
            @unlink($path);
            throw new RuntimeException(trim($p->getErrorOutput()) ?: 'mysqldump failed');
        }
        $backup = Backup::query()->create(['tenant_id' => $tenant->id, 'file' => $name, 'size' => filesize($path), 'kind' => $kind, 'user_id' => auth()->id()]);
        if ($kind !== 'auto') {
            AdminLog::record('backup.created', $name, $tenant->id);
        }

        return $backup;
    }

    /** Put a client's database back to a backup. A safety copy of the current state is taken first. */
    public function restore(Backup $backup): Backup
    {
        $tenant = $backup->tenant;
        $safety = $this->create($tenant, 'safety');
        $cmd = 'set -o pipefail; gzip -dc "$IN" | "$MYSQL" --host="$DB_HOST" --port="$DB_PORT" --user="$DB_USER" "$DB_NAME"';
        $p = Process::fromShellCommandline('bash -c '.escapeshellarg($cmd), null, $this->env() + ['MYSQL' => $this->bin('mysql'), 'DB_NAME' => $tenant->database()->getName(), 'IN' => $backup->path()], null, 1800);
        $p->run();
        if (! $p->isSuccessful()) {
            throw new RuntimeException(trim($p->getErrorOutput()) ?: 'restore failed');
        }
        Cache::forget('tenant:'.$tenant->id.':pending_in');
        AdminLog::record('backup.restored', $backup->file.' (safety copy: '.$safety->file.')', $tenant->id);

        return $safety;
    }

    public function delete(Backup $backup): void
    {
        @unlink($backup->path());
        AdminLog::record('backup.deleted', $backup->file, $backup->tenant_id);
        $backup->delete();
    }

    /** Nightly: one automatic copy per client, keeping the last N. */
    public function nightly(): array
    {
        $keep = max(1, (int) Settings::get('backup_keep'));
        $done = [];
        foreach (Tenant::query()->where('status', '!=', 'archived')->get() as $tenant) {
            try {
                $this->create($tenant, 'auto');
                foreach (Backup::query()->where('tenant_id', $tenant->id)->where('kind', 'auto')->orderByDesc('id')->skip($keep)->take(100)->get() as $old) {
                    @unlink($old->path());
                    $old->delete();
                }
                $done[$tenant->id] = 'ok';
            } catch (\Throwable $e) {
                $done[$tenant->id] = $e->getMessage();
                report($e);
            }
        }

        return $done;
    }
}
