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
        $sites = Auth::user()->sites()->latest()->get();
        return view('dashboard', compact('sites'));
    }

    public function show (Site $site)
    {
       if ($site->user_id !== Auth::id()) {
           abort(403);
       }
       $logs = $site->logs()->latest()->take(10)->get();
       return view('sites.show', compact('site', 'logs'));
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
}
