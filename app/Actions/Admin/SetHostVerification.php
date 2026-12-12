<?php

namespace App\Actions\Admin;

use App\Enums\UserRole;
use App\Models\User;

class SetHostVerification
{
    public function handle(User $actor, User $target, bool $verified): User
    {
        abort_if($actor->is($target), 403);
        abort_if($target->isAdmin(), 403);
        abort_unless($target->hasRole(UserRole::Host), 422);

        $target->update([
            'is_host' => true,
            'host_verified_at' => $verified ? now() : null,
        ]);

        return $target->refresh();
    }
}
