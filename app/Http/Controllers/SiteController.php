<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use App\Models\Site;

class SiteController extends Controller
{
    // Tambahkan Site $site di parameter
    public function check(Site $site)
    {
        try {
            // Gunakan $site->url dari database
            $response = Http::timeout(10)->get($site->url);

            // Perhatikan penulisan: successful()
            $status = $response->successful() ? 'up' : 'down';
        } catch (\Exception $e) {
            $status = 'down';
        }

        $site->update([
            'status' => $status,
            'last_checked' => now(),
        ]);

        return back()->with('status', "Check Completed");
    }

    public function index()
    {
        $sites = auth()->user()->sites()->with('logs')->get();


        foreach ($sites as $site) {
            $totalLogs = $site->logs->count();
            $upLogs = $site->logs->where('status', 'up')->count();

            $site->uptime_percentage = $totalLogs > 0
                ? round(($upLogs / $totalLogs) * 100, 2)
                : 100;
        }

        $stats = [
            'total' => $sites->count(),
            'up'    => $sites->where('status', 'up')->count(),
            'down'  => $sites->where('status', 'down')->count(),
        ];

        return view('dashboard', compact('sites', 'stats'));
    }
    public function show(Site $site)
    {
        $logs = $site->logs()->latest()->limit(20)->get()->reverse();
        $labels = $logs->pluck('created_at')->map(fn($date) => $date->format('H:i'));
        $chartData = $logs->pluck('response_time');

        return view('sites.show', [
            'site' => $site,
            'logs' => $logs->reverse(),
            'labels' => $labels,
            'chartData' => $chartData,
        ]);
    }
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'url' => 'required|url|unique:sites,url',
        ]);

        Auth::user()->sites()->create([
            'name' => $request->name,
            'url' => $request->url,
            'status' => 'pending',
        ]);

        return redirect()->back()->with('success', 'Site added successfully!');
    }

    public function destroy(Site $site)
    {

        if ($site->user_id !== auth()->id()) {
            abort(403);
        }

        $site->delete();

        return back()->with('success', 'Website berhasil dihapus dari daftar pantauan.');
    }
}
