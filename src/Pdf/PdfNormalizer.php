<?php

namespace AmjadIqbal\FilamentDocumentSigning\Pdf;

use AmjadIqbal\FilamentDocumentSigning\Exceptions\DocumentNotStampable;

/**
 * Rewrites a PDF that uses cross-reference streams and object streams (PDF 1.5+, what most
 * office tools and pdf-lib write) as a classic PDF with a plain xref table, so the free FPDI
 * parser can import its pages. Page content is copied byte for byte; nothing is re-rendered.
 *
 * It reads top-level objects in file order (later definitions win, as with incremental
 * updates), unpacks object streams, drops the old xref streams and writes a new xref table.
 */
class PdfNormalizer
{
    /**
     * @var array<int, array{gen: int, dict: string, stream: string|null, pos: int}>
     */
    private array $objects = [];

    private string $trailerSource = '';

    public static function normalize(string $pdf): string
    {
        return (new self)->run($pdf);
    }

    private function run(string $pdf): string
    {
        if (! str_starts_with(ltrim(substr($pdf, 0, 1024)), '%PDF-') && ! str_contains(substr($pdf, 0, 1024), '%PDF-')) {
            throw DocumentNotStampable::notAPdf();
        }

        $this->scan($pdf);

        if (preg_match('~/Encrypt\s~', $this->trailerSource)) {
            throw DocumentNotStampable::encrypted();
        }

        $this->unpackObjectStreams();

        $root = $this->trailerValue('Root');

        if ($root === null) {
            throw DocumentNotStampable::unreadable('no document catalog (/Root) was found');
        }

        return $this->write($root, $this->trailerValue('Info'), $this->trailerId());
    }

    private function scan(string $pdf): void
    {
        $offset = 0;
        $length = strlen($pdf);

        while ($offset < $length && preg_match('~(?<![0-9])(\d{1,10})\s+(\d{1,5})\s+obj\b~', $pdf, $m, PREG_OFFSET_CAPTURE, $offset)) {
            $headerPos = (int) $m[0][1];
            $num = (int) $m[1][0];
            $gen = (int) $m[2][0];
            $bodyStart = $headerPos + strlen($m[0][0]);

            $endObj = strpos($pdf, 'endobj', $bodyStart);
            $streamPos = $this->findStreamKeyword($pdf, $bodyStart, $endObj === false ? $length : $endObj);

            if ($streamPos !== null) {
                $dict = trim(substr($pdf, $bodyStart, $streamPos - $bodyStart));
                $dataStart = $streamPos + 6;
                if (($pdf[$dataStart] ?? '') === "\r") {
                    $dataStart++;
                }
                if (($pdf[$dataStart] ?? '') === "\n") {
                    $dataStart++;
                }

                $data = $this->readStreamData($pdf, $dict, $dataStart);
                $after = strpos($pdf, 'endobj', $dataStart + strlen($data));
                $offset = $after === false ? $length : $after + 6;
                $this->objects[$num] = ['gen' => $gen, 'dict' => $dict, 'stream' => $data, 'pos' => $headerPos];

                if (preg_match('~/Type\s*/XRef\b~', $dict)) {
                    $this->trailerSource .= "\n".$dict;
                }

                continue;
            }

            if ($endObj === false) {
                break;
            }

            $this->objects[$num] = ['gen' => $gen, 'dict' => trim(substr($pdf, $bodyStart, $endObj - $bodyStart)), 'stream' => null, 'pos' => $headerPos];
            $offset = $endObj + 6;
        }

        // Classic trailers (also in hybrid files) can carry /Root, /Info and /Encrypt.
        if (preg_match_all('~trailer\s*(<<.*?>>)\s*startxref~s', $pdf, $trailers)) {
            $this->trailerSource .= "\n".implode("\n", $trailers[1]);
        }
    }

    /**
     * The "stream" keyword that follows an object's dictionary, if any, before $limit.
     */
    private function findStreamKeyword(string $pdf, int $from, int $limit): ?int
    {
        $pos = strpos($pdf, 'stream', $from);

        if ($pos === false || $pos >= $limit) {
            return null;
        }

        // The keyword must directly follow the object's dictionary and end its line.
        $dict = rtrim(substr($pdf, $from, $pos - $from));
        $next = $pdf[$pos + 6] ?? '';

        return (str_ends_with($dict, '>>') && ($next === "\r" || $next === "\n")) ? $pos : null;
    }

