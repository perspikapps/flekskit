<?php

namespace Perspikapps\KlickNative\Enums;

enum RevocationReason: string
{
    case Manager = 'manager';
    case SignedOut = 'signed_out';
    case RefreshReuse = 'refresh_reuse';
    case AccessLost = 'access_lost';
    case Replaced = 'replaced';
}
