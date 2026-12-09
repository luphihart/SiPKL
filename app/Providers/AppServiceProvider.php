<?php

namespace App\Providers;

use App\Models\AppSetting;
use App\Models\Message;
use Carbon\Carbon;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Carbon::setLocale('id');

        RateLimiter::for('login', function (Request $request) {
            $email = strtolower((string) $request->input('email'));

            return Limit::perMinute(10)->by($email.'|'.$request->ip());
        });

        RateLimiter::for('attendance', function (Request $request) {
            return Limit::perMinute(15)->by((string) ($request->user()?->id ?? $request->ip()));
        });

        RateLimiter::for('uploads', function (Request $request) {
            return Limit::perMinute(30)->by((string) ($request->user()?->id ?? $request->ip()));
        });

        RateLimiter::for('chat', function (Request $request) {
            return Limit::perMinute(60)->by((string) ($request->user()?->id ?? $request->ip()));
        });

        RateLimiter::for('import', function (Request $request) {
            return Limit::perMinute(5)->by((string) ($request->user()?->id ?? $request->ip()));
        });

        View::composer('*', function ($view) {
            try {
                $settings = Schema::hasTable('app_settings') ? AppSetting::allCached() : [];
            } catch (\Throwable) {
                $settings = [];
            }

            $branding = [
                'app_name' => $settings['app_name'] ?? 'SiPKL',
                'app_tagline' => $settings['app_tagline'] ?? 'Sistem Informasi Praktik Kerja Lapangan',
                'school_name' => $settings['school_name'] ?? 'SMK Negeri 1 Nusantara',
                'school_npsn' => $settings['school_npsn'] ?? '20219123',
                'school_address' => $settings['school_address'] ?? 'Jl. Pendidikan No. 1, Indonesia',
                'school_phone' => $settings['school_phone'] ?? '(021) 555-0123',
                'school_email' => $settings['school_email'] ?? 'info@smkn1nusantara.sch.id',
                'school_website' => $settings['school_website'] ?? 'www.smkn1nusantara.sch.id',
                'principal_name' => $settings['principal_name'] ?? 'Drs. H. Ahmad Fauzi, M.Pd.',
                'principal_nip' => $settings['principal_nip'] ?? '19680512 199403 1 004',
                'coordinator_name' => $settings['coordinator_name'] ?? 'Budi Santoso, S.Pd.',
                'coordinator_nip' => $settings['coordinator_nip'] ?? '19820415 201001 1 008',
                'school_logo_path' => $settings['school_logo_path'] ?? null,
                'kop_right_logo_path' => $settings['kop_right_logo_path'] ?? null,
                'theme_primary' => $settings['theme_primary'] ?? '#2563eb',
                'theme_accent' => $settings['theme_accent'] ?? '#0f172a',
                'card_header_color' => $settings['card_header_color'] ?? '#1d4ed8',
                'card_accent_color' => $settings['card_accent_color'] ?? '#0ea5e9',
                'card_footer_text' => $settings['card_footer_text'] ?? 'Kartu ini berlaku selama masa Praktik Kerja Lapangan. Harap dijaga dan ditunjukkan saat diperlukan.',
            ];

            $unreadNotifications = 0;
            $unreadMessages = 0;
            $user = auth()->user();

            if ($user) {
                try {
                    $unreadNotifications = $user->unreadNotifications()->count();
                    $unreadMessages = Message::query()
                        ->whereNull('read_at')
                        ->where('sender_id', '!=', $user->id)
                        ->whereHas('conversation', function ($q) use ($user) {
                            $q->where('user_one_id', $user->id)
                                ->orWhere('user_two_id', $user->id);
                        })
                        ->count();
                } catch (\Throwable) {
                    // ignore during migrations/tests without full tables
                }
            }

            $view->with([
                'branding' => $branding,
                'appSettings' => $settings,
                'unreadNotificationsCount' => $unreadNotifications,
                'unreadMessagesCount' => $unreadMessages,
            ]);
        });
    }
}
