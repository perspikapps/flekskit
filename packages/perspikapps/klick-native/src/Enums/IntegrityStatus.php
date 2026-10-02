<?php

namespace Perspikapps\KlickNative\Enums;

enum IntegrityStatus: string
{
    case Unknown = 'unknown';
    case Ok = 'ok';
    case Compromised = 'compromised';
}
