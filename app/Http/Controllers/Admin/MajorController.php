<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Major;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MajorController extends Controller
{
    public function index(): View
    {
        return view('admin.majors.index', [
            'majors' => Major::withCount(['schoolClasses', 'studentProfiles'])->orderBy('code')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge(['code' => strtoupper(trim((string) $request->input('code')))]);

        $data = $request->validate([
            'code' => ['required', 'string', 'max:20', 'unique:majors,code'],
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string'],
        ]);

        $major = Major::create([
            'code' => $data['code'],
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'is_active' => true,
        ]);

        AuditLogService::log('major.created', "Admin menambahkan jurusan {$major->code} - {$major->name}", $major);

        return back()->with('success', "Jurusan {$major->name} berhasil ditambahkan.");
    }

    public function update(Request $request, Major $major): RedirectResponse
    {
        $request->merge(['code' => strtoupper(trim((string) $request->input('code')))]);

        $data = $request->validate([
            'code' => ['required', 'string', 'max:20', Rule::unique('majors', 'code')->ignore($major->id)],
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $major->update([
            'code' => $data['code'],
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'is_active' => $request->boolean('is_active'),
        ]);

        AuditLogService::log('major.updated', "Admin memperbarui jurusan {$major->code}", $major);

        return back()->with('success', "Jurusan {$major->name} berhasil diperbarui.");
    }

    public function destroy(Major $major): RedirectResponse
    {
        $label = "{$major->code} - {$major->name}";
        $major->delete();
        AuditLogService::log('major.deleted', "Admin menghapus jurusan {$label}");

        return back()->with('success', 'Jurusan berhasil dihapus.');
    }
}
