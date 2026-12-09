<?php

namespace Database\Seeders;

use App\Models\AssessmentCategory;
use App\Models\AssessmentIndicator;
use App\Models\Major;
use Illuminate\Database\Seeder;

class AssessmentObjectiveSeeder extends Seeder
{
    public function run(): void
    {
        // Hapus kategori lama (tanpa kode TP) yang belum pernah dipakai menilai; sisanya dinonaktifkan
        $usedLegacyIds = \App\Models\AssessmentScore::whereNotNull('assessment_category_id')
            ->distinct()
            ->pluck('assessment_category_id');

        AssessmentCategory::whereNull('code')
            ->when($usedLegacyIds->isNotEmpty(), fn ($q) => $q->whereNotIn('id', $usedLegacyIds))
            ->delete();

        AssessmentCategory::whereNull('code')->update(['is_active' => false]);

        $objectives = [
            [
                'code' => '1',
                'evaluator_role' => 'industry_supervisor',
                'name' => 'Menerapkan soft skills yang dibutuhkan dalam dunia kerja',
                'description' => 'Dinilai oleh Pembimbing Industri berdasarkan sikap kerja, kedisiplinan, K3LH, dan kepatuhan SOP di tempat PKL.',
                'is_major_specific' => false,
                'sort_order' => 1,
                'indicators' => [
                    ['code' => '1.1', 'name' => 'Dapat berkomunikasi dengan baik'],
                    ['code' => '1.2', 'name' => 'Kejujuran'],
                    ['code' => '1.3', 'name' => 'Kedisiplinan'],
                    ['code' => '1.4', 'name' => 'Komitmen, dan tanggung jawab'],
                    ['code' => '1.5', 'name' => 'Memiliki semangat dan etos kerja'],
                    ['code' => '1.6', 'name' => 'Kemandirian dan kerja tim'],
                    ['code' => '1.7', 'name' => 'Kepedulian sosial dan lingkungan'],
                    ['code' => '1.8', 'name' => 'Menerapkan K3LH (Kesehatan, Keselamatan Kerja dan Lingkungan Hidup)'],
                    ['code' => '1.9', 'name' => 'Patuh pada aturan dan SOP di tempat PKL'],
                ],
            ],
            [
                'code' => '2',
                'evaluator_role' => 'industry_supervisor',
                'name' => 'Menerapkan hard skills yang ada pada dunia kerja',
                'description' => 'Dinilai oleh Pembimbing Industri atas kemampuan teknis dan pelaksanaan tugas kerja nyata di DUDI.',
                'is_major_specific' => false,
                'sort_order' => 2,
                'indicators' => [
                    ['code' => '2.1', 'name' => 'Mampu menemukan ide dalam pekerjaan'],
                    ['code' => '2.2', 'name' => 'Mampu mengoperasikan alat di tempat PKL'],
                    ['code' => '2.3', 'name' => 'Dapat melakukan tugas sesuai bidang di tempat PKL'],
                ],
            ],
            [
                'code' => '3',
                'evaluator_role' => 'school_supervisor',
                'name' => 'Pengembangan hard skills sesuai Konsentrasi Keahlian di sekolah',
                'description' => 'Dinilai oleh Guru Pembimbing berdasarkan penguasaan kompetensi kejuruan sesuai Konsentrasi Keahlian siswa.',
                'is_major_specific' => true,
                'sort_order' => 3,
                'indicators' => [
                    // Indikator umum cadangan (fallback bila jurusan belum memiliki indikator khusus)
                    ['code' => '3.1', 'name' => 'Menerapkan kompetensi teknis dasar sesuai Konsentrasi Keahlian'],
                    ['code' => '3.2', 'name' => 'Menyelesaikan proyek atau tugas kejuruan sesuai standar kerja'],
                    ['code' => '3.3', 'name' => 'Mendokumentasikan dan mempresentasikan hasil kerja PKL'],
                ],
                'major_indicators' => [
                    'RPL' => [
                        ['code' => '3.1', 'name' => 'Menganalisis kebutuhan sistem dan alur bisnis aplikasi'],
                        ['code' => '3.2', 'name' => 'Merancang basis data dan struktur tabel secara efisien'],
                        ['code' => '3.3', 'name' => 'Mengembangkan antarmuka pengguna (UI/UX) yang responsif'],
                        ['code' => '3.4', 'name' => 'Menerapkan pemrograman backend dan integrasi API'],
                        ['code' => '3.5', 'name' => 'Melakukan pengujian (testing), debugging, dan dokumentasi kode'],
                    ],
                    'TKJ' => [
                        ['code' => '3.1', 'name' => 'Melakukan instalasi dan konfigurasi perangkat jaringan (LAN/WLAN)'],
                        ['code' => '3.2', 'name' => 'Mengelola administrasi sistem dan layanan server'],
                        ['code' => '3.3', 'name' => 'Menerapkan keamanan jaringan dan pemeliharaan perangkat'],
                        ['code' => '3.4', 'name' => 'Melakukan troubleshooting koneksi dan infrastruktur jaringan'],
                    ],
                    'AKL' => [
                        ['code' => '3.1', 'name' => 'Mengelola pencatatan transaksi dan dokumen bukti keuangan'],
                        ['code' => '3.2', 'name' => 'Menyusun jurnal umum, buku besar, dan neraca saldo'],
                        ['code' => '3.3', 'name' => 'Mengoperasikan aplikasi komputer akuntansi dan spreadsheet'],
                        ['code' => '3.4', 'name' => 'Menyusun laporan keuangan secara akurat dan rapi'],
                    ],
                ],
            ],
            [
                'code' => '4',
                'evaluator_role' => 'school_supervisor',
                'name' => 'Penyiapan Kemandirian Kewirausahaan',
                'description' => 'Dinilai oleh Guru Pembimbing atas kesiapan analisis usaha dan perencanaan kemandirian wirausaha.',
                'is_major_specific' => false,
                'sort_order' => 4,
                'indicators' => [
                    ['code' => '4.1', 'name' => 'Mampu menganalisa SWOT tempat PKL'],
                    ['code' => '4.2', 'name' => 'Mampu membuat rencana usaha mandiri'],
                    ['code' => '4.3', 'name' => 'Mampu menganalisa SWOT usaha yang akan dibuat'],
                ],
            ],
        ];

        $majorsByCode = Major::all()->keyBy('code');

        foreach ($objectives as $objData) {
            $objective = AssessmentCategory::updateOrCreate(
                ['code' => $objData['code'], 'evaluator_role' => $objData['evaluator_role']],
                [
                    'name' => $objData['name'],
                    'description' => $objData['description'],
                    'is_major_specific' => $objData['is_major_specific'],
                    'weight' => 0,
                    'sort_order' => $objData['sort_order'],
                    'is_active' => true,
                ]
            );

            foreach ($objData['indicators'] as $idx => $ind) {
                AssessmentIndicator::firstOrCreate(
                    [
                        'assessment_category_id' => $objective->id,
                        'major_id' => null,
                        'code' => $ind['code'],
                    ],
                    [
                        'name' => $ind['name'],
                        'sort_order' => $idx + 1,
                        'is_active' => true,
                    ]
                );
            }

            if (! empty($objData['major_indicators'])) {
                foreach ($objData['major_indicators'] as $majorCode => $indList) {
                    $major = $majorsByCode->get($majorCode);
                    if (! $major) {
                        continue;
                    }

                    foreach ($indList as $idx => $ind) {
                        AssessmentIndicator::firstOrCreate(
                            [
                                'assessment_category_id' => $objective->id,
                                'major_id' => $major->id,
                                'code' => $ind['code'],
                            ],
                            [
                                'name' => $ind['name'],
                                'sort_order' => $idx + 1,
                                'is_active' => true,
                            ]
                        );
                    }
                }
            }
        }
    }
}
