<?php

namespace App\Helpers;

class ResponseHelper
{
    public static function success(string $message, array $data = []): array
    {
        return [
            'ok' => true,
            'message' => $message,
            'data' => $data,
        ];
    }

    public static function error(string $message, array $data = []): array
    {
        return [
            'ok' => false,
            'message' => $message,
            'data' => $data,
        ];
    }
}
