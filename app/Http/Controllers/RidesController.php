<?php

namespace App\Http\Controllers;

use App\Models\Requests;
use App\Models\Currency;
use App\Models\Driver;
use App\Models\VehicleType;
use App\Models\Settings;
use App\Models\UserApp;
use App\Models\Tax;
use App\Models\Notification;
use App\Models\Vehicle;
use App\Helpers\Helper;
use App\Jobs\AssignDriverJob;
use App\Http\Controllers\GcmController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Input;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Validator;

class RidesController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index(Request $request, $id = null)
    {

        $dispatcher_id = Auth::user()->id;
        $currency = Currency::where('statut', 'yes')->first();
        
        $query = Requests::where('dispatcher_id', $dispatcher_id)->orderBy('creer', 'DESC');

        if ($request->filled('ride_status')) {
            $query->where('statut', 'LIKE', '%' . $request->ride_status . '%');
        }
        $rides = $query->paginate(20);

        return view('rides.index', [
            'rides' => $rides,
            'currency' => $currency,
            'id' => $dispatcher_id,
        ]);
    }

    public function show($id)
    {   
        $currency = Currency::where('statut', 'yes')->first();
        $mapType = Settings::pluck('map_for_application')->first();
        $googleMapKey = Settings::pluck('google_map_api_key')->first();
        $ride = Requests::leftjoin('user_app', 'user_app.id', '=', 'requete.id_user_app')
        ->join('payment_method','payment_method.id','=','requete.id_payment_method')
        ->leftjoin('conducteur','conducteur.id','=','requete.id_conducteur')
        ->leftjoin('dispatcher_user','dispatcher_user.id','=','requete.dispatcher_id')
        ->leftjoin('vehicule','vehicule.id_conducteur','=','requete.id_conducteur')
        ->leftjoin('type_vehicule','type_vehicule.id','=','vehicule.id_type_vehicule')
       ->leftjoin('brands','vehicule.brand','=','brands.id')
       ->leftjoin('car_model','vehicule.model','=','car_model.id')
        ->select('requete.*','payment_method.libelle as payment_methods','type_vehicule.libelle as vehicle_type','conducteur.nom as driverNom','conducteur.prenom as driverPreNom',
            'conducteur.phone as driverPhone','conducteur.email as driverEmail','conducteur.photo_path',
             'user_app.nom as userNom','user_app.prenom as userPreNom','user_app.phone as userPhone',
            'user_app.email as userEmail','vehicule.numberplate','brands.name as brand','car_model.name as model','vehicule.car_make'
            )
        ->where('requete.id', $id)
        ->first();
        if (!$ride) {
            return redirect(route('rides'))->withErrors(['error' => "Ride with ID $id not found"]);
        }

        $montant = $ride->montant;
        $tax = json_decode($ride->tax, true);
        $discount = $ride->discount;
        $tip = $ride->tip_amount;
        $totalAmount = floatval($montant) - floatval($discount);
        $totalTaxAmount = 0;
        if (!empty($tax)) {
            for ($i = 0; $i < sizeof($tax); $i++) {
                $data = $tax[$i];
                if ($data['type'] == "Percentage") {
                    $taxValue = (floatval($data['value']) * $totalAmount) / 100;
                } else {
                    $taxValue = floatval($data['value']);
                }
                $totalTaxAmount += $taxValue;
            }
            $totalAmount = floatval($totalAmount) + floatval($totalTaxAmount);
        }
        
        $totalAmount = floatval($totalAmount) + floatval($tip);

        return view("rides.show")->with("ride", $ride)->with("currency", $currency)->with('mapType',$mapType)->with('googleMapKey',$googleMapKey)->with('totalAmount',$totalAmount);
    }

    public function rideBook()
    {
        $vehicleType = VehicleType::all();
        $UserApp = UserApp::orderBy('prenom','asc')->orderBy('nom','asc')->get();
        $LatLong = Helper::getLatLong();
        $mapType = Settings::pluck('map_for_application')->first();
        $googleMapKey = Settings::pluck('google_map_api_key')->first();

        return view('rides.book')->with('vehicleType', $vehicleType)->with('UserApp', $UserApp)->with('latlong',$LatLong)->with('mapType', $mapType)->with('googleMapKey', $googleMapKey);
    }

    public function rideBookStore(Request $request)
    {
        $user = Auth::user();
        $user_id = $user->id;
        $validator = Validator::make($request->all(), $rules = [
            'user_id' => 'required',
            'pickup' => 'required',
            'dropup' => 'required',
            'vehicle_id' => 'required',
            'driver_id'  => 'required_if:driver_assign,manual',
        ], $messages = [
            'user_id.required' => trans('lang.the_user_field_is_required'),
            'phone.required' => trans('lang.the_phone_field_is_required'),
            'pickup.required' => trans('lang.the_pickup_field_is_required'),
            'dropup.required' => trans('lang.the_dropup_field_is_required'),
            'vehicle_id.required' => trans('lang.the_vehicle_type_field_is_required'),
            'driver_id.required' => trans('lang.the_driver_field_is_required'),
        ]);
        if ($validator->fails()) {
            return redirect('ride-book')->withErrors($validator)->with(['message' => $messages])->withInput();
        }
        
        $settings = Settings::first();
        $delivery_distance = $settings->delivery_distance;
        $earthRadius = $delivery_distance == "KM" ? "6371" : "3959";
        $radius = $settings->driver_radios;
        $minimum_wallet_balance = $settings->minimum_deposit_amount ? $settings->minimum_deposit_amount : 0;
        $mapType = $settings->map_for_application;
        $google_map_api_key = $settings->google_map_api_key;
        $accept_reject_time = $settings->trip_accept_reject_driver_time_sec ? $settings->trip_accept_reject_driver_time_sec : 0;
        
        $vehicle_type_id = $request->get('vehicle_id');
        $lat_source = $request->get('pickup_lat');
        $lng_source = $request->get('pickup_long');
        $driver_assign = $request->get('driver_assign');
        $driver_id = $request->get('driver_id');
        
        $userZoneId = Helper::getUserZoneId($lat_source, $lng_source);
        if (empty($userZoneId)) {
             return redirect()->route('ridebook')->withErrors(['error' => trans('lang.no_zone_found')]);
        }

        if($driver_assign == "manual"){
            
            $eligibilityResult = Helper::isDriverEligibleForRide($driver_id, $lat_source, $lng_source, $vehicle_type_id, $userZoneId);
            if (!$eligibilityResult['eligible']) {
                return redirect()->route('ridebook')->withErrors(['error' => trans('lang.driver_does_not_meet_criteria')]);
            }
            if (!Helper::isDriverBookingAllowed($driver_id, 'subscriptionTotalOrders')) {
                return redirect()->route('ridebook')->withErrors(['error' => trans('lang.driver_do_not_have_valid_plan')]);
            }

            $newDriver = Driver::find($driver_id);
           
            if($newDriver->driver_on_ride == "yes"){
                return redirect()->route('ridebook')->withErrors(['error' => trans('lang.driver_on_ride')]);
            }

            $country = '';
            if($mapType == "Google" && !empty($google_map_api_key)){
                $url = "https://maps.googleapis.com/maps/api/geocode/json?latlng={$lat_source},{$lng_source}&key={$google_map_api_key}";
                $response = file_get_contents($url);
                $data = json_decode($response, true);
                if (!empty($data['results'][0]['address_components'])) {
                    foreach ($data['results'][0]['address_components'] as $component) {
                        if (in_array('country', $component['types'])) {
                            $country = $component['long_name'];
                            break;
                        }
                    }
                }
            }else{
                $addressResponse = Http::withHeaders([
                    'User-Agent' => env('APP_NAME','Cabme')
                    ])->get("https://nominatim.openstreetmap.org/reverse",[
                    'lat' => $lat_source,
                    'lon' => $lng_source,
                    'format' => 'json'
                ]);
                $country = optional($addressResponse->json('address'))['country'] ?? '';
            }
            
            if($country){
                $taxes = Tax::where('statut','yes')->where('country',$country)->get()->toArray();
            }else{
                $taxes = Tax::where('statut','yes')->get()->toArray();
            }

            $booking = Requests::create([
                'id_user_app' => $request->get('user_id'),
                'latitude_depart' => $request->get('pickup_lat'),
                'longitude_depart' => $request->get('pickup_long'),
                'latitude_arrivee' => $request->get('drop_lat'),
                'longitude_arrivee' => $request->get('drop_lng'),
                'depart_name' => $request->get('pickup'),
                'destination_name' => $request->get('dropup'),
                'number_poeple' => $request->get('number_poeple'),
                'total_children' => 0,
                'vehicle_type_id' => $vehicle_type_id,
                'distance' => $request->get('distance'),
                'distance_unit' => $settings->delivery_distance,
                'montant' => $request->get('montant'),
                'duree' => $request->get('duree'),
                'statut' => 'confirmed',
                'creer' => date('Y-m-d H:i:s'),
                'modifier' => date('Y-m-d H:i:s'),
                'otp' => random_int(100000, 999999),
                'booking_number' => "#".random_int(100000, 999999),
                'otp_created' => now(),
                'statut_paiement' => 'no',
                'admin_commission_type' => null,
                'tax' => json_encode($taxes),
                'discount_type' => null,
                'stops' => $request->get('stops') ? $request->get('stops') : null,
                'id_payment_method' => '5',
                'ride_type' => 'dispatcher',
                'dispatcher_id' => $user_id,
                'driver_assign' => $driver_assign
            ]);
            
            //Reset limit
            Helper::resetDriverSubscriptionLimit($driver_id, 'subscriptionTotalOrders', 'dec');

            //assign driver to booking
            $booking->id_conducteur = $newDriver->id;
            $booking->save();

            //send notification to driver
            $fcm_token = $newDriver->fcm_id;
            if (!empty($fcm_token)) {
                $title = "New ride booking available";
                $msg = "A new ride booking has been assigned to you.";
                $message = array("body" => $msg, "title" => $title, "sound" => "mySound", "tag" => "ridenewrider");
                GcmController::sendNotification($fcm_token, $message);
            }

            //send notification to customer
            $driver_name = $newDriver->prenom . ' ' . $newDriver->nom;
            $title = "Confirmation of your ride";
            $msg = $driver_name . " is Confirmed your ride.";
            $message = array("body" => $msg, "title" => $title, "sound" => 'mySound', "tag" => "rideconfirmed");
            $fcm_token = UserApp::where('fcm_id', '!=', '')->where('id', '=', $request->get('user_id'))->value('fcm_id');
            if (!empty($fcm_token)) {
                GcmController::sendNotification($fcm_token, $message);
                Notification::create([
                    'titre' => $title,
                    'message' => $msg,
                    'statut' => 'yes',
                    'creer' => date('Y-m-d H:i:s'),
                    'modifier' => date('Y-m-d H:i:s'),
                    'to_id' => $request->get('user_id'),
                    'from_id' => $newDriver->id,
                    'type' => 'rideconfirmed',
                ]);
            }

            return redirect('rides');
                                
        }else{

            $newDriver = Driver::select(
                'conducteur.id',
                'conducteur.fcm_id',
                'conducteur.subscriptionPlanId',
                'conducteur.subscriptionExpiryDate',
                'conducteur.subscriptionTotalOrders',
                'conducteur.subscription_plan',
                'conducteur.ownerId',
                DB::raw("(
                    $earthRadius * acos(
                        cos(radians(?)) *
                        cos(radians(conducteur.latitude)) *
                        cos(radians(conducteur.longitude) - radians(?)) +
                        sin(radians(?)) *
                        sin(radians(conducteur.latitude))
                    )
                ) AS distance")
            )
            ->join('vehicule', 'vehicule.id_conducteur', '=', 'conducteur.id')
            ->join('type_vehicule', 'vehicule.id_type_vehicule', '=', 'type_vehicule.id')
            ->join('zones', function ($join) use ($userZoneId) {
                $join->on(DB::raw('FIND_IN_SET(zones.id, conducteur.zone_id)'), '>', DB::raw('0'))
                    ->where('zones.status', '=', 'yes');
                if (!empty($userZoneId)) {
                    $join->where('zones.id', '=', $userZoneId);
                }
            })
            ->leftJoin('conducteur as owner', 'conducteur.ownerId', '=', 'owner.id')
            ->addBinding([$lat_source, $lng_source, $lat_source], 'select')
            ->where('type_vehicule.id', $vehicle_type_id)
            ->where('conducteur.statut', 'yes')
            ->where('conducteur.online', 'yes')
            ->where('conducteur.driver_on_ride', 'no')
            ->where(function ($q) use ($minimum_wallet_balance, $settings) {
                // Owner
                $q->where('conducteur.isOwner', 'true')
                ->when($settings->owner_doc_verification == 'yes', function($query) {
                    $query->where('conducteur.is_verified', 1);
                })
                // Drivers under owner (no verification needed)
                ->orWhere(function($q1) {
                    $q1->whereNotNull('conducteur.ownerId');
                        // No is_verified filter here
                })
                // Individual drivers
                ->orWhere(function ($q2) use ($minimum_wallet_balance, $settings) {
                    $q2->where('conducteur.isOwner', 'false')
                        ->whereNull('conducteur.ownerId')
                        ->where('conducteur.amount', '>=', $minimum_wallet_balance)
                        ->when($settings->driver_doc_verification == 'yes', function($sub2) {
                            $sub2->where('conducteur.is_verified', 1);
                        });
                });
            })
            ->whereNotIn('conducteur.id', function($query) {
                    $query->select('assigned_driver_id')
                        ->from('requete')
                        ->whereNotIn('statut',['canceled', 'completed','rejected'])
                        ->whereNotNull('assigned_driver_id')
                        ->where('assigned_driver_id', '!=', '');
                })
            ->having('distance', '<=', $radius)
            ->orderBy('distance', 'asc')
            ->first(); 

            if ($newDriver && Helper::isDriverBookingAllowed($newDriver->id, 'subscriptionTotalOrders')) {

                $country = '';
                if($mapType == "Google" && !empty($google_map_api_key)){
                    $url = "https://maps.googleapis.com/maps/api/geocode/json?latlng={$lat_source},{$lng_source}&key={$google_map_api_key}";
                    $response = file_get_contents($url);
                    $data = json_decode($response, true);
                    if (!empty($data['results'][0]['address_components'])) {
                        foreach ($data['results'][0]['address_components'] as $component) {
                            if (in_array('country', $component['types'])) {
                                $country = $component['long_name'];
                                break;
                            }
                        }
                    }
                }else{
                    $addressResponse = Http::withHeaders([
                        'User-Agent' => env('APP_NAME','Cabme')
                        ])->get("https://nominatim.openstreetmap.org/reverse",[
                        'lat' => $lat_source,
                        'lon' => $lng_source,
                        'format' => 'json'
                    ]);
                    $country = optional($addressResponse->json('address'))['country'] ?? '';
                }
                
                if($country){
                    $taxes = Tax::where('statut','yes')->where('country',$country)->get()->toArray();
                }else{
                    $taxes = Tax::where('statut','yes')->get()->toArray();
                }

                $booking = Requests::create([
                    'id_user_app' => $request->get('user_id'),
                    'latitude_depart' => $request->get('pickup_lat'),
                    'longitude_depart' => $request->get('pickup_long'),
                    'latitude_arrivee' => $request->get('drop_lat'),
                    'longitude_arrivee' => $request->get('drop_lng'),
                    'depart_name' => $request->get('pickup'),
                    'destination_name' => $request->get('dropup'),
                    'number_poeple' => $request->get('number_poeple'),
                    'total_children' => 0,
                    'vehicle_type_id' => $vehicle_type_id,
                    'distance' => $request->get('distance'),
                    'distance_unit' => $settings->delivery_distance,
                    'montant' => $request->get('montant'),
                    'duree' => $request->get('duree'),
                    'statut' => 'new',
                    'creer' => date('Y-m-d H:i:s'),
                    'modifier' => date('Y-m-d H:i:s'),
                    'otp' => random_int(100000, 999999),
                    'booking_number' => "#".random_int(100000, 999999),
                    'otp_created' => now(),
                    'statut_paiement' => 'no',
                    'admin_commission_type' => null,
                    'tax' => json_encode($taxes),
                    'discount_type' => null,
                    'stops' => $request->get('stops') ? $request->get('stops') : null,
                    'id_payment_method' => '5',
                    'ride_type' => 'dispatcher',
                    'dispatcher_id' => $user_id,
                    'driver_assign' => $driver_assign
                ]);

                //assign driver to booking
                $booking->assigned_driver_id = $newDriver->id;
                $booking->save();

                //send notification to driver
                $fcm_token = $newDriver->fcm_id;
                if (!empty($fcm_token)) {
                    $title = "New ride booking available";
                    $msg = "A new ride booking has been assigned to you.";
                    $message = array("body" => $msg, "title" => $title, "sound" => "mySound", "tag" => "ridenewrider");
                    GcmController::sendNotification($fcm_token, $message);
                }

                //Find out near by driver if assigned driver not respond within a time
                AssignDriverJob::dispatch($booking)->delay(now()->addSeconds($accept_reject_time));
                Log::info('AssignDriverJob first time triggered from booking', ['booking_id' => $booking->id, 'driver_id' => $newDriver->id]);

                return redirect('rides');
                
            }  else{

                return redirect()->route('ridebook')->withErrors(['error' => trans('lang.no_driver_found')]);
            }
        }
    }

    function changeDriver(Request $request){

        $driver_id = $request->get('driver_id');
        $ride_id = $request->get('ride_id');

        //Get booking & driver details
        $booking = Requests::find($ride_id);
        $newDriver = Driver::find($driver_id);
        
        //Get vehicle & zone details
        $vehicle = Vehicle::where('id_conducteur', $driver_id)->first();
        $userZoneId = Helper::getUserZoneId($booking->latitude_depart, $booking->longitude_depart);

        //Check eligibility
        $eligibilityResult = Helper::isDriverEligibleForRide($driver_id, $booking->latitude_depart, $booking->longitude_depart, $vehicle->id_type_vehicule, $userZoneId);
        if (!$eligibilityResult['eligible']) {
            return redirect()->route('ride.show',['id' => $ride_id])->withErrors(['error' => trans('lang.driver_does_not_meet_criteria')]);
        }
        if (!Helper::isDriverBookingAllowed($driver_id, 'subscriptionTotalOrders')) {
            return redirect()->route('ride.show',['id' => $ride_id])->withErrors(['error' => trans('lang.driver_do_not_have_valid_plan')]);
        }

        //Reset limit of previous driver
        Helper::resetDriverSubscriptionLimit($booking->id_conducteur, 'subscriptionTotalOrders', 'inc');

        //send notification to old driver
        $oldDriver = Driver::find($booking->id_conducteur);
        $fcm_token = $oldDriver->fcm_id;
        if (!empty($fcm_token)) {
            $title = "Assigned Ride Update";
            $msg = "The ride has been assigned to another driver.";
            $message = array("body" => $msg, "title" => $title, "sound" => "mySound", "tag" => "ridenewrider");
            GcmController::sendNotification($fcm_token, $message);
        }
        $booking->statut = 'canceled';
        $booking->save();
        //Update assigned_driver_id after save due to event fired
        DB::table('requete')->where('id', $booking->id)->update(['assigned_driver_id' => null]);
        
        //Assign new driver & reset limit
        $booking = Requests::find($ride_id);
        $booking->id_conducteur = $newDriver->id;
        $booking->statut = 'confirmed';
        $booking->save();
        Helper::resetDriverSubscriptionLimit($newDriver->id, 'subscriptionTotalOrders', 'dec');
        
        //send notification to new driver
        $fcm_token = $newDriver->fcm_id;
        if (!empty($fcm_token)) {
            $title = "New ride booking available";
            $msg = "A new ride booking has been assigned to you.";
            $message = array("body" => $msg, "title" => $title, "sound" => "mySound", "tag" => "ridenewrider");
            GcmController::sendNotification($fcm_token, $message);
        }

        //send notification to customer
        $driver_name = $newDriver->prenom . ' ' . $newDriver->nom;
        $title = "Confirmation of your ride";
        $msg = $driver_name . " is Confirmed your ride.";
        $message = array("body" => $msg, "title" => $title, "sound" => 'mySound', "tag" => "rideconfirmed");
        $fcm_token = UserApp::where('fcm_id', '!=', '')->where('id', '=', $booking->id_user_app)->value('fcm_id');
        if (!empty($fcm_token)) {
            GcmController::sendNotification($fcm_token, $message);
            Notification::create([
                'titre' => $title,
                'message' => $msg,
                'statut' => 'yes',
                'creer' => date('Y-m-d H:i:s'),
                'modifier' => date('Y-m-d H:i:s'),
                'to_id' => $booking->id_user_app,
                'from_id' => $newDriver->id,
                'type' => 'rideconfirmed',
            ]);
        }

        return redirect('rides');
    }
}
