<?php
// Minimal PDF writer (no external library) + Code 39 barcode.
// Coordinates are in points (1/72 inch) measured from the TOP-LEFT corner.

class SimplePdf
{
    private array $pages = [];
    private float $width;
    private float $height;

    public function __construct(float $width = 595.28, float $height = 841.89) // A4 portrait
    {
        $this->width = $width;
        $this->height = $height;
    }

    public function addPage(): void
    {
        $this->pages[] = '';
    }

    private function out(string $op): void
    {
        $this->pages[count($this->pages) - 1] .= $op . "\n";
    }

    private static function color(array $rgb): string
    {
        return sprintf('%.3F %.3F %.3F', $rgb[0] / 255, $rgb[1] / 255, $rgb[2] / 255);
    }

    /** Filled rectangle. */
    public function rect(float $x, float $y, float $w, float $h, array $fill): void
    {
        $this->out(self::color($fill) . ' rg');
        $this->out(sprintf('%.2F %.2F %.2F %.2F re f', $x, $this->height - $y - $h, $w, $h));
    }

    /** Outlined rectangle; $dash > 0 draws a dashed border. */
    public function strokeRect(float $x, float $y, float $w, float $h, array $color, float $lineWidth = 1, float $dash = 0): void
    {
        $this->out(self::color($color) . ' RG');
        $this->out(sprintf('%.2F w', $lineWidth));
        $this->out($dash > 0 ? sprintf('[%.1F %.1F] 0 d', $dash, $dash) : '[] 0 d');
        $this->out(sprintf('%.2F %.2F %.2F %.2F re S', $x, $this->height - $y - $h, $w, $h));
        $this->out('[] 0 d');
    }

    public function line(float $x1, float $y1, float $x2, float $y2, array $color, float $lineWidth = 1, float $dash = 0): void
    {
        $this->out(self::color($color) . ' RG');
        $this->out(sprintf('%.2F w', $lineWidth));
        $this->out($dash > 0 ? sprintf('[%.1F %.1F] 0 d', $dash, $dash) : '[] 0 d');
        $this->out(sprintf('%.2F %.2F m %.2F %.2F l S', $x1, $this->height - $y1, $x2, $this->height - $y2));
        $this->out('[] 0 d');
    }

    /** Single line of text; $y is the baseline. */
    public function text(float $x, float $y, string $text, float $size = 11, bool $bold = false, array $color = [17, 24, 39]): void
    {
        $this->out(sprintf(
            'BT /%s %.1F Tf %s rg %.2F %.2F Td (%s) Tj ET',
            $bold ? 'F2' : 'F1', $size, self::color($color), $x, $this->height - $y, self::escape($text)
        ));
    }

    /** Text wrapped to a maximum number of characters per line. Returns the y after the last line. */
    public function wrappedText(float $x, float $y, string $text, int $maxChars, float $size = 10, float $leading = 14, array $color = [75, 85, 99], int $maxLines = 6): float
    {
        $lines = explode("\n", wordwrap($text, $maxChars, "\n", true));
        foreach (array_slice($lines, 0, $maxLines) as $i => $line) {
            if ($i === $maxLines - 1 && count($lines) > $maxLines) {
                $line = rtrim($line, '.') . '...';
            }
            $this->text($x, $y, $line, $size, false, $color);
            $y += $leading;
        }
        return $y;
    }

    /** Code 39 barcode. Returns its width. */
    public function barcode39(float $x, float $y, string $code, float $height = 50, float $narrow = 1.1): float
    {
        static $patterns = [
            '0' => '000110100', '1' => '100100001', '2' => '001100001', '3' => '101100000',
            '4' => '000110001', '5' => '100110000', '6' => '001110000', '7' => '000100101',
            '8' => '100100100', '9' => '001100100', 'A' => '100001001', 'B' => '001001001',
            'C' => '101001000', 'D' => '000011001', 'E' => '100011000', 'F' => '001011000',
            'G' => '000001101', 'H' => '100001100', 'I' => '001001100', 'J' => '000011100',
            'K' => '100000011', 'L' => '001000011', 'M' => '101000010', 'N' => '000010011',
            'O' => '100010010', 'P' => '001010010', 'Q' => '000000111', 'R' => '100000110',
            'S' => '001000110', 'T' => '000010110', 'U' => '110000001', 'V' => '011000001',
            'W' => '111000000', 'X' => '010010001', 'Y' => '110010000', 'Z' => '011010000',
            '-' => '010000101', '.' => '110000100', ' ' => '011000100', '*' => '010010100',
        ];
        $wide = $narrow * 3;
        $data = '*' . strtoupper(preg_replace('/[^0-9A-Za-z\-. ]/', '', $code)) . '*';
        $startX = $x;
        foreach (str_split($data) as $char) {
            foreach (str_split($patterns[$char]) as $i => $bit) {
                $w = $bit === '1' ? $wide : $narrow;
                if ($i % 2 === 0) { // even positions are bars, odd are spaces
                    $this->rect($x, $y, $w, $height, [0, 0, 0]);
                }
                $x += $w;
            }
            $x += $narrow; // gap between characters
        }
        return $x - $startX;
    }

    /** Convert UTF-8 to the PDF's WinAnsi encoding and escape special characters. */
    private static function escape(string $text): string
    {
        $converted = @iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $text);
        if ($converted === false) {
            $converted = preg_replace('/[^\x20-\x7E]/', '?', $text);
        }
        return strtr($converted, ['\\' => '\\\\', '(' => '\\(', ')' => '\\)', "\r" => '', "\n" => ' ']);
    }

    /** Build the PDF file as a string. */
    public function output(): string
    {
        $objects = [];
        $objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $objects[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
        $objects[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';

        $kids = [];
        $n = 5;
        foreach ($this->pages as $content) {
            $kids[] = $n . ' 0 R';
            $objects[$n] = sprintf(
                '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 %.2F %.2F] '
                . '/Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents %d 0 R >>',
                $this->width, $this->height, $n + 1
            );
            $objects[$n + 1] = '<< /Length ' . strlen($content) . " >>\nstream\n" . $content . "\nendstream";
            $n += 2;
        }
        $objects[2] = '<< /Type /Pages /Kids [' . implode(' ', $kids) . '] /Count ' . count($kids) . ' >>';
        ksort($objects);

        $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $offsets = [];
        foreach ($objects as $id => $body) {
            $offsets[$id] = strlen($pdf);
            $pdf .= $id . " 0 obj\n" . $body . "\nendobj\n";
        }
        $xref = strlen($pdf);
        $pdf .= "xref\n0 " . (count($objects) + 1) . "\n0000000000 65535 f \n";
        foreach ($offsets as $offset) {
            $pdf .= sprintf("%010d 00000 n \n", $offset);
        }
        $pdf .= "trailer\n<< /Size " . (count($objects) + 1) . " /Root 1 0 R >>\nstartxref\n" . $xref . "\n%%EOF";
        return $pdf;
    }
}
