<?php

namespace App;

use Symfony\Bundle\FrameworkBundle\Kernel\MicroKernelTrait;
use Symfony\Component\HttpKernel\Kernel as BaseKernel;

class Kernel extends BaseKernel
{
    use MicroKernelTrait;

    public function __construct(string $environment, bool $debug)
    {
        // Tous les horaires (services, réservations) sont exprimés à l'heure du restaurant.
        date_default_timezone_set('Africa/Tunis');
        parent::__construct($environment, $debug);
    }
}
