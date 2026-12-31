<?php

namespace App\Support;

use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;

class CodeGenerator
{
    public static function createWithUniqueCode(
        string $modelClass,
        string $column,
        callable $formatter,
        callable $creator,
        int $maxAttempts = 5
    ): mixed {
        for ($attempt = 0; $attempt < $maxAttempts; $attempt++) {
            $seq = ((int) $modelClass::max('id')) + 1 + $attempt;
            $code = (string) $formatter($seq);

            while ($modelClass::where($column, $code)->exists()) {
                $seq++;
                $code = (string) $formatter($seq);
            }

            try {
                return $creator($code);
            } catch (QueryException $e) {
                $sqlState = (string) ($e->errorInfo[0] ?? $e->getCode());
                $driverCode = (int) ($e->errorInfo[1] ?? 0);
                if (($sqlState === '23000' || $driverCode === 1062) && $attempt < $maxAttempts - 1) {
                    continue;
                }
                throw $e;
            }
        }

        throw new \RuntimeException('Gagal membuat kode unik setelah beberapa percobaan.');
    }

    public static function assertSafeSvg(UploadedFile $file): void
    {
        $ext = strtolower($file->extension() ?: $file->getClientOriginalExtension());
        $mime = strtolower((string) $file->getMimeType());
        if ($ext !== 'svg' && $mime !== 'image/svg+xml') {
            return;
        }

        $content = @file_get_contents($file->getRealPath() ?: '');
        if ($content === false) {
            throw ValidationException::withMessages([
                'file' => 'Gagal membaca konten file SVG.',
            ]);
        }

        if (
            preg_match('/<\s*script\b/i', $content)
            || preg_match('/javascript\s*:/i', $content)
            || preg_match('/\bon[a-z]+\s*=/i', $content)
            || preg_match('/<\s*foreignObject\b/i', $content)
        ) {
            throw ValidationException::withMessages([
                'file' => 'File SVG mengandung skrip atau elemen yang tidak diizinkan.',
            ]);
        }
    }
}
