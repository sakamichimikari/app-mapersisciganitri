<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\WebsiteMaintenance;
use Filament\Facades\Filament;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Tombol "Pratinjau web" di panel admin: memberi staf yang sedang masuk cookie pratinjau berumur pendek,
 * lalu membuka beranda. Hanya bermakna saat mode perawatan menyala (lihat App\Support\WebsiteMaintenance).
 */
class WebsitePreviewController extends Controller
{
    public function start(Request $request, WebsiteMaintenance $maintenance): RedirectResponse
    {
        $user = Filament::getPanel('admin')->auth()->user();

        if (! WebsiteMaintenance::canPreview($user)) {
            return redirect()->to(Filament::getPanel('admin')->getLoginUrl());
        }

        return redirect()->route('home')->withCookie($maintenance->previewCookie($user));
    }

    public function stop(WebsiteMaintenance $maintenance): RedirectResponse
    {
        return redirect()->route('home')->withCookie($maintenance->forgetPreviewCookie());
    }
}
