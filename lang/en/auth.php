<?php

declare(strict_types=1);

return [
    'failed' => 'These credentials do not match our records.',
    'password' => 'The provided password is incorrect.',
    'throttle' => 'Too many login attempts. Please try again in :seconds seconds.',
    'not_found' => 'The provided credentials were not found.',
    'blocked' => 'Your account is blocked. Please contact administrator.',
    'attempts_exceeded' => 'Login attempt exceeded. Account blocked.',
    'invalid_attempts' => 'Invalid credentials. Attempts: :count',
    'inactive' => 'Operator is inactive. Please contact administrator.',
    '2fa' => [
        'invalid' => 'The two-factor authentication code is invalid.',
    ],
    'pin' => [
        'invalid' => 'The PIN is incorrect.',
        'attempts' => 'The PIN is incorrect. :count attempts left before you are signed out.',
    ],
];
