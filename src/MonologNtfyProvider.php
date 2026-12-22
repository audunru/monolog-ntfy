<?php

namespace audunru\MonologNtfy;

use audunru\MonologNtfy\Handlers\NtfyHandler;
use GuzzleHttp\Client;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;

class MonologNtfyProvider extends PackageServiceProvider
{
    public function configurePackage(Package $package): void
    {
        $package
            ->name('monolog-ntfy')
            ->hasConfigFile();
    }

    public function packageRegistered()
    {
        // PSR-18 has no timeout per request, so the client must have it
        $this->app->bind('monolog-ntfy.client', fn () => new Client(['connect_timeout' => 2, 'timeout' => 5]));

        foreach (config('monolog-ntfy.bindings', []) as $abstract => $implementation) {
            $this->app->when(NtfyHandler::class)
                ->needs($abstract)
                ->give($implementation);
        }
    }
}
