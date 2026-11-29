<?php

namespace App\Services;

use PhpOffice\PhpWord\IOFactory;
use Smalot\PdfParser\Parser;
use RuntimeException;
use Throwable;

class SourceTextExtractor
{
    /**
     * Extract text based on the uploaded file extension.
     */
    public function extract(string $filePath, string $extension): string
    {
        if (!file_exists($filePath)) {
            throw new RuntimeException('Source file not found.');
        }

        return match (strtolower($extension)) {
            'pdf' => $this->extractPdfText($filePath),
            'txt' => $this->extractTxtText($filePath),
            'docx' => $this->extractDocxText($filePath),
            'doc' => $this->extractDocText($filePath),
            default => throw new RuntimeException(
                'Unsupported document format.'
            ),
        };
    }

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

    /**
     * Extract readable text from a TXT file.
     */
    private function extractTxtText(string $filePath): string
    {
        $text = file_get_contents($filePath);

        if ($text === false) {
            throw new RuntimeException(
                'Could not read the TXT file.'
            );
        }

        // Remove UTF-8 BOM if present.
        $text = preg_replace('/^\xEF\xBB\xBF/', '', $text);
        $text = trim($text);

        if ($text === '') {
            throw new RuntimeException(
                'The TXT file contains no readable text.'
            );
        }

        if (!mb_check_encoding($text, 'UTF-8')) {
            $converted = mb_convert_encoding($text, 'UTF-8', 'Windows-1252');
            $text = trim($converted);
        }

        return $text;
    }

    /**
     * Extract readable text from a DOCX file.
     */
    private function extractDocxText(string $filePath): string
    {
        try {
            $phpWord = IOFactory::load($filePath, 'Word2007');

            $textParts = [];

            foreach ($phpWord->getSections() as $section) {
                $this->collectElementText($section, $textParts);
            }

            $text = trim(implode("\n", $textParts));

            if ($text === '') {
                throw new RuntimeException(
                    'No readable text found in the DOCX file.'
                );
            }

            return $text;
        } catch (Throwable $exception) {
            if ($exception instanceof RuntimeException) {
                throw $exception;
            }

            throw new RuntimeException(
                'Could not extract text from the DOCX file.',
                previous: $exception
            );
        }
    }

    /**
     * Extract text from legacy DOC files using LibreOffice.
     *
     * LibreOffice must be installed on the server.
     */
    private function extractDocText(string $filePath): string
    {
        $outputDirectory = sys_get_temp_dir()
            . DIRECTORY_SEPARATOR
            . 'sitecraft-doc-' . uniqid();

        if (!mkdir($outputDirectory, 0700, true)) {
            throw new RuntimeException(
                'Could not create a temporary extraction directory.'
            );
        }

        try {
            $command = [
                'libreoffice',
                '--headless',
                '--convert-to',
                'txt:Text',
                '--outdir',
                $outputDirectory,
                $filePath,
            ];

            $process = proc_open(
                $command,
                [
                    0 => ['pipe', 'r'],
                    1 => ['pipe', 'w'],
                    2 => ['pipe', 'w'],
                ],
                $pipes
            );

            if (!is_resource($process)) {
                throw new RuntimeException(
                    'Could not start LibreOffice.'
                );
            }

            fclose($pipes[0]);

            $stdout = stream_get_contents($pipes[1]);
            fclose($pipes[1]);

            $stderr = stream_get_contents($pipes[2]);
            fclose($pipes[2]);

            $exitCode = proc_close($process);

            $outputPath = $outputDirectory
                . DIRECTORY_SEPARATOR
                . pathinfo($filePath, PATHINFO_FILENAME)
                . '.txt';

            if ($exitCode !== 0 || !file_exists($outputPath)) {
                throw new RuntimeException(
                    'DOC extraction failed. Ensure LibreOffice is installed.'
                );
            }

            $text = trim(file_get_contents($outputPath));

            if ($text === '') {
                throw new RuntimeException(
                    'No readable text found in the DOC file.'
                );
            }

            return $text;
        } finally {
            foreach (glob($outputDirectory . DIRECTORY_SEPARATOR . '*') ?: [] as $file) {
                if (is_file($file)) {
                    unlink($file);
                }
            }

            if (is_dir($outputDirectory)) {
                rmdir($outputDirectory);
            }
        }
    }

    /**
     * Recursively collect text from PHPWord elements.
     */
    private function collectElementText(
        mixed $element,
        array &$textParts
    ): void {
        if (method_exists($element, 'getElements')) {
            foreach ($element->getElements() as $child) {
                $this->collectElementText($child, $textParts);
            }

            return;
        }

        if (method_exists($element, 'getText')) {
            $text = $element->getText();

            if (is_string($text) && trim($text) !== '') {
                $textParts[] = trim($text);
            }
        }
    }
}
