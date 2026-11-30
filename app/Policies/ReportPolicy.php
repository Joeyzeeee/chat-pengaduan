<?php

namespace App\Policies;

use App\Models\Report;
use App\Models\User;

class ReportPolicy
{
    public function view(User $user, Report $report): bool
    {
        if ($user->isStaf()) {
            return true;
        }

        if ($user->isMahasiswa()) {
            return $report->user_id === $user->id;
        }

        if ($user->isTeknisi()) {
            return $report->teknisi_id === $user->id;
        }

        return false;
    }

    public function create(User $user): bool
    {
        return $user->isMahasiswa();
    }

    public function assign(User $user, Report $report): bool
    {
        return $user->isStaf()
            && in_array($report->status, Report::OPEN_STATUSES, true);
    }

    public function reject(User $user, Report $report): bool
    {
        return $user->isStaf() && $report->status === Report::STATUS_BARU;
    }

    public function process(User $user, Report $report): bool
    {
        return $user->isTeknisi()
            && $report->teknisi_id === $user->id
            && $report->status === Report::STATUS_DITUGASKAN;
    }

    public function complete(User $user, Report $report): bool
    {
        return $user->isTeknisi()
            && $report->teknisi_id === $user->id
            && $report->status === Report::STATUS_DIPROSES;
    }

    public function reopen(User $user, Report $report): bool
    {
        if (! $user->isMahasiswa() || $report->user_id !== $user->id) {
            return false;
        }

        if ($report->status !== Report::STATUS_SELESAI) {
            return false;
        }

        if ($report->reopen_count >= 2) {
            return false;
        }

        return $report->selesai_at !== null && $report->selesai_at->copy()->addDays(3)->gte(now());
    }

    public function rate(User $user, Report $report): bool
    {
        return $user->isMahasiswa()
            && $report->user_id === $user->id
            && $report->status === Report::STATUS_SELESAI
            && ! $report->rating()->exists();
    }

    public function comment(User $user, Report $report): bool
    {
        if (! $this->view($user, $report)) {
            return false;
        }

        if ($report->status === Report::STATUS_DITOLAK) {
            return false;
        }

        if ($report->status === Report::STATUS_SELESAI && $report->selesai_at !== null) {
            return $report->selesai_at->copy()->addDays(3)->gte(now());
        }

        return true;
    }
}