    private function readStreamData(string $pdf, string $dict, int $dataStart): string
    {
        if (preg_match('~/Length(?![0-9A-Za-z])\s+(\d+)(?!\s+\d+\s+R)~', $dict, $m)) {
            $len = (int) $m[1];
            $tail = ltrim(substr($pdf, $dataStart + $len, 20));
            if (str_starts_with($tail, 'endstream')) {
                return substr($pdf, $dataStart, $len);
            }
        }

        $end = strpos($pdf, 'endstream', $dataStart);
        if ($end === false) {
            throw DocumentNotStampable::unreadable('a stream has no end');
        }

        $data = substr($pdf, $dataStart, $end - $dataStart);
        if (str_ends_with($data, "\r\n")) {
            return substr($data, 0, -2);
        }

        return (str_ends_with($data, "\n") || str_ends_with($data, "\r")) ? substr($data, 0, -1) : $data;
    }

    private function unpackObjectStreams(): void
    {
        $streams = array_filter($this->objects, fn (array $o) => $o['stream'] !== null && preg_match('~/Type\s*/ObjStm\b~', $o['dict']));
        uasort($streams, fn ($a, $b) => $a['pos'] <=> $b['pos']);

        foreach ($streams as $streamNum => $object) {
            $decoded = $this->decode($object['dict'], (string) $object['stream']);

            if (! preg_match('~/First\s+(\d+)~', $object['dict'], $first) || ! preg_match('~/N\s+(\d+)~', $object['dict'], $n)) {
                throw DocumentNotStampable::unreadable('an object stream has no /First or /N');
            }

            $first = (int) $first[1];
            $pairs = preg_split('~\s+~', trim(substr($decoded, 0, $first))) ?: [];
            $entries = [];
            for ($i = 0; $i + 1 < count($pairs) && count($entries) < (int) $n[1]; $i += 2) {
                $entries[] = [(int) $pairs[$i], (int) $pairs[$i + 1]];
            }

            foreach ($entries as $i => [$num, $off]) {
                $end = isset($entries[$i + 1]) ? $first + $entries[$i + 1][1] : strlen($decoded);
                $body = trim(substr($decoded, $first + $off, $end - $first - $off));

                // A later top-level definition (an incremental update) wins over this one.
                if (isset($this->objects[$num]) && $this->objects[$num]['pos'] > $object['pos']) {
                    continue;
                }

                $this->objects[$num] = ['gen' => 0, 'dict' => $body, 'stream' => null, 'pos' => $object['pos']];
            }

            unset($this->objects[$streamNum]);
        }

        $this->objects = array_filter($this->objects, fn (array $o) => ! ($o['stream'] !== null && preg_match('~/Type\s*/(XRef|ObjStm)\b~', $o['dict'])));
    }

    private function decode(string $dict, string $data): string
    {
        if (preg_match('~/Filter\s*(\[[^\]]*\]|/\w+)~', $dict, $filter) && ! preg_match('~^(/FlateDecode|\[\s*/FlateDecode\s*\])$~', trim($filter[1]))) {
            throw DocumentNotStampable::unreadable('an object stream uses a filter other than FlateDecode');
        }

        if (! isset($filter[1])) {
            return $data;
        }

        $out = @gzuncompress($data);
        if ($out === false) {
            $out = @gzinflate($data);
        }
        if ($out === false) {
            throw DocumentNotStampable::unreadable('an object stream could not be decompressed');
        }

        return $out;
    }

    private function trailerValue(string $key): ?string
    {
        if (preg_match_all('~/'.$key.'\s+(\d+\s+\d+\s+R)~', $this->trailerSource, $m)) {
            return (string) end($m[1]);
        }

        return null;
    }

    private function trailerId(): ?string
    {
        if (preg_match_all('~/ID\s*(\[[^\]]*\])~', $this->trailerSource, $m)) {
            return (string) end($m[1]);
        }

        return null;
    }

    private function write(string $root, ?string $info, ?string $id): string
    {
        ksort($this->objects);
        $out = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $offsets = [];

        foreach ($this->objects as $num => $object) {
            $offsets[$num] = [strlen($out), $object['gen']];

            if ($object['stream'] === null) {
                $out .= "{$num} {$object['gen']} obj\n{$object['dict']}\nendobj\n";

                continue;
            }

            $dict = preg_replace('~/Length(?![0-9A-Za-z])\s+\d+(\s+\d+\s+R)?~', '/Length '.strlen($object['stream']), $object['dict'], 1);
            $out .= "{$num} {$object['gen']} obj\n{$dict}\nstream\n{$object['stream']}\nendstream\nendobj\n";
        }

        $size = (int) max(array_keys($offsets) ?: [0]) + 1;
        $xref = strlen($out);
        $out .= "xref\n0 {$size}\n0000000000 65535 f \n";

        for ($i = 1; $i < $size; $i++) {
            $out .= isset($offsets[$i])
                ? sprintf("%010d %05d n \n", $offsets[$i][0], $offsets[$i][1])
                : "0000000000 65535 f \n";
        }

        $out .= "trailer\n<< /Size {$size} /Root {$root}".($info ? " /Info {$info}" : '').($id ? " /ID {$id}" : '')." >>\nstartxref\n{$xref}\n%%EOF\n";

        return $out;
    }
}
