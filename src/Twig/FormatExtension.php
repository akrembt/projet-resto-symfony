<?php

namespace App\Twig;

use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;

final class FormatExtension extends AbstractExtension
{
    public function getFilters(): array
    {
        return [
            new TwigFilter('dt', static fn (int $millimes): string => number_format($millimes / 1000, 3, ',', "\u{202F}")."\u{A0}DT"),
            new TwigFilter('date_fr', static fn (\DateTimeInterface $d, string $motif = "EEEE d MMMM y 'à' HH:mm"): string => (string) (new \IntlDateFormatter('fr_FR', pattern: $motif, timezone: $d->getTimezone()))->format($d)),
        ];
    }
}
