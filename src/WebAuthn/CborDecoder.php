<?php

declare(strict_types=1);

namespace App\WebAuthn;

use InvalidArgumentException;
use RuntimeException;

/**
 * Minimal CBOR decoder for WebAuthn attestation objects and COSE keys.
 */
final class CborDecoder
{
    private int $offset = 0;

    public function __construct(private readonly string $data)
    {
    }

    public static function decode(string $data): mixed
    {
        return (new self($data))->decodeValue();
    }

    private function decodeValue(): mixed
    {
        if ($this->offset >= strlen($this->data)) {
            throw new RuntimeException('Unexpected end of CBOR data');
        }

        $initial = ord($this->data[$this->offset]);
        $major = $initial >> 5;
        $additional = $initial & 0x1F;
        $this->offset++;

        $value = $this->readAdditional($additional);

        return match ($major) {
            0 => $value,
            1 => -1 - $value,
            2 => $this->readBytes($value),
            3 => $this->readBytes($value),
            4 => $this->decodeArray($value),
            5 => $this->decodeMap($value),
            6 => throw new RuntimeException('CBOR tags not supported'),
            7 => match ($value) {
                20 => false,
                21 => true,
                22 => null,
                default => throw new RuntimeException('Unsupported CBOR simple value'),
            },
            default => throw new RuntimeException('Unknown CBOR major type'),
        };
    }

    private function readAdditional(int $additional): int
    {
        return match ($additional) {
            24 => $this->readUint(1),
            25 => $this->readUint(2),
            26 => $this->readUint(4),
            27 => $this->readUint(8),
            28, 29, 30, 31 => throw new RuntimeException('Unsupported CBOR additional info'),
            default => $additional,
        };
    }

    private function readUint(int $length): int
    {
        $bytes = $this->readBytes($length);

        if ($length === 1) {
            return ord($bytes);
        }

        $value = 0;

        for ($i = 0; $i < $length; $i++) {
            $value = ($value << 8) | ord($bytes[$i]);
        }

        return $value;
    }

    private function readBytes(int $length): string
    {
        if ($this->offset + $length > strlen($this->data)) {
            throw new RuntimeException('CBOR byte string out of bounds');
        }

        $bytes = substr($this->data, $this->offset, $length);
        $this->offset += $length;

        return $bytes;
    }

    /** @return list<mixed> */
    private function decodeArray(int $count): array
    {
        $items = [];

        for ($i = 0; $i < $count; $i++) {
            $items[] = $this->decodeValue();
        }

        return $items;
    }

    /** @return array<int|string, mixed> */
    private function decodeMap(int $count): array
    {
        $map = [];

        for ($i = 0; $i < $count; $i++) {
            $key = $this->decodeValue();
            $value = $this->decodeValue();
            $map[$key] = $value;
        }

        return $map;
    }
}
