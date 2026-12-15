<?php

use App\Providers\AppServiceProvider;
use Laravel\Scout\ScoutServiceProvider;
use TeamTNT\Scout\TNTSearchScoutServiceProvider;

return [
    AppServiceProvider::class,
    ScoutServiceProvider::class,
    TNTSearchScoutServiceProvider::class,
];
