<?php

namespace App;

final class Activity
{
    public static function log(string $action): void
    {
        $user = Auth::user();
        DB::insert('activity_log', [
            'user_id' => $user['id'] ?? null,
            'user_name' => $user['name'] ?? '',
            'action' => mb_substr($action, 0, 255),
            'ip' => client_ip(),
        ]);
    }
}
