<?php

namespace App\Actions\Admin;

use App\Models\User;

class RestoreUser
{
    public function handle(User $actor, User $target): User
    {
        abort_if($actor->is($target), 403);
        abort_if($target->isAdmin(), 403);

        $target->update([
            'suspended_at' => null,
            'suspension_reason' => null,
        ]);

        return $target->refresh();
    }
}
