<?php

namespace App\Policies;

use App\Enums\JournalStatus;
use App\Models\DailyJournal;
use App\Models\User;

class DailyJournalPolicy
{
    public function view(User $user, DailyJournal $journal): bool
    {
        if ($user->isStudent()) {
            return (int) $journal->student_id === (int) $user->id;
        }

        // Jurnal berstatus Draft hanya boleh dilihat oleh siswa pemiliknya
        if ($journal->status === JournalStatus::Draft) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        return $journal->placement && $user->supervisesPlacement($journal->placement);
    }

    public function update(User $user, DailyJournal $journal): bool
    {
        if (! $user->isStudent()) {
            return false;
        }

        if ((int) $journal->student_id !== (int) $user->id) {
            return false;
        }

        // Hanya jurnal Draft atau Perlu Revisi yang boleh diubah siswa (Approved terkunci)
        return in_array($journal->status, [JournalStatus::Draft, JournalStatus::NeedsRevision], true);
    }

    public function delete(User $user, DailyJournal $journal): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if (! $user->isStudent()) {
            return false;
        }

        return (int) $journal->student_id === (int) $user->id
            && $journal->status === JournalStatus::Draft;
    }

    public function review(User $user, DailyJournal $journal): bool
    {
        // Draft tidak boleh direview; jurnal yang sudah Approved terkunci
        if (! in_array($journal->status, [JournalStatus::Submitted, JournalStatus::NeedsRevision], true)) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        if (! $user->isSupervisor()) {
            return false;
        }

        return $journal->placement && $user->supervisesPlacement($journal->placement);
    }
}
