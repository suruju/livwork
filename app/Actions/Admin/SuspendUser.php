<?php

namespace App\Actions\Admin;

use App\Models\User;

class SuspendUser
{
    public function handle(User $actor, User $target, string $reason): User
    {
        abort_if($actor->is($target), 403);
        abort_if($target->isAdmin(), 403);

        $target->update([
            'suspended_at' => now(),
            'suspension_reason' => $reason,
        ]);

        return $target->refresh();
    }
}
