<?php

namespace App\Actions\Reports\Export;

use Barryvdh\DomPDF\Facade\Pdf;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * Fabrique les réponses de téléchargement (PDF depuis une vue, Excel depuis un fichier temporaire).
 */
class ReportFileResponse
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function pdf(string $view, array $data, string $fileName, bool $landscape = false): Response
    {
        return Pdf::loadView($view, $data)
            ->setPaper('a4', $landscape ? 'landscape' : 'portrait')
            ->download($fileName);
    }

    /**
     * Crée un classeur dans un fichier temporaire, rempli par $fill, supprimé après l'envoi.
     *
     * @param  callable(XlsxWorkbook): void  $fill
     */
    public function xlsx(callable $fill, string $fileName): BinaryFileResponse
    {
        $path = tempnam(sys_get_temp_dir(), 'report_').'.xlsx';
        $workbook = new XlsxWorkbook($path);
        $fill($workbook);
        $workbook->close();

        return response()
            ->download($path, $fileName, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'])
            ->deleteFileAfterSend();
    }
}
