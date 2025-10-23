<?php

namespace App\Services;

use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\IOFactory as WordIOFactory;
use PhpOffice\PhpSpreadsheet\IOFactory as ExcelIOFactory;
use PhpOffice\PhpSpreadsheet\Writer\Csv as CsvWriter;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx as XlsxWriter;
use PhpOffice\PhpSpreadsheet\Writer\Xls as XlsWriter;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use Dompdf\Dompdf;
use Smalot\PdfParser\Parser as PdfParser;

class DocumentConverter
{
    public function convert($inputPath, $toFormat)
    {
        $outputDir = storage_path('app/converted');
        if (!is_dir($outputDir)) mkdir($outputDir, 0755, true);

        $ext = strtolower(pathinfo($inputPath, PATHINFO_EXTENSION));
        $originalName = pathinfo($inputPath, PATHINFO_FILENAME);
        $cleanName = preg_replace('/[^A-Za-z0-9_\-]/', '_', $originalName);
        $outputFileName = "{$cleanName}_converted.{$toFormat}";
        $outputPath = $outputDir . '/' . $outputFileName;

        /** PDF → Others */
        if ($ext === 'pdf') {
            $parser = new PdfParser();
            $pdf = $parser->parseFile($inputPath);
            $text = trim($pdf->getText() ?? '');

            if ($toFormat === 'txt') {
                file_put_contents($outputPath, $text);
                return $outputPath;
            }

            if (in_array($toFormat, ['doc', 'docx', 'rtf', 'odt'])) {
                $phpWord = new PhpWord();
                $section = $phpWord->addSection();
                foreach (explode("\n", $text) as $line) {
                    $section->addText(trim($line), ['size' => 12]);
                }

                $writerMap = [
                    'doc'  => 'RTF',
                    'docx' => 'Word2007',
                    'rtf'  => 'RTF',
                    'odt'  => 'ODText',
                ];
                $writer = WordIOFactory::createWriter($phpWord, $writerMap[$toFormat]);
                $writer->save($outputPath);
                return $outputPath;
            }

            if (in_array($toFormat, ['json', 'xml', 'html'])) {
                return $this->convertTextLike($text, $toFormat, $outputPath);
            }
        }

        /** WORD / ODT / RTF → Others */
        if (in_array($ext, ['doc', 'docx', 'odt', 'rtf'])) {
            $phpWord = WordIOFactory::load($inputPath);
            $tempHtml = $outputDir . '/temp_' . uniqid() . '.html';
            $htmlWriter = WordIOFactory::createWriter($phpWord, 'HTML');
            $htmlWriter->save($tempHtml);
            $html = @file_get_contents($tempHtml);

            if (!$html) throw new \Exception("Failed to read document content.");

            $plain = preg_replace('/<br\s*\/?\>/i', "\n", $html);
            $plain = preg_replace('/<\/p>|<\/h[1-6]>|<\/li>/', "\n", $plain);
            $plainText = html_entity_decode(strip_tags($plain));

            switch ($toFormat) {
                case 'pdf':
                    $dompdf = new Dompdf();
                    $dompdf->set_option('defaultFont', 'DejaVu Sans');
                    $dompdf->loadHtml('<body style="font-family:DejaVu Sans;white-space:pre-wrap;">' . nl2br(htmlspecialchars($plainText)) . '</body>');
                    $dompdf->render();
                    file_put_contents($outputPath, $dompdf->output());
                    break;

                case 'txt':
                    file_put_contents($outputPath, $plainText);
                    break;

                case 'html':
                    file_put_contents($outputPath, $html);
                    break;

                case 'docx':
                case 'rtf':
                case 'odt':
                    $writerMap = [
                        'docx' => 'Word2007',
                        'rtf'  => 'RTF',
                        'odt'  => 'ODText',
                    ];
                    $writer = WordIOFactory::createWriter($phpWord, $writerMap[$toFormat]);
                    $writer->save($outputPath);
                    break;

                case 'csv':
                case 'xlsx':
                    $rows = array_filter(array_map('trim', explode("\n", $plainText)), fn($v) => $v !== '');
                    $spreadsheet = new Spreadsheet();
                    $sheet = $spreadsheet->getActiveSheet();
                    $r = 1;
                    foreach ($rows as $rowText) {
                        $sheet->setCellValueByColumnAndRow(1, $r++, $rowText);
                    }

                    if ($toFormat === 'csv') {
                        $writer = new CsvWriter($spreadsheet);
                        $writer->setUseBOM(true);
                        $writer->setDelimiter(',');
                        $writer->setEnclosure('"');
                        $writer->setLineEnding("\r\n");
                    } else {
                        $writer = new XlsxWriter($spreadsheet);
                        $spreadsheet->setActiveSheetIndex(0);
                    }
                    $writer->save($outputPath);
                    break;

                default:
                    throw new \Exception("Unsupported output format for Word: {$toFormat}");
            }

            @unlink($tempHtml);
            return $outputPath;
        }

        /** EXCEL / CSV → Others */
        if (in_array($ext, ['xls', 'xlsx', 'csv'])) {
            $spreadsheet = ExcelIOFactory::load($inputPath);

            if (in_array($toFormat, ['csv', 'xlsx', 'xls'])) {
                if ($toFormat === 'csv') {
                    $writer = new CsvWriter($spreadsheet);
                    $writer->setUseBOM(true);
                    $writer->setDelimiter(',');
                    $writer->setEnclosure('"');
                    $writer->setLineEnding("\r\n");
                } elseif ($toFormat === 'xlsx') {
                    $writer = new XlsxWriter($spreadsheet);
                    $spreadsheet->setActiveSheetIndex(0);
                } else {
                    $writer = new XlsWriter($spreadsheet);
                    $spreadsheet->setActiveSheetIndex(0);
                }
                $writer->save($outputPath);
                return $outputPath;
            }

            if ($toFormat === 'pdf') {
                $htmlWriter = ExcelIOFactory::createWriter($spreadsheet, 'Html');
                $tempHtml = $outputDir . '/temp_' . uniqid() . '.html';
                $htmlWriter->save($tempHtml);
                $html = file_get_contents($tempHtml);
                $dompdf = new Dompdf();
                $dompdf->set_option('defaultFont', 'DejaVu Sans');
                $dompdf->loadHtml($html);
                $dompdf->render();
                file_put_contents($outputPath, $dompdf->output());
                @unlink($tempHtml);
                return $outputPath;
            }

            if (in_array($toFormat, ['txt', 'docx', 'rtf', 'odt'])) {
                $data = $spreadsheet->getActiveSheet()->toArray(null, true, true, true);
                $lines = [];
                foreach ($data as $row) {
                    $lines[] = implode("\t", array_filter($row));
                }
                $text = implode("\n", $lines);
                if ($toFormat === 'txt') {
                    file_put_contents($outputPath, $text);
                } else {
                    $phpWord = new PhpWord();
                    $section = $phpWord->addSection();
                    foreach (explode("\n", $text) as $line) {
                        $section->addText($line, ['size' => 12]);
                    }
                    $map = [
                        'docx' => 'Word2007',
                        'rtf' => 'RTF',
                        'odt' => 'ODText',
                    ];
                    $writer = WordIOFactory::createWriter($phpWord, $map[$toFormat]);
                    $writer->save($outputPath);
                }
                return $outputPath;
            }

            if (in_array($toFormat, ['json', 'xml'])) {
                $data = $spreadsheet->getActiveSheet()->toArray(null, true, true, true);
                if ($toFormat === 'json') {
                    file_put_contents($outputPath, json_encode($data, JSON_PRETTY_PRINT));
                } else {
                    $xml = new \SimpleXMLElement('<root/>');
                    foreach ($data as $row) {
                        $item = $xml->addChild('row');
                        foreach ($row as $k => $v) {
                            $item->addChild("cell_{$k}", htmlspecialchars($v));
                        }
                    }
                    $xml->asXML($outputPath);
                }
                return $outputPath;
            }
        }

        /** TEXT / MARKUP → Others */
        $content = @file_get_contents($inputPath);
        if ($content === false) throw new \Exception("Unable to read file content.");

        return $this->convertTextLike($content, $toFormat, $outputPath);
    }

