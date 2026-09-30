<?php

namespace Perspikapps\KlickNative\Enums;

/**
 * Machine readable codes of the kit's JSON error envelope:
 * {"error": {"code": "...", "message": "...", "retry_after": ?int}}.
 */
enum ErrorCode: string
{
    case ValidationFailed = 'validation_failed';
    case EnrollmentInvalid = 'enrollment_invalid';
    case InvalidCredentials = 'invalid_credentials';
    case TwoFactorRequired = 'two_factor_required';
    case TwoFactorInvalid = 'two_factor_invalid';
    case TeamSelectionRequired = 'team_selection_required';
    case SurfaceNotAvailable = 'surface_not_available';
    case DeviceRevoked = 'device_revoked';
    case DeviceMismatch = 'device_mismatch';
    case TokenExpired = 'token_expired';
    case RefreshInvalid = 'refresh_invalid';
    case RefreshReuseDetected = 'refresh_reuse_detected';
    case SignatureInvalid = 'signature_invalid';
    case ClockSkew = 'clock_skew';
    case Replayed = 'replayed';
    case InProgress = 'in_progress';
    case PayloadTooLarge = 'payload_too_large';
    case UpgradeRequired = 'upgrade_required';
    case RateLimited = 'rate_limited';
}
