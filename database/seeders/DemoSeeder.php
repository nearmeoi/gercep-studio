<?php

namespace Database\Seeders;

use App\Models\Client;
use App\Models\FinanceCategory;
use App\Models\FinanceEntry;
use App\Models\FollowUp;
use App\Models\Milestone;
use App\Models\Project;
use App\Models\Revision;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['employee_code' => 'SUP-001'],
            [
                'name' => 'Raka Pratama',
                'email' => 'superadmin@gercep.id',
                'role' => User::ROLE_SUPERADMIN,
                'password' => 'password',
                'is_active' => true,
                'tutorial_completed_at' => null,
                'tutorial_step' => null,
            ]
        );

        $director = User::updateOrCreate(
            ['employee_code' => 'DIR-001'],
            [
                'name' => 'Rizky Pratama',
                'email' => 'director@gercep.id',
                'role' => User::ROLE_DIRECTOR,
                'password' => 'password',
                'is_active' => true,
                'tutorial_completed_at' => null,
                'tutorial_step' => null,
            ]
        );

        $staffOne = User::updateOrCreate(
            ['employee_code' => 'KRY-001'],
            [
                'name' => 'Salsabila Putri',
                'email' => 'salsabila@gercep.id',
                'role' => User::ROLE_STAFF,
                'password' => 'password',
                'is_active' => true,
                'tutorial_completed_at' => null,
                'tutorial_step' => null,
            ]
        );

        $staffTwo = User::updateOrCreate(
            ['employee_code' => 'KRY-002'],
            [
                'name' => 'Bagas Nugroho',
                'email' => 'bagas@gercep.id',
                'role' => User::ROLE_STAFF,
                'password' => 'password',
                'is_active' => true,
                'tutorial_completed_at' => null,
                'tutorial_step' => null,
            ]
        );

        $nadia = Client::updateOrCreate(
            ['email' => 'nadia@kopinusa.id'],
            [
                'name' => 'Nadia Kusuma',
                'company' => 'Kopi Nusa',
                'whatsapp' => '+62 812-3456-7890',
                'needs_notes' => 'Membutuhkan website company profile untuk memperkenalkan brand kopi lokal, katalog menu, dan integrasi pemesanan via WhatsApp. Ingin tampilan hangat dan mudah diperbarui sendiri.',
                'prospective_project_name' => 'Website Company Profile Kopi Nusa',
                'prospective_project_description' => 'Website profil brand Kopi Nusa dengan katalog menu, cerita brand, dan integrasi pemesanan WhatsApp.',
                'source' => Client::SOURCE_REFERRAL,
                'status' => Client::STATUS_DEAL,
                'referred_by' => 'Andra Wijaya',
                'commission_eligible_to' => 'Andra Wijaya',
                'commission_rate' => 10,
                'commission_status' => Client::COMMISSION_BELUM,
                'project_value' => 45000000,
                'next_follow_up_date' => today()->addDays(5),
                'created_by' => $director->id,
            ]
        );

        $fajar = Client::updateOrCreate(
            ['email' => 'fajar@sinarabadi.co.id'],
            [
                'name' => 'Fajar Ramadhan',
                'company' => 'PT Sinar Abadi',
                'whatsapp' => '+62 813-9988-7766',
                'needs_notes' => 'Sedang membandingkan vendor untuk sistem kasir dan pencatatan stok sederhana. Butuh estimasi biaya dan jadwal implementasi.',
                'source' => Client::SOURCE_DIRECT,
                'status' => Client::STATUS_NEGOSIASI,
                'next_follow_up_date' => today()->subDays(2),
                'created_by' => $staffOne->id,
            ]
        );

        $intan = Client::updateOrCreate(
            ['email' => 'intan@cahayailmu.sch.id'],
            [
                'name' => 'Intan Permata',
                'company' => 'Yayasan Cahaya Ilmu',
                'whatsapp' => '+62 857-1122-3344',
                'needs_notes' => 'Lead baru dari Instagram. Ingin website sekolah untuk PPDB online, profil guru, dan galeri kegiatan. Masih tahap awal, perlu dijadwalkan discovery call.',
                'source' => Client::SOURCE_DIRECT,
                'status' => Client::STATUS_BARU,
                'next_follow_up_date' => today()->addDay(),
                'created_by' => $staffTwo->id,
            ]
        );

        foreach ([$nadia, $fajar, $intan] as $client) {
            $client->followUps()->delete();
        }

        $this->addFollowUp($nadia, $director, today()->subDays(14), 'Konsultasi awal via Zoom. Nadia menjelaskan kebutuhan website company profile dan referensi visual yang disukai.', today()->subDays(10), Client::STATUS_DIHUBUNGI);
        $this->addFollowUp($nadia, $director, today()->subDays(10), 'Proposal dan estimasi biaya dikirim. Klien meminta rincian ruang lingkup dan opsi konten.', today()->subDays(4), Client::STATUS_NEGOSIASI);
        $this->addFollowUp($nadia, $director, today()->subDays(4), 'Deal disetujui. Nilai proyek Rp45.000.000. Komisi referral 10% untuk Andra Wijaya dicatat sebagai belum dibayar.', today()->addDays(5), Client::STATUS_DEAL);

        $this->addFollowUp($fajar, $staffOne, today()->subDays(13), 'Meeting kebutuhan awal. Fajar meminta perbandingan fitur kasir dan laporan stok.', today()->subDays(8), Client::STATUS_DIHUBUNGI);
        $this->addFollowUp($fajar, $staffOne, today()->subDays(8), 'Demo singkat dilakukan. Klien masih membandingkan dua vendor dan menunggu approval internal.', today()->subDays(2), Client::STATUS_NEGOSIASI);

        $this->addFollowUp($intan, $staffTwo, today()->subDay(), 'Lead masuk dari Instagram. Dijadwalkan discovery call untuk memetakan kebutuhan PPDB dan profil sekolah.', today()->addDay(), Client::STATUS_BARU);

        $website = Project::updateOrCreate(
            ['client_id' => $nadia->id, 'name' => 'Website Kopi Nusa'],
            [
                'description' => 'Website company profile untuk Kopi Nusa dengan katalog menu, cerita brand, dan pemesanan via WhatsApp.',
                'goal' => 'Meningkatkan kredibilitas brand dan memudahkan pelanggan menemukan menu serta memesan langsung dari website.',
                'in_scope' => "Desain 5 halaman utama\nKatalog menu yang bisa diperbarui admin\nForm kontak dan integrasi WhatsApp\nSEO dasar dan analitik\nPelatihan admin 1 sesi",
                'out_of_scope' => 'Aplikasi mobile native, sistem pembayaran online, dan fotografi produk tidak termasuk dalam proyek ini.',
                'start_date' => today()->subDays(21),
                'deadline' => today()->addDays(30),
                'status' => Project::STATUS_BERJALAN,
                'manager_id' => $director->id,
                'nilai_kontrak' => 45000000,
                'finance_notes' => 'Termin 1 dan 2 sudah masuk. Sisa pelunasan menunggu serah terima.',
                'public_enabled' => true,
                'created_by' => $director->id,
            ]
        );

        if (! $website->public_token) {
            $website->public_token = Project::newPublicToken();
        }
        $website->public_enabled = true;
        $website->save();

        $branding = Project::updateOrCreate(
            ['client_id' => $nadia->id, 'name' => 'Identitas Visual Kopi Nusa'],
            [
                'description' => 'Proyek identitas visual untuk kebutuhan pembukaan cabang kedua Kopi Nusa.',
                'goal' => 'Menciptakan sistem visual yang konsisten dan siap dipakai untuk kemasan, signage, dan media sosial.',
                'in_scope' => "Logo dan varian lockup\nPalet warna dan tipografi\nPanduan brand ringkas\nTemplate media sosial",
                'out_of_scope' => 'Produksi kemasan fisik dan cetak massal tidak termasuk.',
                'start_date' => today()->subDays(75),
                'deadline' => today()->subDays(20),
                'status' => Project::STATUS_SELESAI,
                'manager_id' => $director->id,
                'nilai_kontrak' => 16000000,
                'finance_notes' => 'Proyek selesai dan sudah dibayar penuh. Cadangan garansi disisihkan untuk revisi pasca serah terima.',
                'public_enabled' => true,
                'created_by' => $director->id,
            ]
        );

        if (! $branding->public_token) {
            $branding->public_token = Project::newPublicToken();
        }
        $branding->public_enabled = true;
        $branding->save();

        $website->revisions()->delete();
        $website->tasks()->delete();
        $website->milestones()->delete();
        $branding->tasks()->delete();
        $branding->milestones()->delete();

        $lastWeek = today()->subWeek()->startOfWeek()->addDay();

        $this->addTask($website, 'analisis', 'Wawancara kebutuhan & tujuan bisnis', $staffOne, Task::STATUS_DONE, today()->subDays(20), $lastWeek);
        $this->addTask($website, 'analisis', 'Susun user journey & sitemap', $staffOne, Task::STATUS_DONE, today()->subDays(16), now());
        $this->addTask($website, 'analisis', 'Dokumen kebutuhan fungsional', $staffOne, Task::STATUS_DONE, today()->subDays(14), now());

        $this->addTask($website, 'desain', 'Wireframe halaman utama', $staffTwo, Task::STATUS_DONE, today()->subDays(10), now());
        $this->addTask($website, 'desain', 'Desain UI hi-fi (5 halaman)', $staffTwo, Task::STATUS_BERJALAN, today()->addDays(3));
        $this->addTask($website, 'desain', 'Review & revisi desain', $director, Task::STATUS_BELUM, today()->addDays(7));

        $this->addTask($website, 'development', 'Setup Laravel & struktur database', $staffTwo, Task::STATUS_DONE, today()->subDays(12), $lastWeek);
        $this->addTask($website, 'development', 'Implementasi halaman publik', $staffTwo, Task::STATUS_BERJALAN, today()->addDays(5));
        $this->addTask($website, 'development', 'Integrasi WhatsApp checkout', $staffOne, Task::STATUS_TERHAMBAT, today()->addDays(5));
        $this->addTask($website, 'development', 'Dashboard admin konten', $staffTwo, Task::STATUS_BELUM, today()->addDays(12));

        $this->addTask($website, 'pengujian', 'UAT internal', $staffOne, Task::STATUS_BELUM, today()->addDays(18));
        $this->addTask($website, 'pengujian', 'Perbaikan hasil UAT', $staffTwo, Task::STATUS_BELUM, today()->addDays(22));

        $this->addTask($website, 'deployment', 'Konfigurasi hosting & domain', $staffTwo, Task::STATUS_BELUM, today()->addDays(25));
        $this->addTask($website, 'deployment', 'Serah terima & pelatihan', $director, Task::STATUS_BELUM, today()->addDays(30));

        $this->addMilestone($website, 'Kickoff & riset', today()->subDays(21), true);
        $this->addMilestone($website, 'Desain disetujui', today()->addDays(7), false);
        $this->addMilestone($website, 'Website live', today()->addDays(30), false);

        $designTask = $website->tasks()->where('title', 'Desain UI hi-fi (5 halaman)')->first();
        $whatsappTask = $website->tasks()->where('title', 'Integrasi WhatsApp checkout')->first();

        $website->revisions()->create([
            'number' => 1,
            'title' => 'Tambahkan galeri foto menu',
            'description' => 'Klien ingin halaman menu menampilkan galeri foto produk per kategori agar pelanggan lebih mudah melihat pilihan menu sebelum memesan.',
            'phase' => 'desain',
            'task_id' => $designTask?->id,
            'status' => Revision::STATUS_SELESAI,
            'submitted_at' => today()->subDays(6),
            'response_note' => 'Galeri foto menu sudah ditambahkan pada halaman katalog dan siap ditinjau klien.',
            'responded_by' => $director->id,
            'responded_at' => today()->subDays(4),
        ]);

        $website->revisions()->create([
            'number' => 2,
            'title' => 'Perjelas alur pemesanan WhatsApp',
            'description' => 'Mohon tambahkan langkah-langkah pemesanan yang jelas sebelum tombol WhatsApp, termasuk pilihan jumlah dan catatan pesanan.',
            'phase' => 'development',
            'task_id' => $whatsappTask?->id,
            'status' => Revision::STATUS_DIPROSES,
            'submitted_at' => today()->subDays(2),
            'response_note' => 'Tim development sedang menyesuaikan alur pemesanan dan akan memperbarui status setelah revisi diterapkan.',
            'responded_by' => $director->id,
            'responded_at' => today()->subDay(),
        ]);

        $this->addTask($branding, 'analisis', 'Riset kompetitor & moodboard', $staffOne, Task::STATUS_DONE, today()->subDays(70), today()->subDays(70));
        $this->addTask($branding, 'analisis', 'Brief identitas visual', $director, Task::STATUS_DONE, today()->subDays(65), today()->subDays(65));
        $this->addTask($branding, 'desain', 'Eksplorasi logo', $staffTwo, Task::STATUS_DONE, today()->subDays(55), today()->subDays(55));
        $this->addTask($branding, 'desain', 'Sistem warna & tipografi', $staffTwo, Task::STATUS_DONE, today()->subDays(50), today()->subDays(50));
        $this->addTask($branding, 'desain', 'Panduan brand', $staffTwo, Task::STATUS_DONE, today()->subDays(40), today()->subDays(40));
        $this->addTask($branding, 'development', 'Aset digital & template', $staffOne, Task::STATUS_DONE, today()->subDays(35), today()->subDays(35));
        $this->addTask($branding, 'pengujian', 'Review klien final', $director, Task::STATUS_DONE, today()->subDays(30), today()->subDays(30));
        $this->addTask($branding, 'deployment', 'Serah terima paket brand', $director, Task::STATUS_DONE, today()->subDays(25), today()->subDays(25));

        $this->addMilestone($branding, 'Konsep disetujui', today()->subDays(55), true);
        $this->addMilestone($branding, 'Paket brand final', today()->subDays(25), true);

        $website->syncProgress();
        $branding->syncProgress();

        $website->members()->syncWithoutDetaching([
            $staffOne->id => ['project_role' => 'Analis & QA'],
            $staffTwo->id => ['project_role' => 'Desainer & Developer'],
        ]);
        $branding->members()->syncWithoutDetaching([
            $staffOne->id => ['project_role' => 'Analis konten'],
        ]);

        $this->seedFinance($website, $branding, $director, $staffOne, $staffTwo);

        if ($this->command) {
            $this->command->newLine();
            $this->command->info('Data demo Gercep berhasil dibuat.');
            $this->command->table(
                ['Kode', 'Nama', 'Role', 'Password'],
                [
                    ['DIR-001', $director->name, 'Direktur/Admin', 'password'],
                    ['KRY-001', $staffOne->name, 'Staff', 'password'],
                    ['KRY-002', $staffTwo->name, 'Staff', 'password'],
                ]
            );
            $this->command->line('Public demo (Website Kopi Nusa): '.$website->public_url);
            $this->command->line('Public demo (Identitas Visual): '.$branding->public_url);
        }
    }

    private function seedFinance(Project $website, Project $branding, User $director, User $staffOne, User $staffTwo): void
    {
        $categoryIds = FinanceCategory::query()->pluck('id', 'name')->all();

        $categoryId = function (string $name, string $kind) use (&$categoryIds): int {
            if (! isset($categoryIds[$name])) {
                $categoryIds[$name] = FinanceCategory::create([
                    'name' => $name,
                    'kind' => $kind,
                ])->id;
            }

            return (int) $categoryIds[$name];
        };

        FinanceEntry::query()
            ->whereIn('project_id', [$website->id, $branding->id])
            ->delete();

        FinanceEntry::query()
            ->whereNull('project_id')
            ->whereIn('label', ['Langganan tools studio', 'Pendapatan maintenance'])
            ->delete();

        $entries = [
            [$website, 'masuk', 'Pembayaran Klien', 'Termin 1 — DP 50%', 22500000, today()->subDays(18), null, null],
            [$website, 'masuk', 'Pembayaran Klien', 'Termin 2 — pelunasan desain', 11250000, today()->subDays(6), null, null],
            [$website, 'keluar', 'Gaji Tim', 'Gaji Salsabila — analisis & QA', 4500000, today()->subDays(10), $staffOne, null],
            [$website, 'keluar', 'Gaji Tim', 'Gaji Bagas — desain & development', 5000000, today()->subDays(8), $staffTwo, null],
            [$website, 'keluar', 'Hosting & Domain', 'Hosting dan domain satu tahun', 3500000, today()->subDays(5), null, null],
            [$website, 'keluar', 'Operasional', 'Kebutuhan operasional proyek', 2000000, today()->subDays(3), null, null],
            [$website, 'alokasi', 'Cadangan Garansi', 'Cadangan garansi 5%', 2250000, today()->subDays(2), null, 5],
            [$website, 'alokasi', 'Cadangan Pajak', 'Cadangan pajak 2%', 900000, today()->subDay(), null, 2],
            [$branding, 'masuk', 'Pembayaran Klien', 'Pelunasan proyek identitas visual', 16000000, today()->subDays(28), null, null],
            [$branding, 'keluar', 'Gaji Tim', 'Gaji Bagas — desain identitas', 3000000, today()->subDays(30), $staffTwo, null],
            [$branding, 'keluar', 'Lainnya', 'Cetak panduan brand', 850000, today()->subDays(26), null, null],
            [$branding, 'alokasi', 'Cadangan Garansi', 'Cadangan garansi 3%', 480000, today()->subDays(25), null, 3],
            [null, 'masuk', 'Pemasukan Lain', 'Pendapatan maintenance', 1200000, today()->subDays(2), null, null],
            [null, 'keluar', 'Operasional', 'Langganan tools studio', 750000, today()->subDays(4), null, null],
        ];

        foreach ($entries as [$project, $type, $category, $label, $nominal, $date, $user, $percentage]) {
            FinanceEntry::create([
                'project_id' => $project?->id,
                'finance_category_id' => $categoryId($category, $type),
                'type' => $type,
                'label' => $label,
                'nominal' => $nominal,
                'entry_date' => $date,
                'user_id' => $user?->id,
                'percentage' => $percentage,
                'created_by' => $director->id,
                'updated_by' => $director->id,
            ]);
        }
    }

    private function addFollowUp(Client $client, User $user, Carbon $date, string $note, ?Carbon $next, string $status): void
    {
        FollowUp::create([
            'client_id' => $client->id,
            'user_id' => $user->id,
            'follow_up_date' => $date,
            'note' => $note,
            'next_follow_up_date' => $next,
            'status' => $status,
        ]);
    }

    private function addTask(
        Project $project,
        string $phase,
        string $title,
        User $assignee,
        string $status,
        ?Carbon $dueDate = null,
        ?Carbon $completedAt = null,
    ): Task {
        $task = $project->tasks()->create([
            'title' => $title,
            'phase' => $phase,
            'assignee_id' => $assignee->id,
            'status' => $status,
            'due_date' => $dueDate,
            'sort_order' => ($project->tasks()->max('sort_order') ?? 0) + 1,
        ]);

        if ($completedAt && $status === Task::STATUS_DONE) {
            $task->completed_at = $completedAt;
            $task->save();
        }

        return $task;
    }

    private function addMilestone(Project $project, string $title, ?Carbon $dueDate, bool $completed): Milestone
    {
        $milestone = $project->milestones()->create([
            'title' => $title,
            'due_date' => $dueDate,
            'is_completed' => $completed,
            'sort_order' => ($project->milestones()->max('sort_order') ?? 0) + 1,
        ]);

        if ($completed && $dueDate) {
            $milestone->completed_at = $dueDate;
            $milestone->save();
        }

        return $milestone;
    }
}
