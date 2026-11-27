<?php

namespace App\Services\Knowledge;

use DOMDocument;
use DOMXPath;
use RuntimeException;
use Smalot\PdfParser\Parser;
use ZipArchive;

class TextExtractor
{
    public function extract(string $absolutePath, string $extension, string $title): string
    {
        if (! is_file($absolutePath) || ! is_readable($absolutePath)) {
            throw new RuntimeException('Knowledge file is missing or unreadable.');
        }

        $this->rejectExecutableSignatures($absolutePath, $extension);

        $ext = strtolower($extension);

        $rawText = match ($ext) {
            'txt', 'md', 'markdown' => (string) file_get_contents($absolutePath),
            'html', 'htm' => $this->extractFromHtml((string) file_get_contents($absolutePath)),
            'pdf' => $this->extractFromPdf($absolutePath),
            'docx' => $this->extractFromDocx($absolutePath),
            default => throw new RuntimeException("Unsupported file extension: {$ext}"),
        };

        $normalized = $this->normalizeText($rawText);

        if ($normalized === '') {
            throw new RuntimeException('No readable text could be extracted from the uploaded file.');
        }

        return "# {$title}\n\n{$normalized}";
    }

    private function rejectExecutableSignatures(string $absolutePath, string $extension): void
    {
        $handle = fopen($absolutePath, 'rb');
        if ($handle === false) {
            throw new RuntimeException('Unable to inspect file header.');
        }

        $header = fread($handle, 64) ?: '';
        fclose($handle);

        if (str_starts_with($header, 'MZ') || str_starts_with($header, "\x7fELF")) {
            throw new RuntimeException('Executable binary content is strictly prohibited.');
        }

        if (str_contains(strtolower($header), '<?php') && ! in_array(strtolower($extension), ['txt', 'md'], true)) {
            throw new RuntimeException('Server-side script content is prohibited.');
        }
    }

    private function extractFromPdf(string $absolutePath): string
    {
        $parser = new Parser;
        $pdf = $parser->parseFile($absolutePath);

        return $pdf->getText();
    }

    private function extractFromDocx(string $absolutePath): string
    {
        $zip = new ZipArchive;
        if ($zip->open($absolutePath) !== true) {
            throw new RuntimeException('Unable to open DOCX archive.');
        }

        $xmlContent = $zip->getFromName('word/document.xml');
        $zip->close();

        if ($xmlContent === false) {
            throw new RuntimeException('Invalid DOCX structure: word/document.xml not found.');
        }

        $dom = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        $loaded = $dom->loadXML($xmlContent, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        if (! $loaded) {
            throw new RuntimeException('Unable to parse DOCX XML content.');
        }

        $xpath = new DOMXPath($dom);
        $xpath->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');

        $paragraphs = $xpath->query('//w:body/w:p');
        if ($paragraphs === false) {
            return '';
        }

        $lines = [];
        foreach ($paragraphs as $paragraph) {
            $texts = $xpath->query('.//w:t', $paragraph);
            if ($texts === false) {
                continue;
            }
            $line = '';
            foreach ($texts as $node) {
                $line .= $node->textContent;
            }
            $line = trim($line);
            if ($line !== '') {
                $lines[] = $line;
            }
        }

        return implode("\n\n", $lines);
    }

    private function extractFromHtml(string $html): string
    {
        $dom = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="utf-8" ?>'.$html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $xpath = new DOMXPath($dom);
        foreach ($xpath->query('//script|//style|//noscript|//nav|//footer|//header') ?: [] as $node) {
            $node->parentNode?->removeChild($node);
        }

        $body = $dom->getElementsByTagName('body')->item(0);

        return $body ? $body->textContent : $dom->textContent;
    }

    private function normalizeText(string $text): string
    {
        $text = str_replace(["\r\n", "\r"], "\n", $text);
        $text = preg_replace('/[ \t]+/', ' ', $text) ?? $text;
        $text = preg_replace("/\n{3,}/", "\n\n", $text) ?? $text;

        return trim($text);
    }
}
