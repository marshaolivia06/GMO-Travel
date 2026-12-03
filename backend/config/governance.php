<?php

declare(strict_types=1);

return [

    'bootstrap_admins' => array_values(array_filter(array_map(
        static fn (string $username): string => mb_strtolower(trim($username)),
        explode(',', (string) env('BOOTSTRAP_ADMINS', '')),
    ), static fn (string $username): bool => $username !== '')),

];
