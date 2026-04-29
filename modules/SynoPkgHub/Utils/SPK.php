<?php

declare(strict_types=1);

namespace Modules\SynoPkgHub\Utils;

use Modules\SynoPkgHub\Exceptions\SPKParseError;
use ZipArchive;

class SPK
{
    public $info = [];

    public $icons = [];

    public $wizards = [];

    public $license = null;

    public $signature = null;

    public $conf_dependencies = null;

    public $conf_conflicts = null;

    public $conf_privilege = null;

    public $conf_resource = null;

    /**
     * SPK constructor.
     *
     * @param  string  $filename  SPK file path
     *
     * @throws SPKParseError
     */
    public function __construct(string $filename)
    {
        $this->filename = $filename;
        $this->parseSPK();
    }

    /**
     * Parse the SPK file and extract information.
     *
     * @throws SPKParseError
     */
    private function parseSPK(): void
    {
        $zip = new ZipArchive();
        if ($zip->open($this->filename) === true) {
            $infoContent = $zip->getFromName('INFO');
            if ($infoContent === false) {
                throw new SPKParseError('Missing INFO file');
            }

            $this->info = json_decode($infoContent, true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                throw new SPKParseError('Invalid INFO file format');
            }

            // Validate required keys
            $requiredKeys = ['package', 'version', 'checksum'];
            foreach ($requiredKeys as $key) {
                if (! isset($this->info[$key])) {
                    throw new SPKParseError("Missing required INFO key: {$key}");
                }
            }

            // Read LICENSE file
            $licenseContent = $zip->getFromName('LICENSE');
            if ($licenseContent !== false) {
                $this->license = $licenseContent;
            }

            // Read syno_signature.asc file
            $signatureContent = $zip->getFromName('syno_signature.asc');
            if ($signatureContent !== false) {
                $this->signature = $signatureContent;
            }

            $zip->close();
        } else {
            throw new SPKParseError('Failed to open SPK file');
        }
    }
}
