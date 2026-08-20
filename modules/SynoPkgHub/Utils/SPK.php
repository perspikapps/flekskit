<?php

namespace Modules\SynoPkgHub\Utils;

use Modules\SynoPkgHub\Exceptions\SPKParseError;
use Phar;
use PharData;
use Throwable;

/**
 * Parses a Synology .spk package, which is a plain tar archive (sometimes
 * gzip-compressed) containing an INFO manifest, optional LICENSE/signature
 * files, package icons and install/upgrade wizard configuration.
 */
class SPK
{
    /**
     * Parsed INFO key=value pairs.
     *
     * @var array<string, string>
     */
    public array $info = [];

    /**
     * Extracted icon PNG content keyed by size suffix (e.g. "72", "120", "256").
     *
     * @var array<string, string>
     */
    public array $icons = [];

    public ?string $license = null;

    public ?string $signature = null;

    private PharData $archive;

    /**
     * @throws SPKParseError
     */
    public function __construct(string $filename)
    {
        $this->archive = $this->openArchive($filename);
        $this->parseSPK();
    }

    /**
     * Read an arbitrary archive member's raw content, or null if absent.
     */
    public function member(string $name): ?string
    {
        if (! $this->archive->offsetExists($name)) {
            return null;
        }

        return $this->archive[$name]->getContent();
    }

    /**
     * Whether the given archive member exists.
     */
    public function hasMember(string $name): bool
    {
        return $this->archive->offsetExists($name);
    }

    /**
     * INFO description_<locale> values keyed by locale code. The unsuffixed
     * "description" key is the package's base/English text and is always
     * included under the "enu" locale, unless an explicit description_enu
     * key overrides it.
     *
     * @return array<string, string>
     */
    public function descriptions(): array
    {
        return $this->localisedInfoValues('description');
    }

    /**
     * INFO displayname_<locale> values keyed by locale code, with the same
     * unsuffixed base/English handling as descriptions().
     *
     * @return array<string, string>
     */
    public function displayNames(): array
    {
        return $this->localisedInfoValues('displayname');
    }

    /**
     * @throws SPKParseError
     */
    private function parseSPK(): void
    {
        $infoContent = $this->member('INFO');

        if ($infoContent === null) {
            throw new SPKParseError('Missing INFO file');
        }

        $this->info = $this->parseInfo($infoContent);

        foreach (['package', 'version'] as $key) {
            if (! isset($this->info[$key])) {
                throw new SPKParseError("Missing required INFO key: $key");
            }
        }

        $this->license = $this->member('LICENSE');
        $this->signature = $this->member('syno_signature.asc');
        $this->icons = $this->extractIcons();
    }

    /**
     * Open the .spk as a tar archive. Synology .spk files are plain tar
     * archives, but some are gzip-compressed (.tar.gz); PharData needs the
     * Phar::TAR format hint since the .spk extension isn't auto-detected.
     * PharData transparently decompresses gzip-compressed tar content, so
     * no manual decompression step is needed for either variant.
     *
     * @throws SPKParseError
     */
    private function openArchive(string $filename): PharData
    {
        try {
            return new PharData($filename, 0, null, Phar::TAR);
        } catch (Throwable $e) {
            throw new SPKParseError('Failed to open SPK file: '.$e->getMessage());
        }
    }

    /**
     * Parse the INFO file's shell-style `key="value"` (or unquoted `key=value`)
     * lines into an associative array.
     *
     * @return array<string, string>
     */
    private function parseInfo(string $content): array
    {
        $info = [];

        foreach (preg_split('/\r\n|\r|\n/', $content) as $line) {
            $line = trim($line);

            if ($line === '' || str_starts_with($line, '#')) {
                continue;
            }

            if (! preg_match('/^([A-Za-z0-9_]+)\s*=\s*(.*)$/', $line, $matches)) {
                continue;
            }

            $value = trim($matches[2]);

            if (strlen($value) >= 2 && $value[0] === '"' && substr($value, -1) === '"') {
                $value = substr($value, 1, -1);
            }

            $info[$matches[1]] = $value;
        }

        return $info;
    }

    /**
     * Extract icon members by their known Synology naming convention
     * (unsuffixed PACKAGE_ICON.PNG is the 72px icon; larger sizes are
     * suffixed, e.g. PACKAGE_ICON_120.PNG, PACKAGE_ICON_256.PNG).
     *
     * Member names are checked directly rather than recursively iterating
     * the archive: some real-world .spk files carry macOS AppleDouble
     * resource-fork entries (e.g. "./._PACKAGE_ICON.PNG") that trigger a
     * PharData/RecursiveIteratorIterator bug ("Cannot access phar file
     * entry '/'") when walked.
     *
     * @return array<string, string>
     */
    private function extractIcons(): array
    {
        $icons = [];

        $candidates = ['' => '72', '_72' => '72', '_120' => '120', '_256' => '256'];

        foreach ($candidates as $suffix => $size) {
            $name = "PACKAGE_ICON{$suffix}.PNG";

            if ($this->archive->offsetExists($name)) {
                $icons[$size] = $this->archive[$name]->getContent();
            }
        }

        return $icons;
    }

    /**
     * The unsuffixed key (e.g. "description") is the package's base/English
     * text and is set as "enu" first, so an explicit locale-suffixed key
     * (e.g. "description_enu") always takes precedence when both are
     * present, instead of the base text being discarded outright whenever
     * any other locale is declared.
     *
     * @return array<string, string>
     */
    private function localisedInfoValues(string $prefix): array
    {
        $values = [];

        if (isset($this->info[$prefix])) {
            $values['enu'] = $this->info[$prefix];
        }

        foreach ($this->info as $key => $value) {
            if ($key === $prefix) {
                continue;
            }

            if (preg_match('/^'.$prefix.'_([a-z]+)$/i', $key, $matches)) {
                $values[strtolower($matches[1])] = $value;
            }
        }

        return $values;
    }
}
