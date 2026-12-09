<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\Major;
use App\Models\SchoolClass;
use App\Models\StudentProfile;
use App\Models\SupervisorProfile;
use App\Models\User;
use App\Services\AuditLogService;
use App\Services\StudentImportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class UserController extends Controller
{
    public function __construct(
        private readonly StudentImportService $importService
    ) {}

    public function index(Request $request): View
    {
        $role = $request->query('role');
        $search = trim((string) $request->query('q'));

        $users = User::query()
            ->with(['studentProfile.major', 'studentProfile.schoolClass', 'supervisorProfile.company'])
            ->when($role, fn ($q) => $q->where('role', $role))
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhereHas('studentProfile', fn ($sp) => $sp->where('nis', 'like', "%{$search}%"));
                });
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.users.index', [
            'users' => $users,
            'roles' => UserRole::cases(),
            'majors' => Major::where('is_active', true)->orderBy('name')->get(),
            'classes' => SchoolClass::with('major')->where('is_active', true)->orderBy('name')->get(),
            'companies' => Company::where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge([
            'email' => strtolower(trim((string) $request->input('email'))),
        ]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6'],
            'role' => ['required', Rule::in(array_column(UserRole::cases(), 'value'))],
            'phone' => ['nullable', 'string', 'max:30'],
            'is_active' => ['nullable', 'boolean'],
            // Student fields
            'nis' => ['required_if:role,student', 'nullable', 'string', 'max:30', 'unique:student_profiles,nis'],
            'nisn' => ['nullable', 'string', 'max:30', 'unique:student_profiles,nisn'],
            'major_id' => ['required_if:role,student', 'nullable', 'exists:majors,id'],
            'school_class_id' => [
                'required_if:role,student',
                'nullable',
                Rule::exists('school_classes', 'id')->when(
                    $request->filled('major_id'),
                    fn ($rule) => $rule->where('major_id', $request->input('major_id'))
                ),
            ],
            'gender' => ['nullable', 'in:L,P'],
            // Supervisor fields
            'nip_or_id' => ['nullable', 'string', 'max:40'],
            'position' => ['nullable', 'string', 'max:100'],
            'company_id' => ['required_if:role,industry_supervisor', 'nullable', 'exists:companies,id'],
        ], [
            'school_class_id.exists' => 'Kelas yang dipilih tidak sesuai dengan jurusan yang dipilih.',
        ]);

        $user = DB::transaction(function () use ($validated, $request) {
            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => $validated['password'],
                'role' => $validated['role'],
                'phone' => $validated['phone'] ?? null,
                'is_active' => $request->boolean('is_active', true),
            ]);

            if ($validated['role'] === UserRole::Student->value) {
                StudentProfile::create([
                    'user_id' => $user->id,
                    'nis' => $validated['nis'],
                    'nisn' => $validated['nisn'] ?: null,
                    'major_id' => $validated['major_id'],
                    'school_class_id' => $validated['school_class_id'],
                    'gender' => $validated['gender'] ?: null,
                ]);
            } elseif (in_array($validated['role'], [UserRole::SchoolSupervisor->value, UserRole::IndustrySupervisor->value], true)) {
                SupervisorProfile::create([
                    'user_id' => $user->id,
                    'nip_or_id' => $validated['nip_or_id'] ?: null,
                    'position' => $validated['position'] ?: null,
                    'company_id' => $validated['role'] === UserRole::IndustrySupervisor->value ? ($validated['company_id'] ?: null) : null,
                ]);
            }

            return $user;
        });

        AuditLogService::log('user.created', "Admin menambahkan pengguna {$user->name} ({$user->role->label()})", $user);

        return redirect()->route('admin.users.index')->with('success', "Pengguna {$user->name} berhasil ditambahkan.");
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $request->merge([
            'email' => strtolower(trim((string) $request->input('email'))),
        ]);

        $studentProfileId = $user->studentProfile?->id;

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => ['nullable', 'string', 'min:6'],
            'role' => ['required', Rule::in(array_column(UserRole::cases(), 'value'))],
            'phone' => ['nullable', 'string', 'max:30'],
            'is_active' => ['nullable', 'boolean'],
            'nis' => ['required_if:role,student', 'nullable', 'string', 'max:30', Rule::unique('student_profiles', 'nis')->ignore($studentProfileId)],
            'nisn' => ['nullable', 'string', 'max:30', Rule::unique('student_profiles', 'nisn')->ignore($studentProfileId)],
            'major_id' => ['required_if:role,student', 'nullable', 'exists:majors,id'],
            'school_class_id' => [
                'required_if:role,student',
                'nullable',
                Rule::exists('school_classes', 'id')->when(
                    $request->filled('major_id'),
                    fn ($rule) => $rule->where('major_id', $request->input('major_id'))
                ),
            ],
            'gender' => ['nullable', 'in:L,P'],
            'nip_or_id' => ['nullable', 'string', 'max:40'],
            'position' => ['nullable', 'string', 'max:100'],
            'company_id' => ['required_if:role,industry_supervisor', 'nullable', 'exists:companies,id'],
        ], [
            'school_class_id.exists' => 'Kelas yang dipilih tidak sesuai dengan jurusan yang dipilih.',
        ]);

        // Cegah admin menonaktifkan atau mengubah peran akunnya sendiri (self-lockout)
        if ((int) $user->id === (int) $request->user()->id) {
            if (! $request->boolean('is_active')) {
                return back()->with('error', 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
            }
            if ($validated['role'] !== UserRole::Admin->value) {
                return back()->with('error', 'Anda tidak dapat mengubah peran akun Admin Anda sendiri.');
            }
        }

        $old = $user->only(['name', 'email', 'role', 'is_active']);

        DB::transaction(function () use ($user, $validated, $request) {
            $updates = [
                'name' => $validated['name'],
                'email' => $validated['email'],
                'role' => $validated['role'],
                'phone' => $validated['phone'] ?? null,
                'is_active' => $request->boolean('is_active'),
            ];

            if (! empty($validated['password'])) {
                $updates['password'] = $validated['password'];
            }

            $user->update($updates);

            if ($validated['role'] === UserRole::Student->value) {
                SupervisorProfile::where('user_id', $user->id)->delete();
                StudentProfile::updateOrCreate(
                    ['user_id' => $user->id],
                    [
                        'nis' => $validated['nis'],
                        'nisn' => $validated['nisn'] ?: null,
                        'major_id' => $validated['major_id'],
                        'school_class_id' => $validated['school_class_id'],
                        'gender' => $validated['gender'] ?: null,
                    ]
                );
            } elseif (in_array($validated['role'], [UserRole::SchoolSupervisor->value, UserRole::IndustrySupervisor->value], true)) {
                StudentProfile::where('user_id', $user->id)->delete();
                SupervisorProfile::updateOrCreate(
                    ['user_id' => $user->id],
                    [
                        'nip_or_id' => $validated['nip_or_id'] ?: null,
                        'position' => $validated['position'] ?: null,
                        'company_id' => $validated['role'] === UserRole::IndustrySupervisor->value ? ($validated['company_id'] ?: null) : null,
                    ]
                );
            } else {
                StudentProfile::where('user_id', $user->id)->delete();
                SupervisorProfile::where('user_id', $user->id)->delete();
            }
        });

        AuditLogService::log('user.updated', "Admin memperbarui pengguna {$user->name}", $user, $old, $user->fresh()->only(['name', 'email', 'role', 'is_active']));

        return redirect()->route('admin.users.index')->with('success', "Pengguna {$user->name} berhasil diperbarui.");
    }

    public function destroy(User $user): RedirectResponse
    {
        if ((int) $user->id === (int) auth()->id()) {
            return back()->with('error', 'Anda tidak dapat menghapus akun Anda sendiri.');
        }

        $name = $user->name;
        $avatarPath = $user->avatar_path;

        $user->delete();

        if ($avatarPath) {
            Storage::disk('public')->delete($avatarPath);
        }

        AuditLogService::log('user.deleted', "Admin menghapus pengguna {$name}");

        return redirect()->route('admin.users.index')->with('success', "Pengguna {$name} berhasil dihapus.");
    }

    public function importForm(): View
    {
        return view('admin.users.import', [
            'majors' => Major::with('schoolClasses')->where('is_active', true)->orderBy('code')->get(),
        ]);
    }

    public function importStore(Request $request): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,csv,txt', 'max:5120'],
        ], [
            'file.required' => 'Pilih file XLSX atau CSV terlebih dahulu.',
        ]);

        $result = $this->importService->import($request->file('file'), $request->user());

        if (! $result['success']) {
            return back()
                ->with('error', 'Import dibatalkan (all-or-nothing) karena ditemukan kesalahan pada berkas.')
                ->with('import_errors', $result['errors']);
        }

        return redirect()->route('admin.users.index', ['role' => 'student'])
            ->with('success', "Berhasil mengimpor {$result['imported_count']} siswa baru.");
    }

    public function importTemplate(): BinaryFileResponse
    {
        $path = $this->importService->generateTemplateXlsx();

        return response()->download($path, 'template_import_siswa_sipkl.xlsx')->deleteFileAfterSend(true);
    }
}
