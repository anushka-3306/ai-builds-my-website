<?php

namespace App\Services;

use Smalot\PdfParser\Parser;
use RuntimeException;

class SourceTextExtractor
{
    /**
     * Extract readable text from a PDF file.
     */
    public function extractPdfText(string $filePath): string
    {
        if (!file_exists($filePath)) {
            throw new RuntimeException('PDF file not found.');
        }

        $parser = new Parser();

        $pdf = $parser->parseFile($filePath);

        $text = trim($pdf->getText());

        if ($text === '') {
            throw new RuntimeException(
                'No readable text found in the PDF.'
            );
        }

        return $text;
    }
}