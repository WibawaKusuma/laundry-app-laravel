<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    $host = request()->getHost();
    $centralDomains = config('tenancy.central_domains', ['127.0.0.1', 'localhost']);
    if (!in_array($host, $centralDomains, true)) {
        return redirect()->route('pos.index');
    }
    return redirect()->route('superadmin.dashboard');
});
