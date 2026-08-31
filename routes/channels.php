<?php

use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('library', function ($user) {
    return $user !== null;
});