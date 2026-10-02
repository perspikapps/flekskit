<?php

namespace Perspikapps\KlickNative\Enums;

enum OutboxStatus: string
{
    case Pending = 'pending';
    case Sending = 'sending';
    case Sent = 'sent';
    case Dead = 'dead';
}
