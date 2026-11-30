<?php

namespace App\Services;

use App\Models\AppNotification;
use App\Models\Report;
use App\Models\ReportPhoto;
use App\Models\StatusLog;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ReportService
{
    /**
     * Create a new report with optional initial photos and notify active staff.
     *
     * @param  array<string, mixed>  $data
     * @param  array<int, UploadedFile>  $photos
     */
    public function createReport(User $student, array $data, array $photos = []): Report
    {
        return DB::transaction(function () use ($student, $data, $photos) {
            $report = new Report([
                'location_id' => $data['location_id'],
                'category_id' => $data['category_id'],
                'deskripsi' => $data['deskripsi'],
                'prioritas_usulan' => $data['prioritas_usulan'],
            ]);
            $report->user_id = $student->id;
            $report->status = Report::STATUS_BARU;
            $report->reopen_count = 0;
            $report->save();

            $this->storePhotos($report, $student, $photos, ReportPhoto::TYPE_AWAL);

            StatusLog::create([
                'report_id' => $report->id,
                'dari_status' => null,
                'ke_status' => Report::STATUS_BARU,
                'catatan' => 'Laporan dibuat oleh pelapor.',
                'aktor_id' => $student->id,
            ]);

            $staffIds = User::where('peran', User::ROLE_STAF)
                ->where('aktif', true)
                ->pluck('id');

            foreach ($staffIds as $staffId) {
                $this->notify($staffId, $report->id, "Laporan baru #{$report->id} menunggu verifikasi.");
            }

            return $report;
        });
    }

    /**
     * Assign or reassign technician and set priority inside a transaction.
     * Preserves ditugaskan_at when changing technician on an already assigned/in-progress report.
     */
    public function assignReport(Report $report, User $staff, string $priority, int $technicianId, ?string $note = null): Report
    {
        return DB::transaction(function () use ($report, $staff, $priority, $technicianId, $note) {
            $fresh = Report::query()->whereKey($report->id)->lockForUpdate()->firstOrFail();

            if (! in_array($fresh->status, Report::OPEN_STATUSES, true)) {
                throw ValidationException::withMessages([
                    'status' => 'Laporan ini tidak dapat ditugaskan karena statusnya sudah berubah.',
                ]);
            }

            $technician = User::whereKey($technicianId)
                ->where('peran', User::ROLE_TEKNISI)
                ->where('aktif', true)
                ->firstOrFail();

            $fromStatus = $fresh->status;
            $isInitialAssignment = $fromStatus === Report::STATUS_BARU;

            $fresh->prioritas = $priority;
            $fresh->teknisi_id = $technician->id;

            if ($isInitialAssignment) {
                $fresh->status = Report::STATUS_DITUGASKAN;
                $fresh->ditugaskan_at = now();
            }

            $fresh->save();

            $logNote = $isInitialAssignment
                ? "Ditugaskan kepada {$technician->nama} (prioritas {$priority})."
                : "Teknisi diganti menjadi {$technician->nama} (prioritas {$priority}).";

            if ($note) {
                $logNote .= " Catatan: {$note}";
            }

            StatusLog::create([
                'report_id' => $fresh->id,
                'dari_status' => $fromStatus,
                'ke_status' => $fresh->status,
                'catatan' => $logNote,
                'aktor_id' => $staff->id,
            ]);

            $this->notify($technician->id, $fresh->id, "Anda ditugaskan untuk menangani laporan #{$fresh->id}.");
            $this->notify($fresh->user_id, $fresh->id, "Laporan #{$fresh->id} telah ditugaskan kepada {$technician->nama}.");

            return $fresh;
        });
    }

    /**
     * Reject a Baru report with mandatory reason.
     */
    public function rejectReport(Report $report, User $staff, string $reason): Report
    {
        return DB::transaction(function () use ($report, $staff, $reason) {
            $fresh = Report::query()->whereKey($report->id)->lockForUpdate()->firstOrFail();

            if ($fresh->status !== Report::STATUS_BARU) {
                throw ValidationException::withMessages([
                    'status' => 'Hanya laporan berstatus Baru yang dapat ditolak.',
                ]);
            }

            $fresh->status = Report::STATUS_DITOLAK;
            $fresh->alasan_ditolak = $reason;
            $fresh->save();

            StatusLog::create([
                'report_id' => $fresh->id,
                'dari_status' => Report::STATUS_BARU,
                'ke_status' => Report::STATUS_DITOLAK,
                'catatan' => $reason,
                'aktor_id' => $staff->id,
            ]);

            $this->notify($fresh->user_id, $fresh->id, "Laporan #{$fresh->id} ditolak: {$reason}");

            return $fresh;
        });
    }

    /**
     * Transition Ditugaskan -> Diproses by the assigned technician.
     */
    public function startProcessing(Report $report, User $technician): Report
    {
        return DB::transaction(function () use ($report, $technician) {
            $fresh = Report::query()->whereKey($report->id)->lockForUpdate()->firstOrFail();

            if ($fresh->status !== Report::STATUS_DITUGASKAN || $fresh->teknisi_id !== $technician->id) {
                throw ValidationException::withMessages([
                    'status' => 'Laporan tidak dalam status Ditugaskan untuk Anda.',
                ]);
            }

            $fresh->status = Report::STATUS_DIPROSES;
            $fresh->save();

            StatusLog::create([
                'report_id' => $fresh->id,
                'dari_status' => Report::STATUS_DITUGASKAN,
                'ke_status' => Report::STATUS_DIPROSES,
                'catatan' => 'Teknisi mulai mengerjakan perbaikan.',
                'aktor_id' => $technician->id,
            ]);

            $this->notify($fresh->user_id, $fresh->id, "Laporan #{$fresh->id} sedang diproses oleh teknisi.");

            return $fresh;
        });
    }

    /**
     * Transition Diproses -> Selesai with mandatory note and proof photos.
     *
     * @param  array<int, UploadedFile>  $photos
     */
    public function completeReport(Report $report, User $technician, string $note, array $photos): Report
    {
        return DB::transaction(function () use ($report, $technician, $note, $photos) {
            $fresh = Report::query()->whereKey($report->id)->lockForUpdate()->firstOrFail();

            if ($fresh->status !== Report::STATUS_DIPROSES || $fresh->teknisi_id !== $technician->id) {
                throw ValidationException::withMessages([
                    'status' => 'Laporan harus berstatus Diproses oleh Anda sebelum diselesaikan.',
                ]);
            }

            $this->storePhotos($fresh, $technician, $photos, ReportPhoto::TYPE_BUKTI);

            $fresh->status = Report::STATUS_SELESAI;
            $fresh->selesai_at = now();
            $fresh->save();

            StatusLog::create([
                'report_id' => $fresh->id,
                'dari_status' => Report::STATUS_DIPROSES,
                'ke_status' => Report::STATUS_SELESAI,
                'catatan' => $note,
                'aktor_id' => $technician->id,
            ]);

            $this->notify($fresh->user_id, $fresh->id, "Laporan #{$fresh->id} telah selesai dikerjakan. Silakan periksa dan beri rating.");

            return $fresh;
        });
    }

    /**
     * Reopen a Selesai report within 3 days and max 2 times.
     */
    public function reopenReport(Report $report, User $student, ?string $note = null): Report
    {
        return DB::transaction(function () use ($report, $student, $note) {
            $fresh = Report::query()->whereKey($report->id)->lockForUpdate()->firstOrFail();

            if ($fresh->status !== Report::STATUS_SELESAI || $fresh->user_id !== $student->id) {
                throw ValidationException::withMessages([
                    'reopen' => 'Laporan ini tidak dapat dibuka ulang.',
                ]);
            }

            if ($fresh->reopen_count >= 2) {
                throw ValidationException::withMessages([
                    'reopen' => 'Batas maksimal buka ulang (2 kali) telah tercapai. Silakan buat laporan baru.',
                ]);
            }

            if ($fresh->selesai_at === null || $fresh->selesai_at->copy()->addDays(3)->lt(now())) {
                throw ValidationException::withMessages([
                    'reopen' => 'Batas waktu buka ulang (3 hari setelah selesai) telah berakhir. Silakan buat laporan baru.',
                ]);
            }

            $fresh->status = Report::STATUS_DITUGASKAN;
            $fresh->reopen_count = $fresh->reopen_count + 1;
            $fresh->ditugaskan_at = now();
            $fresh->selesai_at = null;
            $fresh->save();

            StatusLog::create([
                'report_id' => $fresh->id,
                'dari_status' => Report::STATUS_SELESAI,
                'ke_status' => Report::STATUS_DITUGASKAN,
                'catatan' => $note ? "Dibuka ulang oleh pelapor: {$note}" : 'Dibuka ulang oleh pelapor.',
                'aktor_id' => $student->id,
            ]);

            $staffIds = User::where('peran', User::ROLE_STAF)->where('aktif', true)->pluck('id');
            foreach ($staffIds as $staffId) {
                $this->notify($staffId, $fresh->id, "Laporan #{$fresh->id} dibuka ulang oleh pelapor.");
            }

            if ($fresh->teknisi_id) {
                $this->notify($fresh->teknisi_id, $fresh->id, "Laporan #{$fresh->id} dibuka ulang oleh pelapor dan kembali ke daftar tugas Anda.");
            }

            return $fresh;
        });
    }

    public function notify(int $userId, int $reportId, string $message): void
    {
        AppNotification::create([
            'user_id' => $userId,
            'report_id' => $reportId,
            'pesan' => $message,
        ]);
    }

    /**
     * Store uploaded photos in private disk with random UUID filenames.
     *
     * @param  array<int, UploadedFile>  $photos
     */
    private function storePhotos(Report $report, User $uploader, array $photos, string $type): void
    {
        foreach ($photos as $photo) {
            $ext = strtolower($photo->guessExtension() ?: $photo->getClientOriginalExtension() ?: 'jpg');
            if ($ext === 'jpeg') {
                $ext = 'jpg';
            }
            $filename = Str::uuid()->toString().'.'.$ext;
            $path = Storage::disk('local')->putFileAs("reports/{$report->id}", $photo, $filename);

            ReportPhoto::create([
                'report_id' => $report->id,
                'path' => $path,
                'tipe' => $type,
                'uploaded_by' => $uploader->id,
            ]);
        }
    }
}
