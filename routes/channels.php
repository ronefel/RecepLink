<?php

use App\Models\Guiche;
use App\Models\User;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('App.Models.User.{id}', function (User $user, int $id): bool {
    return (int) $user->id === $id;
});

/**
 * Canal privado do guichê (private-guiche.{id}).
 * Autorizado exclusivamente para a atendente logada atualmente vinculada ao guichê.
 */
Broadcast::channel('guiche.{id}', function (User $user, int $id): bool {
    return Guiche::query()
        ->whereKey($id)
        ->where('is_active', true)
        ->where('current_user_id', $user->id)
        ->exists();
});
