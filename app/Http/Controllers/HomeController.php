<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;
use App\Models\DispatcherRides;
use App\Models\Settings;
use App\Models\Requests;
use App\Models\RentalOrder;
use App\Models\Currency;
use App\Models\DeliveryCharges;
use App\Models\Driver;
use App\Helpers\Helper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Auth;

class HomeController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }
    
    public function index()
    {
        $data = $this->getOnRides();
        $LatLong = Helper::getLatLong();
        $mapType = Settings::pluck('map_for_application')->first();
        $googleMapKey = Settings::pluck('google_map_api_key')->first();
        return view('home')->with('data',$data)->with('latlong',$LatLong)->with('mapType',$mapType)->with('googleMapKey',$googleMapKey);
    }

    public function getOnRides()
    {
        $dispatcher_id = auth()->user()->id;
        
        $data = [];

        $rides = Requests::join('dispatcher_user', 'dispatcher_user.id', '=', 'requete.dispatcher_id')
            ->join('conducteur', 'conducteur.id', '=', 'requete.id_conducteur')
            ->join('vehicule','vehicule.id_conducteur','=','requete.id_conducteur')
            ->join('type_vehicule','type_vehicule.id','=','vehicule.id_type_vehicule')
            ->select(
                'conducteur.nom as firstName',
                'conducteur.prenom as lastName',
                'conducteur.latitude',
                'conducteur.longitude',
                'conducteur.phone as phoneNumber',
                'vehicule.numberplate',
                'type_vehicule.libelle as vehicle_type'
            )
            ->where('requete.dispatcher_id', $dispatcher_id)
            ->where('requete.statut', 'on ride')
            ->where('requete.ride_type', 'dispatcher')
            ->orderBy('requete.id', 'desc')
            ->get();

        foreach ($rides as $row) {
            $data[] = [
                'name' => $row->firstName . ' ' . $row->lastName,
                'mobile' => $row->phoneNumber,
                'vehicle_number' => $row->numberplate,
                'vehicle_type_name' => $row->vehicle_type,
                'latlong' => [$row->latitude, $row->longitude],
                'type' => 'Ride'
            ];
        }

        $rentals = RentalOrder::join('conducteur', 'conducteur.id', '=', 'rental_orders.id_conducteur')
            ->join('vehicule','vehicule.id_conducteur','=','rental_orders.id_conducteur')
            ->join('type_vehicule','type_vehicule.id','=','vehicule.id_type_vehicule')
            ->select(
                'conducteur.nom as firstName',
                'conducteur.prenom as lastName',
                'conducteur.latitude',
                'conducteur.longitude',
                'conducteur.phone as phoneNumber',
                'vehicule.numberplate',
                'type_vehicule.libelle as vehicle_type'
            )
            ->where('rental_orders.dispatcher_id', $dispatcher_id)
            ->where('rental_orders.status', 'on ride')
            ->orderBy('rental_orders.id', 'desc')
            ->get();

        foreach ($rentals as $row) {
            $data[] = [
                'name' => $row->firstName . ' ' . $row->lastName,
                'mobile' => $row->phoneNumber,
                'vehicle_number' => $row->numberplate,
                'vehicle_type_name' => $row->vehicle_type,
                'latlong' => [$row->latitude, $row->longitude],
                'type' => 'Rental'
            ];
        }

        return $data;
    }

     public function getDistance(Request $request){
        
        $vehicle_type = $request->input('vehicle_type');
        $pickup_lat = $request->input('pickup_lat');
        $pickup_lng = $request->input('pickup_lng');
        $drop_lat = $request->input('drop_lat');
        $drop_lng = $request->input('drop_lng');
        
        $deliveryCharge = DeliveryCharges::where('id_vehicle_type','=',$vehicle_type)->first();
        $minimum_delivery_charges_within_km = $deliveryCharge->minimum_delivery_charges_within_km;
        $minimum_delivery_charges = $deliveryCharge->minimum_delivery_charges;
        $delivery_charges_per_km = $deliveryCharge->delivery_charges_per_km;
        
        $currencyData = Currency::where('statut','yes')->first();
        $currency = $currencyData->symbole ? $currencyData->symbole : '$';

        $settings = Settings::first();
        $mapType = $settings->map_for_application;
        $google_map_api_key = $settings->google_map_api_key;
        
        if( $mapType == "OSM"){ 

            // Validate inputs
            if (!is_numeric($pickup_lat) || !is_numeric($pickup_lng) || !is_numeric($drop_lat) || !is_numeric($drop_lng)) {
                return response()->json(['error' => trans('lang.invalid_coordinates')]);
            }
            if ($pickup_lat < -90 || $pickup_lat > 90 || $drop_lat < -90 || $drop_lat > 90 || 
                $pickup_lng < -180 || $pickup_lng > 180 || $drop_lng < -180 || $drop_lng > 180) {
                return response()->json(['error' => trans('lang.latitude_or_longitude_out_of_bounds')]);
            }
            // Encode URL properly
            $url = "https://router.project-osrm.org/route/v1/driving/" . urlencode("$pickup_lng,$pickup_lat;$drop_lng,$drop_lat") . "?overview=false";
            
            $distance_data =  @file_get_contents($url); 
            if ($distance_data === FALSE) {
                return response()->json(['error' => 'Failed to fetch route data']);
            }

            $distance_data = json_decode($distance_data, true);
            if (isset($distance_data['routes'][0])) {
                $distance = $distance_data['routes'][0]['distance'] / 1000; // Convert meters to km
                $duration_old = $distance_data['routes'][0]['duration'] / 60; // Convert seconds to minutes
                $hours = floor($duration_old / 60);
                $minutes = round($duration_old % 60);
                $duration = "{$hours}h {$minutes}m";
            } else {
                $distance = 0;
                $duration = "Om";
            }

            if ($distance > $minimum_delivery_charges_within_km) {
                $amount = $distance * $delivery_charges_per_km;
            } else {
                $amount = $minimum_delivery_charges;
            }

            $data = [
                'distance' => $distance,
                'duration' => $duration,
                'amount' => $amount,
                'currency' => $currency
            ];
            
            return response()->json($data);

        } else {

            $distance_data = file_get_contents(
                'https://maps.googleapis.com/maps/api/distancematrix/json?units=imperial&origins='.$pickup_lat.'%2C'.$pickup_lng.'&destinations='.$drop_lat.'%2C'.$drop_lng.'&key='.$google_map_api_key
            );
            
            $distance_arr = json_decode($distance_data, true);

            $element = $distance_arr['rows'][0]['elements'][0];
            $distance_meters = $element['distance']['value'] ?? 0;
            $distance_km = $distance_meters / 1000;
            $duration = $element['duration']['text'] ?? null;

            if ($distance_km > $minimum_delivery_charges_within_km) {
                $amount = $distance_km * $delivery_charges_per_km;
            } else {
                $amount = $minimum_delivery_charges;
            }
            
            $data = [
                'distance' => $distance_km,
                'duration' => $duration,
                'amount' => $amount,
                'currency' => $currency
            ];
            
            return response()->json($data);
        }
    }

    public function getDrivers(Request $request){
        
        $user = Auth::user();

        $vehicle_type = $request->input('vehicle_type');
        $service_type = $request->input('service_type');

        $driversQuery = Driver::select('conducteur.*')
        ->join('vehicule', 'vehicule.id_conducteur', '=', 'conducteur.id')
        ->where('conducteur.role', 'driver')
        ->where('conducteur.statut', 'yes')
        ->where('conducteur.online', 'yes')
        ->where(function ($q) use ($service_type) {
            $q->where('conducteur.service_type', 'LIKE', "%$service_type%");
        });

        if ($vehicle_type !== 'all' && !empty($vehicle_type)) {
            $driversQuery->where('vehicule.id_type_vehicule', $vehicle_type);
        }

        if ($user->isOwner == "yes" && !empty($user->ownerId)) {
            // Show only drivers under this owner
            $driversQuery->where('conducteur.ownerId', $user->ownerId);
        } elseif ($user->isOwner != "yes") {
            // Show ALL drivers (individual + fleet), but NOT owners
            $driversQuery->where(function ($q) {
                $q->where('conducteur.isOwner', 'false');
            });
        }
        
        $drivers = $driversQuery->orderBy('conducteur.prenom', 'asc')->orderBy('conducteur.nom', 'asc')->get();

        return response()->json(['data' => $drivers]);
    }
}