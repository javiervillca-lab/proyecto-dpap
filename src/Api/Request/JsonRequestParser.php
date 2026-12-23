<?php

namespace App\Api\Request;

use Symfony\Component\HttpFoundation\Request;

final class JsonRequestParser
{
    /** @return array<string, mixed> */
    public function parse(Request $request): array
    {
        try {
            $data = json_decode($request->getContent(), true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException $exception) {
            throw new \InvalidArgumentException('Invalid JSON body.', previous: $exception);
        }

        if (!is_array($data)) {
            throw new \InvalidArgumentException('JSON body must be an object.');
        }

        return $data;
    }

    public function requireString(array $data, string $key): string
    {
        $value = $data[$key] ?? null;
        if (!is_string($value) || '' === trim($value)) {
            throw new \InvalidArgumentException(sprintf('Field "%s" must be a non-empty string.', $key));
        }

        return trim($value);
    }

    public function requireInt(array $data, string $key): int
    {
        $value = $data[$key] ?? null;
        if (!is_int($value)) {
            throw new \InvalidArgumentException(sprintf('Field "%s" must be an integer.', $key));
        }

        return $value;
    }

    /** @return array<mixed> */
    public function requireArray(array $data, string $key): array
    {
        $value = $data[$key] ?? null;
        if (!is_array($value)) {
            throw new \InvalidArgumentException(sprintf('Field "%s" must be an array.', $key));
        }

        return $value;
    }
}
