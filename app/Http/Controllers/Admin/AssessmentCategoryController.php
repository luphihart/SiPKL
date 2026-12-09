<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AssessmentCategory;
use App\Models\AssessmentIndicator;
use App\Models\Major;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AssessmentCategoryController extends Controller
{
    public function index(Request $request): View
    {
        $selectedMajorId = $request->query('major_id') && ctype_digit((string) $request->query('major_id'))
            ? (int) $request->query('major_id')
            : null;

        $objectives = AssessmentCategory::query()
            ->with(['indicators.major'])
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $industryObjectives = $objectives->where('evaluator_role', 'industry_supervisor')->values();
        $schoolObjectives = $objectives->where('evaluator_role', 'school_supervisor')->values();
        $majors = Major::orderBy('name')->get(['id', 'code', 'name']);

        return view('admin.assessment-categories.index', [
            'industryObjectives' => $industryObjectives,
            'schoolObjectives' => $schoolObjectives,
            'majors' => $majors,
            'selectedMajorId' => $selectedMajorId,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'evaluator_role' => ['required', 'in:school_supervisor,industry_supervisor'],
            'code' => ['required', 'string', 'max:20'],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_major_specific' => ['nullable', 'boolean'],
            'sort_order' => ['required', 'integer', 'min:1', 'max:999'],
        ]);

        $objective = AssessmentCategory::create([
            'evaluator_role' => $data['evaluator_role'],
            'code' => trim($data['code']),
            'name' => trim($data['name']),
            'description' => ! empty($data['description']) ? trim($data['description']) : null,
            'is_major_specific' => $request->boolean('is_major_specific'),
            'weight' => 0,
            'sort_order' => (int) $data['sort_order'],
            'is_active' => true,
        ]);

        AuditLogService::log(
            'assessment_objective.created',
            "Admin menambah Tujuan Pembelajaran TP {$objective->displayCode()}: {$objective->name} ({$objective->evaluatorLabel()})",
            $objective
        );

        return back()->with('success', "Tujuan Pembelajaran TP {$objective->displayCode()} berhasil ditambahkan.");
    }

    public function update(Request $request, AssessmentCategory $assessmentCategory): RedirectResponse
    {
        $data = $request->validate([
            'evaluator_role' => ['required', 'in:school_supervisor,industry_supervisor'],
            'code' => ['required', 'string', 'max:20'],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_major_specific' => ['nullable', 'boolean'],
            'sort_order' => ['required', 'integer', 'min:1', 'max:999'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $assessmentCategory->update([
            'evaluator_role' => $data['evaluator_role'],
            'code' => trim($data['code']),
            'name' => trim($data['name']),
            'description' => ! empty($data['description']) ? trim($data['description']) : null,
            'is_major_specific' => $request->boolean('is_major_specific'),
            'sort_order' => (int) $data['sort_order'],
            'is_active' => $request->boolean('is_active'),
        ]);

        AuditLogService::log(
            'assessment_objective.updated',
            "Admin memperbarui Tujuan Pembelajaran TP {$assessmentCategory->displayCode()} (#{$assessmentCategory->id})",
            $assessmentCategory
        );

        return back()->with('success', "Tujuan Pembelajaran TP {$assessmentCategory->displayCode()} berhasil diperbarui.");
    }

    public function destroy(AssessmentCategory $assessmentCategory): RedirectResponse
    {
        $label = "TP {$assessmentCategory->displayCode()} ({$assessmentCategory->name})";
        $assessmentCategory->delete();

        AuditLogService::log('assessment_objective.deleted', "Admin menghapus Tujuan Pembelajaran {$label}");

        return back()->with('success', "Tujuan Pembelajaran {$label} dihapus.");
    }

    public function storeIndicator(Request $request, AssessmentCategory $assessmentCategory): RedirectResponse
    {
        $data = $request->validate([
            'major_id' => ['nullable', 'exists:majors,id'],
            'code' => ['nullable', 'string', 'max:20'],
            'name' => ['required', 'string', 'max:255'],
            'sort_order' => ['nullable', 'integer', 'min:1', 'max:999'],
        ]);

        $majorId = ! empty($data['major_id']) ? (int) $data['major_id'] : null;

        $nextOrder = (int) ($data['sort_order'] ?? (
            AssessmentIndicator::where('assessment_category_id', $assessmentCategory->id)
                ->when($majorId !== null, fn ($q) => $q->where('major_id', $majorId), fn ($q) => $q->whereNull('major_id'))
                ->max('sort_order') + 1
        ));

        $code = ! empty($data['code'])
            ? trim($data['code'])
            : ($assessmentCategory->displayCode().'.'.$nextOrder);

        $indicator = AssessmentIndicator::create([
            'assessment_category_id' => $assessmentCategory->id,
            'major_id' => $majorId,
            'code' => $code,
            'name' => trim($data['name']),
            'sort_order' => $nextOrder,
            'is_active' => true,
        ]);

        AuditLogService::log(
            'assessment_indicator.created',
            "Admin menambah indikator {$indicator->code} ({$indicator->name}) pada TP {$assessmentCategory->displayCode()}",
            $indicator
        );

        return back()->with('success', "Indikator {$indicator->code} berhasil ditambahkan.");
    }

    public function updateIndicator(Request $request, AssessmentIndicator $indicator): RedirectResponse
    {
        $data = $request->validate([
            'major_id' => ['nullable', 'exists:majors,id'],
            'code' => ['required', 'string', 'max:20'],
            'name' => ['required', 'string', 'max:255'],
            'sort_order' => ['required', 'integer', 'min:1', 'max:999'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $indicator->update([
            'major_id' => ! empty($data['major_id']) ? (int) $data['major_id'] : null,
            'code' => trim($data['code']),
            'name' => trim($data['name']),
            'sort_order' => (int) $data['sort_order'],
            'is_active' => $request->boolean('is_active'),
        ]);

        AuditLogService::log(
            'assessment_indicator.updated',
            "Admin memperbarui indikator {$indicator->code} (#{$indicator->id})",
            $indicator
        );

        return back()->with('success', "Indikator {$indicator->code} berhasil diperbarui.");
    }

    public function destroyIndicator(AssessmentIndicator $indicator): RedirectResponse
    {
        $label = trim(($indicator->code ? $indicator->code.' ' : '').$indicator->name);
        $indicator->delete();

        AuditLogService::log('assessment_indicator.deleted', "Admin menghapus indikator penilaian {$label}");

        return back()->with('success', "Indikator {$label} dihapus.");
    }
}
