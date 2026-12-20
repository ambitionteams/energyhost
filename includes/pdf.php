<?php
/**
 * Minimal single-page-per-call PDF writer (A4, Helvetica / Helvetica-Bold, WinAnsi).
 * Units: millimetres from the top-left corner. No external library needed.
 */
final class MiniPdf {
    private const W = [
        'F1' => [278,278,355,556,556,889,667,191,333,333,389,584,278,333,278,278,556,556,556,556,556,556,556,556,556,556,278,278,584,584,584,556,1015,667,667,722,722,667,611,778,722,278,500,667,556,833,722,778,667,778,722,667,611,722,667,944,667,667,611,278,278,278,469,556,333,556,556,500,556,556,278,556,556,222,222,500,222,833,556,556,556,556,333,500,278,556,500,722,500,500,500,334,260,334,584],
        'F2' => [278,333,474,556,556,889,722,238,333,333,389,584,278,333,278,278,556,556,556,556,556,556,556,556,556,556,333,333,584,584,584,611,975,722,722,722,722,667,611,778,722,278,556,722,611,833,722,778,667,778,722,667,611,722,667,944,667,667,611,333,278,333,584,556,333,556,611,556,611,556,333,611,611,278,278,556,278,889,611,611,611,611,389,556,333,611,556,778,556,556,500,389,280,389,584],
    ];
    private array $pages = [];
    private string $buf = '';
    private const K = 72 / 25.4;      // mm → pt
    private const H = 297;            // page height mm

    public function addPage(): void { if ($this->buf !== '') $this->pages[] = $this->buf; $this->buf = ''; }

    public static function enc(string $s): string {
        $s = str_replace(['₹', '–', '—', '·', '’', '‘', '“', '”', '…'], ['Rs.', '-', '-', '-', "'", "'", '"', '"', '...'], $s);
        $c = @iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $s);
        return $c === false ? preg_replace('/[^\x20-\x7E]/', '?', $s) : $c;
    }
    public function width(string $s, float $size, bool $bold = false): float {
        $w = 0; $t = self::W[$bold ? 'F2' : 'F1'];
        foreach (str_split(self::enc($s)) as $ch) { $o = ord($ch); $w += ($o >= 32 && $o <= 126) ? $t[$o - 32] : 556; }
        return $w * $size / 1000 / self::K;
    }
    /** $align: L | R | C, $w used for R/C alignment. y = baseline in mm. */
    public function text(float $x, float $y, string $s, float $size = 10, bool $bold = false, string $align = 'L', float $w = 0, array $rgb = [0.06, 0.1, 0.09]): void {
        if ($align === 'R') $x = $x + $w - $this->width($s, $size, $bold);
        elseif ($align === 'C') $x = $x + ($w - $this->width($s, $size, $bold)) / 2;
        $t = strtr(self::enc($s), ['\\' => '\\\\', '(' => '\\(', ')' => '\\)', "\r" => '', "\n" => ' ']);
        $this->buf .= sprintf("BT %.3F %.3F %.3F rg /%s %.2F Tf %.2F %.2F Td (%s) Tj ET\n", $rgb[0], $rgb[1], $rgb[2], $bold ? 'F2' : 'F1', $size, $x * self::K, (self::H - $y) * self::K, $t);
    }
    /** Wraps text into lines that fit $w mm. */
    public function wrap(string $s, float $w, float $size, bool $bold = false): array {
        $lines = []; $cur = '';
        foreach (preg_split('/\s+/', trim($s)) as $word) {
            $try = $cur === '' ? $word : $cur . ' ' . $word;
            if ($cur !== '' && $this->width($try, $size, $bold) > $w) { $lines[] = $cur; $cur = $word; } else $cur = $try;
        }
        if ($cur !== '') $lines[] = $cur;
        return $lines ?: [''];
    }
    public function line(float $x1, float $y1, float $x2, float $y2, float $lw = 0.2, array $rgb = [0.8, 0.82, 0.8]): void {
        $this->buf .= sprintf("%.3F %.3F %.3F RG %.2F w %.2F %.2F m %.2F %.2F l S\n", $rgb[0], $rgb[1], $rgb[2], $lw * self::K, $x1 * self::K, (self::H - $y1) * self::K, $x2 * self::K, (self::H - $y2) * self::K);
    }
    public function rect(float $x, float $y, float $w, float $h, array $fill): void {
        $this->buf .= sprintf("%.3F %.3F %.3F rg %.2F %.2F %.2F %.2F re f\n", $fill[0], $fill[1], $fill[2], $x * self::K, (self::H - $y - $h) * self::K, $w * self::K, $h * self::K);
    }
    public function output(string $title = 'Document'): string {
        if ($this->buf !== '' || !$this->pages) $this->pages[] = $this->buf;
        $objs = [];
        $objs[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $objs[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
        $objs[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';
        $objs[5] = '<< /Title (' . strtr(self::enc($title), ['\\' => '\\\\', '(' => '\\(', ')' => '\\)']) . ') /Producer (EnergyHost) >>';
        $kids = []; $n = 6;
        foreach ($this->pages as $content) {
            $objs[$n] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595.28 841.89] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents ' . ($n + 1) . ' 0 R >>';
            $objs[$n + 1] = "<< /Length " . strlen($content) . " >>\nstream\n" . $content . "endstream";
            $kids[] = $n . ' 0 R'; $n += 2;
        }
        $objs[2] = '<< /Type /Pages /Kids [' . implode(' ', $kids) . '] /Count ' . count($kids) . ' >>';
        ksort($objs);
        $out = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n"; $off = [];
        foreach ($objs as $i => $o) { $off[$i] = strlen($out); $out .= $i . " 0 obj\n" . $o . "\nendobj\n"; }
        $x = strlen($out); $max = max(array_keys($objs));
        $out .= "xref\n0 " . ($max + 1) . "\n0000000000 65535 f \n";
        for ($i = 1; $i <= $max; $i++) $out .= isset($off[$i]) ? sprintf("%010d 00000 n \n", $off[$i]) : "0000000000 65535 f \n";
        return $out . "trailer\n<< /Size " . ($max + 1) . " /Root 1 0 R /Info 5 0 R >>\nstartxref\n" . $x . "\n%%EOF";
    }
}