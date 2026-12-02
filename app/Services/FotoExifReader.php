<?php

namespace App\Services;

class FotoExifReader
{
    /**
     * @return array{latitude: float|null, longitude: float|null, timestamp_exif: string|null}
     */
    public function read(string $filePath): array
    {
        $metadata = [
            'latitude' => null,
            'longitude' => null,
            'timestamp_exif' => null,
        ];

        if (! function_exists('exif_read_data')) {
            return $metadata;
        }

        $exif = @exif_read_data($filePath);
        if (! $exif) {
            return $metadata;
        }

        if (isset($exif['DateTimeOriginal'])) {
            $timestamp = strtotime($exif['DateTimeOriginal']);
            if ($timestamp !== false) {
                $metadata['timestamp_exif'] = date('Y-m-d H:i:s', $timestamp);
            }
        }

        if (isset($exif['GPSLatitude'], $exif['GPSLongitude'])) {
            $metadata['latitude'] = $this->coordinate(
                $exif['GPSLatitude'],
                $exif['GPSLatitudeRef'] ?? 'N'
            );
            $metadata['longitude'] = $this->coordinate(
                $exif['GPSLongitude'],
                $exif['GPSLongitudeRef'] ?? 'E'
            );
        }

        return $metadata;
    }

    /**
     * @param  array<int, string|int|float>  $coordinate
     */
    private function coordinate(array $coordinate, string $reference): float
    {
        $degrees = isset($coordinate[0]) ? $this->rational($coordinate[0]) : 0;
        $minutes = isset($coordinate[1]) ? $this->rational($coordinate[1]) : 0;
        $seconds = isset($coordinate[2]) ? $this->rational($coordinate[2]) : 0;
        $direction = in_array($reference, ['W', 'S'], true) ? -1 : 1;

        return $direction * ($degrees + ($minutes / 60) + ($seconds / 3600));
    }

    private function rational(string|int|float $value): float
    {
        if (is_numeric($value)) {
            return (float) $value;
        }

        [$numerator, $denominator] = array_pad(explode('/', $value, 2), 2, null);

        if ($denominator === null || (float) $denominator === 0.0) {
            return 0;
        }

        return (float) $numerator / (float) $denominator;
    }
}
