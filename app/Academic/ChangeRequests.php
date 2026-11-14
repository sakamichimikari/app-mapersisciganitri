<?php

namespace App\Academic;

use App\Audit\AuditLogger;
use App\Models\ChangeRequest;
use App\Models\Guardian;
use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Alur pengajuan perubahan data (keputusan #7): ortu → wali kelas → operator. */
class ChangeRequests
{
    /**
     * @param  array<string, mixed>  $values  "target.field" => nilai baru (field di luar ALLOWED diabaikan)
     */
    public function submit(User $parent, Student $student, Guardian $guardian, array $values, ?string $attachment = null): ChangeRequest
    {
        if (ChangeRequest::where('student_id', $student->id)->open()->exists()) {
            throw ValidationException::withMessages(['values' => 'Masih ada pengajuan yang sedang diproses untuk anak ini. Tunggu sampai selesai sebelum mengajukan lagi.']);
        }

        // SEC-40: lampiran hanya boleh berupa file hasil unggahan di folder `pengajuan/`. Path lain
        // (mis. `backups/...zip`) akan terunduh oleh staf sebagai "lampiran" lalu terhapus jadwal retensi.
        if ($attachment !== null && (! str_starts_with($attachment, 'pengajuan/') || str_contains($attachment, '..'))) {
            throw ValidationException::withMessages(['attachment' => 'Lampiran tidak valid. Unggah ulang file Anda.']);
        }

        $payload = [];

        foreach (array_intersect_key($values, ChangeRequest::ALLOWED) as $key => $new) {
            [$target, $field] = explode('.', $key, 2);
            $old = ($target === 'student' ? $student : $guardian)->{$field};
            $new = is_string($new) ? trim($new) : $new;
            $new = $new === '' ? null : $new;

            if ((string) $old !== (string) $new) {
                $payload[$key] = ['lama' => $old, 'baru' => $new];
            }
        }

        if ($payload === []) {
            throw ValidationException::withMessages(['values' => 'Tidak ada data yang berubah.']);
        }

        return ChangeRequest::create([
            'student_id' => $student->id,
            'guardian_id' => $guardian->id,
            'requested_by' => $parent->id,
            'payload' => $payload,
            'attachment' => $attachment,
            'status' => 'menunggu',
        ]);
    }

    public function verify(ChangeRequest $request, User $teacher): void
    {
        DB::transaction(function () use ($request, $teacher): void {
            // Kunci baris lalu periksa ulang status (SEC-43): dua permintaan bersamaan tidak boleh
            // sama-sama lolos dari status lama.
            $request->setRawAttributes(ChangeRequest::lockForUpdate()->findOrFail($request->getKey())->getAttributes(), true);

            abort_unless($request->status === 'menunggu' && $this->canVerify($teacher, $request), 403);

            $request->update(['status' => 'diverifikasi', 'verified_by' => $teacher->id, 'verified_at' => now()]);
        });
    }

    /** Terapkan perubahan ke data siswa/wali. */
    public function approve(ChangeRequest $request, User $operator): void
    {
        DB::transaction(function () use ($request, $operator): void {
            $request->setRawAttributes(ChangeRequest::lockForUpdate()->findOrFail($request->getKey())->getAttributes(), true);

            abort_unless($request->status === 'diverifikasi' && $operator->can('Approve:ChangeRequest'), 403);

            // Pemohon, verifikator, dan penyetuju harus orang berbeda (SEC-42).
            abort_if(
                $request->requested_by === $operator->getKey() || $request->verified_by === $operator->getKey(),
                403,
                'Pengajuan harus disetujui oleh orang yang berbeda dari pemohon dan verifikator.',
            );

            // Wali yang aksesnya sudah dicabut tidak boleh lagi mengubah data anak (SEC-43).
            abort_unless(
                $request->student->guardians()
                    ->where('guardians.id', $request->guardian_id)
                    ->wherePivot('can_access_portal', true)
                    ->wherePivotNull('revoked_at')
                    ->exists(),
                403,
                'Akses portal wali ini sudah dicabut.',
            );

            $student = $request->student;
            $guardian = $request->guardian;

            foreach ($request->payload as $key => $change) {
                if (! isset(ChangeRequest::ALLOWED[$key])) {
                    continue; // pertahanan berlapis (08 C12)
                }

                [$target, $field] = explode('.', $key, 2);
                ($target === 'student' ? $student : $guardian)?->setAttribute($field, $change['baru']);
            }

            $student->save();
            $guardian?->save();
            $request->update(['status' => 'disetujui', 'reviewed_by' => $operator->id, 'reviewed_at' => now()]);
        });

        app(AuditLogger::class)->record('change_request.approved', $request->student, ['field' => array_keys($request->payload)]);
    }

    public function reject(ChangeRequest $request, User $user, string $reason): void
    {
        DB::transaction(function () use ($request, $user, $reason): void {
            $request->setRawAttributes(ChangeRequest::lockForUpdate()->findOrFail($request->getKey())->getAttributes(), true);

            $allowed = ($request->status === 'menunggu' && $this->canVerify($user, $request))
                || ($request->status === 'diverifikasi' && $user->can('Approve:ChangeRequest'));

            abort_unless($allowed, 403);

            $request->update(['status' => 'ditolak', 'reviewed_by' => $user->id, 'reviewed_at' => now(), 'reason' => $reason]);
        });
    }

    /**
     * Verifikasi hanya oleh wali kelas dari kelas si anak (bukan guru yang sekadar mengajar di kelas
     * itu, dan bukan sekadar pemegang `ViewAll:Student`), dan tidak boleh oleh pemohonnya sendiri
     * (SEC-42: wali kelas yang anaknya ada di kelasnya tidak boleh memverifikasi pengajuannya sendiri).
     */
    public function canVerify(User $user, ChangeRequest $request): bool
    {
        return $user->can('Verify:ChangeRequest')
            && $request->requested_by !== $user->getKey()
            && $request->student?->currentClassroom()?->homeroom_teacher_id === $user->getKey();
    }
}
