<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MonitoringQuestion;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MonitoringQuestionController extends Controller
{
    public function index(): View
    {
        return view('admin.monitoring-questions.index', [
            'questions' => MonitoringQuestion::orderBy('sort_order')->orderBy('id')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'question_text' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:999'],
        ]);

        $q = MonitoringQuestion::create($data + ['is_active' => true]);
        AuditLogService::log('monitoring_question.created', "Admin menambah pertanyaan monitoring: {$q->question_text}", $q);

        return back()->with('success', 'Pertanyaan monitoring berhasil ditambahkan.');
    }

    public function update(Request $request, MonitoringQuestion $monitoringQuestion): RedirectResponse
    {
        $data = $request->validate([
            'question_text' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:999'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $monitoringQuestion->update([
            'question_text' => $data['question_text'],
            'description' => $data['description'] ?? null,
            'sort_order' => $data['sort_order'],
            'is_active' => $request->boolean('is_active'),
        ]);

        AuditLogService::log('monitoring_question.updated', "Admin memperbarui pertanyaan monitoring #{$monitoringQuestion->id}", $monitoringQuestion);

        return back()->with('success', 'Pertanyaan monitoring berhasil diperbarui. Riwayat monitoring lama tetap terjaga melalui snapshot.');
    }
}
