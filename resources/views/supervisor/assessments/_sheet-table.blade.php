<div class="overflow-x-auto rounded-xl border border-slate-200">
    <table class="w-full border-collapse text-left text-xs sm:text-sm">
        <thead class="bg-slate-100 text-slate-700">
            <tr>
                <th class="w-12 border-b border-r border-slate-200 px-3 py-2.5 text-center font-bold">No.</th>
                <th class="border-b border-r border-slate-200 px-3 py-2.5 font-bold">Tujuan Pembelajaran / Indikator</th>
                <th class="w-24 border-b border-r border-slate-200 px-3 py-2.5 text-center font-bold">Nilai</th>
                <th class="w-60 border-b border-slate-200 px-3 py-2.5 font-bold">Keterangan</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-200 bg-white">
            @foreach($blocks as $block)
                @php $rowspan = max(1, count($block['indicators'])) + 1; @endphp
                <tr class="bg-slate-50 font-bold text-slate-900">
                    <td class="border-r border-slate-200 px-3 py-2 text-center">{{ $block['code'] }}</td>
                    <td class="border-r border-slate-200 px-3 py-2">
                        {{ $block['name'] }}
                        <span class="ml-1.5 rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $block['evaluator_role'] === 'industry_supervisor' ? 'bg-emerald-100 text-emerald-700' : 'bg-indigo-100 text-indigo-700' }}">
                            {{ $block['evaluator_role'] === 'industry_supervisor' ? 'Industri' : 'Guru' }}
                        </span>
                    </td>
                    <td class="border-r border-slate-200 px-3 py-2 text-center font-bold text-brand tabular-nums">
                        {{ $block['average_score'] !== null ? number_format($block['average_score'], 2) : '-' }}
                    </td>
                    <td rowspan="{{ $rowspan }}" class="align-top px-3 py-2.5 text-xs font-normal text-slate-600 whitespace-pre-line">
                        {{ $block['remarks'] ?: '-' }}
                    </td>
                </tr>
                @forelse($block['indicators'] as $ind)
                    <tr>
                        <td class="border-r border-slate-200 px-3 py-2 text-center font-mono text-xs text-slate-500">{{ $ind['code'] }}</td>
                        <td class="border-r border-slate-200 px-3 py-2 text-slate-700">{{ $ind['name'] }}</td>
                        <td class="border-r border-slate-200 px-3 py-2 text-center font-semibold text-slate-900 tabular-nums">
                            {{ $ind['score'] !== null ? number_format($ind['score'], 2) : '-' }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td class="border-r border-slate-200 px-3 py-2 text-center text-slate-400">-</td>
                        <td class="border-r border-slate-200 px-3 py-2 italic text-slate-400">Belum ada indikator</td>
                        <td class="border-r border-slate-200 px-3 py-2 text-center text-slate-400">-</td>
                    </tr>
                @endforelse
            @endforeach

            @if($showIndustryNotes ?? true)
                <tr class="bg-slate-50/40">
                    <td colspan="2" class="border-r border-slate-200 px-3 py-2.5">
                        <div class="text-xs font-bold text-slate-700">Catatan Pembimbing Industri</div>
                        <div class="mt-1 text-xs text-slate-600 whitespace-pre-line">{{ $assessment->industry_notes ?: '-' }}</div>
                    </td>
                    <td class="border-r border-slate-200 px-3 py-2.5 text-center text-xs font-bold text-slate-700 tabular-nums">
                        {{ $assessment->industry_score_total !== null ? number_format($assessment->industry_score_total, 2) : '-' }}
                    </td>
                    <td class="px-3 py-2.5 text-[11px] text-slate-500">Rata-rata TP 1–2</td>
                </tr>
            @endif
            @if($showSchoolNotes ?? true)
                <tr class="bg-slate-50/40">
                    <td colspan="2" class="border-r border-slate-200 px-3 py-2.5">
                        <div class="text-xs font-bold text-slate-700">Catatan Guru Pembimbing</div>
                        <div class="mt-1 text-xs text-slate-600 whitespace-pre-line">{{ $assessment->school_notes ?: '-' }}</div>
                    </td>
                    <td class="border-r border-slate-200 px-3 py-2.5 text-center text-xs font-bold text-slate-700 tabular-nums">
                        {{ $assessment->school_score_total !== null ? number_format($assessment->school_score_total, 2) : '-' }}
                    </td>
                    <td class="px-3 py-2.5 text-[11px] text-slate-500">Rata-rata TP 3–4</td>
                </tr>
            @endif
        </tbody>
    </table>
</div>
