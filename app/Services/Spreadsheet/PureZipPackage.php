<?php

namespace App\Services\Spreadsheet;

use RuntimeException;

/**
 * Pembaca dan penulis paket ZIP (.xlsm / .xlsx) yang mendukung PHP ZipArchive
 * sekaligus fallback pure-PHP berbasis zlib agar tetap berjalan walau ext-zip tidak aktif.
 */
class PureZipPackage
{
    /** @var array<string, string> Map nama entry ZIP -> isi biner mentah */
    private array $entries = [];

    public static function fromFile(string $path, bool $forcePurePhp = false): self
    {
        if (!is_file($path)) {
            throw new RuntimeException("Template file not found: {$path}");
        }

        $package = new self();
        if (!$forcePurePhp && class_exists(\ZipArchive::class)) {
            $zip = new \ZipArchive();
            if ($zip->open($path) !== true) {
                throw new RuntimeException("Unable to open ZIP archive: {$path}");
            }
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $name = $zip->getNameIndex($i);
                $data = $zip->getFromIndex($i);
                if ($name !== false && $data !== false) {
                    $package->entries[$name] = $data;
                }
            }
            $zip->close();

            return $package;
        }

        $raw = file_get_contents($path);
        if ($raw === false) {
            throw new RuntimeException("Unable to read ZIP bytes: {$path}");
        }
        $package->entries = self::parseCentralDirectory($raw);

        return $package;
    }

    public function has(string $name): bool
    {
        return array_key_exists($name, $this->entries);
    }

    public function get(string $name): ?string
    {
        return $this->entries[$name] ?? null;
    }

    public function set(string $name, string $content): void
    {
        $this->entries[$name] = $content;
    }

    public function delete(string $name): void
    {
        unset($this->entries[$name]);
    }

    /**
     * @return array<int, string>
     */
    public function names(): array
    {
        return array_keys($this->entries);
    }

    public function saveTo(string $outputPath, bool $forcePurePhp = false): void
    {
        $dir = dirname($outputPath);
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        if (!$forcePurePhp && class_exists(\ZipArchive::class)) {
            $zip = new \ZipArchive();
            if ($zip->open($outputPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
                throw new RuntimeException("Unable to create ZIP archive: {$outputPath}");
            }
            foreach ($this->entries as $name => $content) {
                $zip->addFromString($name, $content);
            }
            $zip->close();

            return;
        }

        $bytes = $this->toBinaryString();
        if (file_put_contents($outputPath, $bytes) === false) {
            throw new RuntimeException("Unable to write ZIP archive: {$outputPath}");
        }
    }

    public function toBinaryString(): string
    {
        $localData = '';
        $centralDir = '';
        $offset = 0;
        $count = 0;

        foreach ($this->entries as $name => $content) {
            $nameLen = strlen($name);
            $uncompressedLen = strlen($content);
            $crc = crc32($content) & 0xFFFFFFFF;

            $compressed = gzdeflate($content, 6);
            if ($compressed !== false && strlen($compressed) < $uncompressedLen) {
                $method = 8; // Deflate
                $payload = $compressed;
            } else {
                $method = 0; // Store
                $payload = $content;
            }
            $compressedLen = strlen($payload);

            // Local file header (30 bytes + filename)
            $localHeader = pack(
                'VvvvvvVVVvv',
                0x04034B50,
                20,              // version needed to extract (2.0)
                0x0800,          // UTF-8 filename flag
                $method,
                0,               // mod time
                0x5421,          // mod date (2022-01-01)
                $crc,
                $compressedLen,
                $uncompressedLen,
                $nameLen,
                0                // extra len
            );

            $localData .= $localHeader . $name . $payload;

            // Central directory header (46 bytes + filename)
            $centralDir .= pack(
                'VvvvvvvVVVvvvvvVV',
                0x02014B50,
                20,              // version made by
                20,              // version needed
                0x0800,          // UTF-8 flag
                $method,
                0,
                0x5421,
                $crc,
                $compressedLen,
                $uncompressedLen,
                $nameLen,
                0,               // extra len
                0,               // comment len
                0,               // disk start
                0,               // internal attrs
                0,               // external attrs
                $offset          // local header offset
            ) . $name;

            $offset += strlen($localHeader) + $nameLen + $compressedLen;
            $count++;
        }

        $cdSize = strlen($centralDir);
        $eocd = pack(
            'VvvvvVVv',
            0x06054B50,
            0,
            0,
            $count,
            $count,
            $cdSize,
            $offset,
            0
        );

        return $localData . $centralDir . $eocd;
    }

    /**
     * Baca Central Directory agar flag bit-3 (size=0 di local header) tetap terbaca akurat.
     *
     * @return array<string, string>
     */
    private static function parseCentralDirectory(string $raw): array
    {
        $len = strlen($raw);
        $eocdPos = strrpos($raw, "\x50\x4b\x05\x06");
        if ($eocdPos === false || $eocdPos + 22 > $len) {
            throw new RuntimeException('Invalid ZIP: EOCD signature not found.');
        }

        $eocd = unpack('Vsig/vdisk/vcdDisk/vdiskEntries/vtotalEntries/VcdSize/VcdOffset/vcommentLen', substr($raw, $eocdPos, 22));
        $cdOffset = $eocd['cdOffset'];
        $totalEntries = $eocd['totalEntries'];

        $entries = [];
        $pos = $cdOffset;

        for ($i = 0; $i < $totalEntries; $i++) {
            if (substr($raw, $pos, 4) !== "\x50\x4b\x01\x02") {
                throw new RuntimeException('Invalid ZIP: Central Directory signature mismatch.');
            }
            $hdr = unpack(
                'Vsig/vverMade/vverNeed/vflag/vmethod/vmtime/vmdate/Vcrc/VcompSize/VuncompSize/vnameLen/vextraLen/vcommentLen/vdiskStart/vinternalAttr/VexternalAttr/VlocalOffset',
                substr($raw, $pos, 46)
            );
            $name = substr($raw, $pos + 46, $hdr['nameLen']);
            $pos += 46 + $hdr['nameLen'] + $hdr['extraLen'] + $hdr['commentLen'];

            if (str_ends_with($name, '/')) {
                continue;
            }

            $lPos = $hdr['localOffset'];
            $localHdr = unpack('Vsig/vverNeed/vflag/vmethod/vmtime/vmdate/Vcrc/VcompSize/VuncompSize/vnameLen/vextraLen', substr($raw, $lPos, 30));
            $dataStart = $lPos + 30 + $localHdr['nameLen'] + $localHdr['extraLen'];
            $compressedData = substr($raw, $dataStart, $hdr['compSize']);

            if ($hdr['method'] === 0) {
                $data = $compressedData;
            } elseif ($hdr['method'] === 8) {
                $data = gzinflate($compressedData);
                if ($data === false) {
                    throw new RuntimeException("Failed to inflate ZIP entry: {$name}");
                }
            } else {
                throw new RuntimeException("Unsupported ZIP compression method {$hdr['method']} for {$name}");
            }

            $entries[$name] = $data;
        }

        return $entries;
    }
}