    private function convertTextLike(string $content, string $toFormat, string $outputPath)
    {
        switch ($toFormat) {
            case 'json':
                file_put_contents($outputPath, json_encode(['content' => $content], JSON_PRETTY_PRINT));
                break;

            case 'xml':
                file_put_contents($outputPath, "<document><content><![CDATA[" . $content . "]]></content></document>");
                break;

            case 'html':
                file_put_contents($outputPath, "<html><body><pre>" . htmlspecialchars($content) . "</pre></body></html>");
                break;

            case 'pdf':
                $dompdf = new Dompdf();
                $dompdf->set_option('defaultFont', 'DejaVu Sans');
                $dompdf->loadHtml('<pre>' . htmlspecialchars($content) . '</pre>');
                $dompdf->render();
                file_put_contents($outputPath, $dompdf->output());
                break;

            case 'docx':
            case 'rtf':
            case 'odt':
                $phpWord = new PhpWord();
                $section = $phpWord->addSection();
                foreach (explode("\n", $content) as $line) {
                    $section->addText(trim($line), ['size' => 12]);
                }
                $writerMap = [
                    'docx' => 'Word2007',
                    'rtf'  => 'RTF',
                    'odt'  => 'ODText',
                ];
                $writer = WordIOFactory::createWriter($phpWord, $writerMap[$toFormat]);
                $writer->save($outputPath);
                break;

            default:
                file_put_contents($outputPath, strip_tags($content));
        }

        return $outputPath;
    }
}
