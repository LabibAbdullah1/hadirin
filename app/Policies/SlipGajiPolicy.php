<?php

namespace App\Policies;

use App\Models\PenggunaSistem;
use App\Models\SlipGaji;

class SlipGajiPolicy
{
    /**
     * AB-8: Only HR_ADMIN or the slip owner can view individual payroll details.
     */
    public function view(PenggunaSistem $user, SlipGaji $slipGaji): bool
    {
        if ($user->peran === 'HR_ADMIN') {
            return true;
        }

        return $user->karyawan_id !== null && (int) $user->karyawan_id === (int) $slipGaji->karyawan_id;
    }
}
