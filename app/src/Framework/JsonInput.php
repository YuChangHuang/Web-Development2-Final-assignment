<?php

namespace App\Framework;

class JsonInput
{
    /** @return array<string, mixed> */
    public static function parseBody(): array
    {
        $raw = file_get_contents('php://input');
        if ($raw === false || $raw === '') {
            return [];
        }
        $data = json_decode($raw, true);
        return is_array($data) ? $data : [];
    }
}
