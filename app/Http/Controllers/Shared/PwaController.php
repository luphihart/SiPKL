<?php

namespace App\Http\Controllers\Shared;

use App\Http\Controllers\Controller;
use App\Models\AppSetting;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;

class PwaController extends Controller
{
    public function manifest(): JsonResponse
    {
        $name = (string) AppSetting::getValue('app_name', 'SiPKL');
        $tagline = (string) AppSetting::getValue('app_tagline', 'Sistem Informasi Praktik Kerja Lapangan');
        $theme = (string) AppSetting::getValue('theme_primary', '#2563eb');
        $logoPath = AppSetting::getValue('school_logo_path');

        $icons = [
            [
                'src' => asset('icons/icon.svg'),
                'sizes' => 'any',
                'type' => 'image/svg+xml',
                'purpose' => 'any maskable',
            ],
        ];

        if ($logoPath && Storage::disk('public')->exists($logoPath)) {
            $logoMime = Storage::disk('public')->mimeType($logoPath) ?: 'image/png';
            array_unshift($icons, [
                'src' => asset('storage/'.$logoPath),
                'sizes' => '512x512',
                'type' => $logoMime,
            ]);
        }

        return response()->json([
            'name' => $name.' - '.$tagline,
            'short_name' => $name,
            'description' => $tagline,
            'start_url' => '/',
            'display' => 'standalone',
            'background_color' => '#f8fafc',
            'theme_color' => $theme,
            'orientation' => 'portrait-primary',
            'icons' => $icons,
        ])->header('Content-Type', 'application/manifest+json');
    }
}
