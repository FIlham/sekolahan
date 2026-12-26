<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;

class AuditLogger
{
    /**
     * @param  array<string, mixed>  $meta  jangan pernah memuat password
     */
    public function log(User $by, string $action, string $subject, array $meta = []): void
    {
        DB::table('audit_logs')->insert([
            'user_id' => $by->id,
            'action' => $action,
            'subject' => $subject,
            'meta' => json_encode($meta),
            'created_at' => now(),
        ]);
    }
}
