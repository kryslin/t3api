<?php

declare(strict_types=1);

namespace SourceBroker\T3api\Serializer\Handler;

/**
 * Parameters of handler types in serializer metadata, e.g. `Image<'800c','600','','',''>`. Arrays are encoded as JSON.
 */
final class HandlerParams
{
    public static function encode(array $params): string
    {
        if ($params === []) {
            return '';
        }

        return '\'' . implode('\',\'', array_map(self::encodeParam(...), $params)) . '\'';
    }

    /**
     * Inverts encoding of a single parameter done in `encode()`.
     */
    public static function decode(string $value): mixed
    {
        try {
            return json_decode($value, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return $value;
        }
    }

    private static function encodeParam(mixed $value): string
    {
        if (is_string($value) || is_numeric($value) || is_null($value)) {
            return (string)$value;
        }

        if (is_array($value)) {
            try {
                return json_encode(
                    $value,
                    JSON_HEX_AMP | JSON_HEX_QUOT | JSON_HEX_APOS | JSON_HEX_TAG | JSON_THROW_ON_ERROR
                );
            } catch (\JsonException $e) {
                throw new \InvalidArgumentException(
                    sprintf('Could not encode array parameter to json inside %s', __METHOD__),
                    1600582676444,
                    $e
                );
            }
        }

        throw new \InvalidArgumentException('Unsupported handler parameter type', 1600582783504);
    }
}
