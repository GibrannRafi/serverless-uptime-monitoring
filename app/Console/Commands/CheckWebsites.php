<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Site;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

class CheckWebsites extends Command
{
    protected $signature = 'monitor:check';
    protected $description = 'Semua status di databse secara otomatis';
    public function handle()
    {
        $this->info('Starting website checks...');
        $sites = Site::all();

        foreach ($sites as $site) {
            foreach ($sites as $site) {
            // 1. Ambil status lama SEBELUM diupdate
            $oldStatus = $site->status;

            try {
                $startTime = microtime(true);
                $response = Http::timeout(10)
                    ->withoutVerifying()
                    ->withHeaders([
                        'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/120.0.0.0 Safari/537.36',
                    ])
                    ->get($site->url);

                $endTime = microtime(true);
                $duration = round(($endTime - $startTime) * 1000);

                $status = $response->successful() ? 'up' : 'down';

                // 2. Update Database
                $site->update([
                    'status' => $status,
                    'last_checked_at' => now(),
                ]);

                // 3. LOGIKA NOTIFIKASI: Jika berubah dari UP ke DOWN
                if ($oldStatus === 'up' && $status === 'down') {
                    $site->user->notify(new \App\Notifications\SiteDownNotification($site));
                    $this->warn("Notification sent to {$site->user->email} for {$site->url}");
                }

                $site->logs()->create([
                    'response_code' => $response->status(),
                    'response_time' => $duration,
                    'status' => $status,
                ]);

                $this->info("Checked: {$site->url} - Status: {$status}");

            } catch (\Exception $e) {
                // Jika terjadi error koneksi, status otomatis down
                if ($oldStatus === 'up') {
                    $site->user->notify(new \App\Notifications\SiteDownNotification($site));
                }

                $site->update([
                    'status' => 'down',
                    'last_checked_at' => now(),
                ]);

                $this->error("Failed: {$site->url}. Error: " . $e->getMessage());
            }
        }

        $this->info('Website check completed.');
    }
}
