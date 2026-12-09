<?php

namespace App\Http\Controllers\Supervisor;

use App\Http\Controllers\Controller;
use App\Models\InternshipPlacement;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StudentListController extends Controller
{
    public function index(Request $request): View
    {
        $placementIds = $request->user()->supervisedPlacementIds();

        $placements = InternshipPlacement::query()
            ->with([
                'student.studentProfile.schoolClass',
                'student.studentProfile.major',
                'company',
                'period',
                'assessment',
            ])
            ->withCount(['attendances', 'dailyJournals', 'monitorings'])
            ->whereIn('id', $placementIds)
            ->latest()
            ->paginate(15);

        return view('supervisor.students.index', compact('placements'));
    }
}
