<?php

namespace App\Console\Commands;

use App\Models\Site;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class CheckWebsites extends Command
{
    protected $signature = 'monitor:check';
    protected $description = 'Automated high-level website health monitoring';

    public function handle(): void
    {
        $this->info('Starting automated monitoring at ' . now());

        // Menggunakan chunk untuk efisiensi memori jika data sudah ribuan
        Site::chunk(100, function ($sites) {
            foreach ($sites as $site) {
                $this->check($site);
            }
        });

        $this->info('All sites have been processed.');
    }

    /**
     * Core monitoring logic for a single site.
     */
    private function check(Site $site): void
    {
        $startTime = microtime(true);
        $oldStatus = $site->status;

        try {
            // Gunakan HEAD request agar lebih cepat (tidak download body HTML)
            $response = Http::timeout(10)
                ->withoutVerifying()
                ->withHeaders(['User-Agent' => 'UptimeMonitor/1.0'])
                ->head($site->url); // Senior tip: use HEAD, not GET for uptime

            $status = $response->successful() ? 'up' : 'down';
            $statusCode = $response->status();
        } catch (\Exception $e) {
            $status = 'down';
            $statusCode = 500;
            Log::error("Monitor Error for {$site->url}: " . $e->getMessage());
        }

        $duration = round((microtime(true) - $startTime) * 1000);

        // Update & Log
        $this->processResults($site, $status, $statusCode, $duration, $oldStatus);
    }

    /**
     * Persist results and trigger notifications
     */
    private function processResults(Site $site, string $status, int $code, int $duration, ?string $oldStatus): void
    {
        // 1. Update status utama
        $site->update([
            'status' => $status,
            'last_checked' => now(),
        ]);

        // 2. Simpan history log
        $site->logs()->create([
            'response_code' => $code,
            'response_time' => $duration,
            'status' => $status,
        ]);

        // 3. Trigger Notification jika status berubah (UP -> DOWN)
        if ($oldStatus === 'up' && $status === 'down') {
            $site->user->notify(new \App\Notifications\SiteDownNotification($site));
            $this->warn("ALERT: {$site->url} is DOWN!");
        }

        $this->line("<info>[{$status}]</info> {$site->url} - {$duration}ms");
    }
}
