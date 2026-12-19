<?php

namespace App\Actions\Reports\Export;

use App\Actions\Reports\Data\ReportHeader;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Writer;

/**
 * Petit utilitaire d'écriture d'un classeur Excel multi-onglets (OpenSpout, en flux :
 * la mémoire reste faible même pour un journal de plusieurs milliers de lignes).
 */
class XlsxWorkbook
{
    private Writer $writer;

    private bool $hasSheet = false;

    private Style $headerStyle;

    public function __construct(private string $path)
    {
        $this->writer = new Writer;
        $this->writer->openToFile($this->path);
        $this->headerStyle = (new Style)->setFontBold()->setBackgroundColor('DCE6F1');
    }

    /**
     * Onglet d'en-tête : entreprise, période, filtres, date de génération.
     */
    public function summarySheet(ReportHeader $header, array $keyFigures): void
    {
        $rows = [
            [$header->title],
            ['Entreprise', $header->companyName],
            ['Période', $header->periodLabel],
            ...array_map(fn (string $label): array => ['Filtre', $label], $header->filterLabels),
            ['Généré le', $header->generatedAt->format('d/m/Y à H:i').' par '.$header->generatedBy],
            [],
            ...array_map(fn (string $label, int|float|string $value): array => [$label, $value], array_keys($keyFigures), $keyFigures),
        ];

        $this->sheet('Synthèse', [], $rows);
    }

    /**
     * @param  list<string>  $headers
     * @param  iterable<array<int, int|float|string|null>>  $rows
     */
    public function sheet(string $name, array $headers, iterable $rows): void
    {
        $sheet = $this->hasSheet ? $this->writer->addNewSheetAndMakeItCurrent() : $this->writer->getCurrentSheet();
        $sheet->setName(mb_substr($name, 0, 31));
        $this->hasSheet = true;

        if ($headers !== []) {
            $this->writer->addRow(Row::fromValues($headers, $this->headerStyle));
        }

        foreach ($rows as $row) {
            $this->writer->addRow(Row::fromValues(array_values($row)));
        }
    }

    public function close(): string
    {
        $this->writer->close();

        return $this->path;
    }
}
