<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        /**
         * Rate limiting calibrado para rajadas legítimas de chunks de 128KB.
         * Um arquivo de 20MB gera até 160 chunks; permite enviar múltiplos arquivos
         * consecutivos sem bloquear o paciente, mantendo proteção contra abuso.
         */
        RateLimiter::for('guiche-chunks', function (Request $request): Limit {
            $slug = (string) $request->route('slug', 'unknown');

            return Limit::perMinute(600)->by($request->ip().'|'.$slug);
        });
    }
}
