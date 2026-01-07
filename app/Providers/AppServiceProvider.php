<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\Models\Requests;
use App\Observers\RideObserver;
use App\Models\Review;
use App\Models\Settings;
use App\Observers\ReviewObserver;
use Illuminate\Support\Facades\View;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        //
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {

        Requests::observe(RideObserver::class);
        Review::observe(ReviewObserver::class);

        View::composer('*', function ($view) {
            
            $app_setting = Settings::first();

            //Store service json
            if(!empty($app_setting->serviceJsonData)){
                $jsonData = $app_setting->serviceJsonData;
                $jsonDecoded = json_decode($jsonData);
                if (json_last_error() === JSON_ERROR_NONE) {
                    $destinationFolder = storage_path('app/firebase');
                    $destinationFile = $destinationFolder . '/credentials.json';
                    if (!file_exists($destinationFolder)) {
                        mkdir($destinationFolder, 0777, true);
                    }
                    file_put_contents($destinationFile, $jsonData);
                }
            }

            setcookie('admin_panel_color', $app_setting->adminpanel_color, time() + 3600, "/");
            setcookie('admin_panel_sec_color', $app_setting->adminpanel_sec_color, time() + 3600, "/");

            $view->with([
                'app_setting' => $app_setting,
                'admin_panel_color' => $app_setting->adminpanel_color ? $app_setting->adminpanel_color : '#facc15',
                'admin_panel_sec_color' => $app_setting->adminpanel_sec_color ? $app_setting->adminpanel_sec_color : '#6365f1',
            ]);
        });
    }
}
