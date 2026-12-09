<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Major;
use App\Models\SchoolClass;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SchoolClassController extends Controller
{
    public function index(): View
    {
        return view('admin.classes.index', [
            'classes' => SchoolClass::with('major')->withCount('studentProfiles')->orderBy('academic_year', 'desc')->orderBy('name')->get(),
            'majors' => Major::where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge([
            'name' => trim((string) $request->input('name')),
            'academic_year' => trim((string) $request->input('academic_year')),
        ]);

        $data = $request->validate([
            'major_id' => ['required', 'exists:majors,id'],
            'name' => [
                'required',
                'string',
                'max:60',
                Rule::unique('school_classes', 'name')->where(fn ($q) => $q
                    ->where('major_id', $request->input('major_id'))
                    ->where('academic_year', $request->input('academic_year'))),
            ],
            'grade_level' => ['required', 'string', 'max:10'],
            'academic_year' => ['required', 'string', 'max:20'],
        ], [
            'name.unique' => 'Kelas dengan nama, jurusan, dan tahun ajaran yang sama sudah terdaftar.',
        ]);

        $class = SchoolClass::create(array_merge($data, ['is_active' => true]));
        AuditLogService::log('class.created', "Admin menambahkan kelas {$class->name}", $class);

        return back()->with('success', "Kelas {$class->name} berhasil ditambahkan.");
    }

    public function update(Request $request, SchoolClass $schoolClass): RedirectResponse
    {
        $request->merge([
            'name' => trim((string) $request->input('name')),
            'academic_year' => trim((string) $request->input('academic_year')),
        ]);

        $data = $request->validate([
            'major_id' => ['required', 'exists:majors,id'],
            'name' => [
                'required',
                'string',
                'max:60',
                Rule::unique('school_classes', 'name')
                    ->where(fn ($q) => $q
                        ->where('major_id', $request->input('major_id'))
                        ->where('academic_year', $request->input('academic_year')))
                    ->ignore($schoolClass->id),
            ],
            'grade_level' => ['required', 'string', 'max:10'],
            'academic_year' => ['required', 'string', 'max:20'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'name.unique' => 'Kelas dengan nama, jurusan, dan tahun ajaran yang sama sudah terdaftar.',
        ]);

        $schoolClass->update(array_merge($data, ['is_active' => $request->boolean('is_active')]));
        AuditLogService::log('class.updated', "Admin memperbarui kelas {$schoolClass->name}", $schoolClass);

        return back()->with('success', "Kelas {$schoolClass->name} berhasil diperbarui.");
    }

    public function destroy(SchoolClass $schoolClass): RedirectResponse
    {
        $name = $schoolClass->name;
        $schoolClass->delete();
        AuditLogService::log('class.deleted', "Admin menghapus kelas {$name}");

        return back()->with('success', 'Kelas berhasil dihapus.');
    }
}
