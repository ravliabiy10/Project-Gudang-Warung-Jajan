<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Halaman Volt (settings) menggunakan layout utama Gudang Warung Jajan
        config()->set('livewire.component_layout', 'components.layouts.app');
    }
}
