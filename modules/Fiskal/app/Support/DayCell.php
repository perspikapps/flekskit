<?php

namespace Modules\Fiskal\Support;

/**
 * One circle on the month grid, and the rules for painting it.
 *
 * The three layers are independent by design:
 *   fill      grey when undefined, the country colour otherwise; hatched when
 *             the day is still in the future, because a plan is not a fact
 *   modifier  pastel plus a lock icon once the period is closed
 *   border    red solid when locked, blue dotted when travelling, both when both
 */
final readonly class DayCell
{
    public const GREY = '#9CA3AF';

    public const LOCK_BORDER = '#DC2626';

    public const TRANSPORT_BORDER = '#2563EB';

    public function __construct(
        public string $date,
        public int $dayNumber,
        public bool $inMonth,
        public ?int $countryId,
        public ?string $color,
        public bool $isFuture,
        public bool $isToday,
        public bool $isLocked,
        public bool $isTransport,
        public ?string $transportGroupId,
        public bool $isClosed,
        public bool $joinsPrevious = false,
        public bool $joinsNext = false,
    ) {}

    public function withPill(bool $joinsPrevious, bool $joinsNext): self
    {
        return new self(
            $this->date, $this->dayNumber, $this->inMonth, $this->countryId, $this->color,
            $this->isFuture, $this->isToday, $this->isLocked, $this->isTransport,
            $this->transportGroupId, $this->isClosed, $joinsPrevious, $joinsNext,
        );
    }

    public function isGrey(): bool
    {
        return $this->countryId === null;
    }

    /**
     * The colour actually painted, after the closed-period pastel modifier.
     */
    public function fillColor(): string
    {
        $base = $this->color ?? self::GREY;

        return $this->isClosed ? self::mixWithWhite($base, 0.55) : $base;
    }

    /**
     * Future days are hatched in their own colour: same identity, visibly not
     * yet true.
     */
    public function background(): string
    {
        $color = $this->fillColor();

        if (! $this->isFuture) {
            return "background-color: {$color};";
        }

        $stripe = self::mixWithWhite($color, 0.35);

        return "background-image: repeating-linear-gradient(45deg, {$color} 0 4px, {$stripe} 4px 8px);";
    }

    /**
     * Red outside, blue inside when a day is both locked and travelling.
     */
    public function border(): string
    {
        return match (true) {
            $this->isLocked && $this->isTransport => 'border: 2px solid '.self::LOCK_BORDER
                .'; box-shadow: inset 0 0 0 2px '.self::TRANSPORT_BORDER.';',
            $this->isLocked => 'border: 2px solid '.self::LOCK_BORDER.';',
            $this->isTransport => 'border: 2px dotted '.self::TRANSPORT_BORDER.';',
            default => 'border: 2px solid transparent;',
        };
    }

    /**
     * Black or white, whichever actually contrasts with the fill.
     *
     * Chosen by WCAG contrast ratio rather than by a lightness guess: the
     * pastel of a dark country colour lands in the middle of the range, where
     * guessing gets it wrong and the day number becomes unreadable.
     */
    public function textColor(): string
    {
        $luminance = self::luminance($this->fillColor());

        $againstBlack = ($luminance + 0.05) / 0.05;
        $againstWhite = 1.05 / ($luminance + 0.05);

        return $againstBlack >= $againstWhite ? '#111827' : '#FFFFFF';
    }

    public function style(): string
    {
        return $this->background().$this->border().'color: '.$this->textColor().';';
    }

    /**
     * Ratio applied to the white side of the mix: 0.55 gives the pastel used
     * for settled periods.
     */
    public static function mixWithWhite(string $hex, float $ratio): string
    {
        [$r, $g, $b] = self::toRgb($hex);

        return sprintf(
            '#%02X%02X%02X',
            (int) round($r + (255 - $r) * $ratio),
            (int) round($g + (255 - $g) * $ratio),
            (int) round($b + (255 - $b) * $ratio),
        );
    }

    /**
     * @return array{0: int, 1: int, 2: int}
     */
    public static function toRgb(string $hex): array
    {
        $hex = ltrim($hex, '#');

        if (strlen($hex) === 3) {
            $hex = $hex[0].$hex[0].$hex[1].$hex[1].$hex[2].$hex[2];
        }

        return [
            (int) hexdec(substr($hex, 0, 2)),
            (int) hexdec(substr($hex, 2, 2)),
            (int) hexdec(substr($hex, 4, 2)),
        ];
    }

    /**
     * Relative luminance, sRGB gamma corrected.
     */
    public static function luminance(string $hex): float
    {
        $channels = array_map(function (int $channel): float {
            $value = $channel / 255;

            return $value <= 0.03928 ? $value / 12.92 : (($value + 0.055) / 1.055) ** 2.4;
        }, self::toRgb($hex));

        return 0.2126 * $channels[0] + 0.7152 * $channels[1] + 0.0722 * $channels[2];
    }
}
