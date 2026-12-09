<?php

namespace App\Http\Controllers\Shared;

use App\Enums\PlacementStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\AnnouncementRead;
use App\Models\Company;
use App\Models\InternshipPlacement;
use App\Models\User;
use App\Notifications\SystemNotification;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AnnouncementController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $announcements = Announcement::query()
            ->with([
                'author',
                'targetCompany',
                'reads' => fn ($q) => $q->where('user_id', $user->id),
            ])
            ->withCount('reads')
            ->visibleTo($user)
            ->orderByDesc('is_pinned')
            ->latest('published_at')
            ->paginate(12);

        $companies = $user->isAdmin()
            ? Company::where('is_active', true)->orderBy('name')->get()
            : collect();

        return view('shared.announcements.index', [
            'announcements' => $announcements,
            'companies' => $companies,
            'roles' => UserRole::cases(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', Announcement::class);
        $user = $request->user();

        $allowedScopes = $user->isAdmin()
            ? ['all', 'company', 'role']
            : ($user->isIndustrySupervisor() ? ['company', 'supervisor_students'] : ['supervisor_students']);

        $rules = [
            'title' => ['required', 'string', 'max:200'],
            'body' => ['required', 'string', 'min:5'],
            'target_scope' => ['required', 'in:'.implode(',', $allowedScopes)],
            'target_role' => ['required_if:target_scope,role', 'nullable', Rule::in(array_column(UserRole::cases(), 'value'))],
            'is_pinned' => ['nullable', 'boolean'],
        ];

        if ($user->isAdmin()) {
            $rules['target_company_id'] = ['required_if:target_scope,company', 'nullable', 'exists:companies,id'];
        }

        $data = $request->validate($rules);

        $targetCompanyId = null;
        if ($data['target_scope'] === 'company') {
            if ($user->isAdmin()) {
                $targetCompanyId = (int) $data['target_company_id'];
            } elseif ($user->isIndustrySupervisor()) {
                $targetCompanyId = $user->supervisorProfile?->company_id;
                if (! $targetCompanyId) {
                    return back()->withInput()->with('error', 'Akun pembimbing industri Anda belum terhubung ke perusahaan mana pun.');
                }
            }
        }

        $announcement = DB::transaction(function () use ($user, $data, $targetCompanyId, $request) {
            $record = Announcement::create([
                'author_id' => $user->id,
                'title' => $data['title'],
                'body' => $data['body'],
                'target_scope' => $data['target_scope'],
                'target_company_id' => $targetCompanyId,
                'target_role' => $data['target_scope'] === 'role' ? $data['target_role'] : null,
                'is_pinned' => $user->isAdmin() && $request->boolean('is_pinned'),
                'published_at' => now(),
            ]);

            // Penulis otomatis tercatat telah membaca
            AnnouncementRead::firstOrCreate([
                'announcement_id' => $record->id,
                'user_id' => $user->id,
            ], ['read_at' => now()]);

            AuditLogService::log('announcement.created', "{$user->name} menerbitkan pengumuman: {$record->title}", $record);

            return $record;
        });

        // Kirim notifikasi ke penerima target
        foreach ($this->resolveRecipients($announcement, $user) as $recipient) {
            if ((int) $recipient->id === (int) $user->id) {
                continue;
            }
            $recipient->notify(new SystemNotification(
                'Pengumuman: '.$announcement->title,
                Str::limit($announcement->body, 110),
                route('announcements.show', $announcement),
                'announcement'
            ));
        }

        return redirect()->route('announcements.index')->with('success', 'Pengumuman berhasil dipublikasikan.');
    }

    public function show(Request $request, Announcement $announcement): View
    {
        Gate::authorize('view', $announcement);

        AnnouncementRead::firstOrCreate(
            ['announcement_id' => $announcement->id, 'user_id' => $request->user()->id],
            ['read_at' => now()]
        );

        $announcement->load(['author', 'targetCompany', 'reads.user']);

        return view('shared.announcements.show', compact('announcement'));
    }

    public function destroy(Announcement $announcement): RedirectResponse
    {
        Gate::authorize('delete', $announcement);
        $title = $announcement->title;
        $announcement->delete();
        AuditLogService::log('announcement.deleted', "Pengumuman '{$title}' dihapus");

        return redirect()->route('announcements.index')->with('success', 'Pengumuman dihapus.');
    }

    private function resolveRecipients(Announcement $announcement, User $author)
    {
        return match ($announcement->target_scope) {
            'all' => User::where('is_active', true)->get(),
            'role' => User::where('is_active', true)->where('role', $announcement->target_role)->get(),
            'company' => User::where('is_active', true)
                ->where(function ($q) use ($announcement) {
                    $q->whereHas('activePlacement', fn ($p) => $p->where('company_id', $announcement->target_company_id))
                        ->orWhereHas('supervisorProfile', fn ($s) => $s->where('company_id', $announcement->target_company_id));
                })->get(),
            'supervisor_students' => User::whereIn(
                'id',
                InternshipPlacement::query()
                    ->whereIn('id', $author->supervisedPlacementIds())
                    ->where('status', PlacementStatus::Active->value)
                    ->pluck('student_id')
            )->where('is_active', true)->get(),
            default => collect(),
        };
    }
}
