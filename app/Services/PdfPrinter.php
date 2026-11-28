<?php

namespace App\Services;

use Barryvdh\DomPDF\Facade\Pdf;
use Symfony\Component\Process\Process;

class PdfPrinter
{
    public function print(string $html, string $printerName, int $widthMm = 80, int $heightMm = 200): void
    {
        $pt   = fn ($mm) => $mm * 72 / 25.4;
        $path = storage_path('app/receipt-' . uniqid() . '.pdf');

        Pdf::loadHTML($html)
            ->setPaper([0, 0, $pt($widthMm), $pt($heightMm)])
            ->save($path);

        $process = new Process([
            base_path('bin/SumatraPDF.exe'),
            '-print-to', $printerName,
            '-print-settings', 'noscale',
            '-silent',
            $path,
        ]);
        $process->run();

        @unlink($path);

        if (! $process->isSuccessful()) {
            throw new \RuntimeException($process->getErrorOutput());
        }
    }
}