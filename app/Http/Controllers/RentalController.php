<?php

namespace App\Http\Controllers;

use App\Models\RentalOrder;
use App\Models\RentalPackage;
use App\Models\Currency;
use App\Models\Driver;
use App\Models\VehicleType;
use App\Models\Settings;
use App\Models\UserApp;
use App\Models\Tax;
use App\Models\Notification;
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
use Carbon\Carbon;

class RentalController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index(Request $request, $id = null)
    {

        $dispatcher_id = Auth::user()->id;
        $currency = Currency::where('statut', 'yes')->first();
        $query = RentalOrder::select('rental_orders.*', 'rental_packages.title as package_name')
        ->join('rental_packages', 'rental_orders.id_rental_package', '=', 'rental_packages.id')
        ->where('dispatcher_id', $dispatcher_id)->orderBy('created_at', 'DESC');

        if ($request->filled('ride_status')) {
            $query->where('status', 'LIKE', '%' . $request->ride_status . '%');
        }
        $rides = $query->paginate(20);

        return view('rental.index', [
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
        
        $ride = RentalOrder::leftjoin('user_app', 'user_app.id', '=', 'rental_orders.id_user_app')
        ->join('payment_method','payment_method.id','=','rental_orders.id_payment_method')
        ->join('rental_packages', 'rental_orders.id_rental_package', '=', 'rental_packages.id')
        ->leftjoin('conducteur','conducteur.id','=','rental_orders.id_conducteur')
        ->leftjoin('dispatcher_user','dispatcher_user.id','=','rental_orders.dispatcher_id')
        ->leftjoin('vehicule','vehicule.id_conducteur','=','rental_orders.id_conducteur')
        ->leftjoin('type_vehicule','type_vehicule.id','=','vehicule.id_type_vehicule')
       ->leftjoin('brands','vehicule.brand','=','brands.id')
       ->leftjoin('car_model','vehicule.model','=','car_model.id')
        ->select('rental_orders.*','payment_method.libelle as payment_methods','type_vehicule.libelle as vehicle_type', 'conducteur.id as driver_id','conducteur.nom as driverNom','conducteur.prenom as driverPreNom',
            'conducteur.phone as driverPhone','conducteur.email as driverEmail','conducteur.photo_path',
             'user_app.nom as userNom','user_app.prenom as userPreNom','user_app.phone as userPhone',
            'user_app.email as userEmail','vehicule.numberplate','brands.name as brand','car_model.name as model','vehicule.car_make','rental_packages.title as package_name'
            )
        ->addSelect(
            'rental_packages.title as package_title',
            'rental_packages.description as package_description',
            'rental_packages.image as package_image',
            'rental_packages.baseFare as package_baseFare',
            'rental_packages.includedHours as package_includedHours',
            'rental_packages.includedDistance as package_includedDistance',
            'rental_packages.extraKmFare as package_extraKmFare',
            'rental_packages.extraMinuteFare as package_extraMinuteFare'
        )
        ->where('rental_orders.id', $id)
        ->first();
        if (!$ride) {
            return redirect(route('rental'))->withErrors(['error' => "Ride with ID $id not found"]);
        }

        $startDateTime = \Carbon\Carbon::parse($ride->start_date . ' ' . $ride->start_time);
        $endDateTime   = \Carbon\Carbon::parse($ride->end_date . ' ' . $ride->end_time);

        $totalMinutes = $endDateTime->diffInMinutes($startDateTime);
        $totalHours   = floor($totalMinutes / 60); 
        $remainingMinutes = $totalMinutes % 60;

        // Package data
        $baseFare          = floatval($ride->package_baseFare);
        $includedHours     = intval($ride->package_includedHours);
        $includedDistance  = floatval($ride->package_includedDistance);
        $extraKmFare       = floatval($ride->package_extraKmFare);
        $extraMinuteFare   = floatval($ride->package_extraMinuteFare);

        // Distance calculation
        $startKm = floatval($ride->current_km); 
        $endKm   = floatval($ride->complete_km); 
        $totalDistance = $endKm - $startKm;

        // Base fare
        $calculatedAmount = $baseFare;

        // Extra time
        $extraMinutes = max(0, $totalMinutes - ($includedHours * 60));
        $extraHours   = floor($extraMinutes / 60);
        $leftoverExtraMinutes = $extraMinutes % 60;

        $extraMinuteCost = $extraMinutes * $extraMinuteFare;
        $calculatedAmount += $extraMinuteCost;

        // Extra distance
        $extraKm = max(0, $totalDistance - $includedDistance);
        $extraKmCost = $extraKm * $extraKmFare;
        $calculatedAmount += $extraKmCost;

        // Save calculated values
        $ride->base_fare            = $baseFare;
        $ride->total_distance       = $totalDistance;
        $ride->total_hours_display  = "{$totalHours}h {$remainingMinutes}m";
        $ride->included_hours       = $includedHours;
        $ride->extra_hours          = $extraHours;
        $ride->extra_minutes        = $leftoverExtraMinutes;
        $ride->extra_minutes_cost   = $extraMinuteCost;
        $ride->included_distance    = $includedDistance;
        $ride->extra_km             = $extraKm;
        $ride->extra_km_cost        = $extraKmCost;

        // Apply discount, tax, and tip
        $totalAmount = $calculatedAmount - floatval($ride->discount);

        // Tax
        $totalTaxAmount = 0;
        $taxHtml = '';
        if (!empty($ride->tax)) {
            $tax = json_decode($ride->tax, true);
            foreach ($tax as $data) {
                $taxValue = ($data['type'] == "Percentage")
                    ? (floatval($data['value']) * $totalAmount) / 100
                    : floatval($data['value']);

                $totalTaxAmount += $taxValue;
                $taxLabel = $data['libelle'];
                $valueDisplay = ($data['type'] == "Percentage")
                    ? $data['value'] . "%"
                    : ($currency->symbol_at_right == "true"
                        ? number_format($data['value'], $currency->decimal_digit) . $currency->symbole
                        : $currency->symbole . number_format($data['value'], $currency->decimal_digit));

                $taxValueAmount = ($currency->symbol_at_right == "true")
                    ? number_format($taxValue, $currency->decimal_digit) . $currency->symbole
                    : $currency->symbole . number_format($taxValue, $currency->decimal_digit);

                $taxHtml .= "<tr><td>{$taxLabel} ({$valueDisplay})</td>
                            <td style='color:green'>+{$taxValueAmount}</td></tr>";
            }
            $totalAmount += $totalTaxAmount;
        }

        $totalAmount += floatval($ride->tip);

        return view("rental.show")->with("ride", $ride)->with("currency", $currency)->with('mapType',$mapType)->with('googleMapKey',$googleMapKey)->with('totalAmount',$totalAmount);
    }

    public function rentalBook()
    {
        $vehicleType = VehicleType::all();
        $UserApp = UserApp::orderBy('prenom','asc')->orderBy('nom','asc')->get();
        $LatLong = Helper::getLatLong();
        $mapType = Settings::pluck('map_for_application')->first();
        $googleMapKey = Settings::pluck('google_map_api_key')->first();
        $packages = RentalPackage::where('published','true')->get();
        $currency = Currency::where('statut', 'yes')->first();
        
        return view('rental.book')->with('vehicleType', $vehicleType)->with('UserApp', $UserApp)->with('latlong',$LatLong)->with('mapType', $mapType)->with('googleMapKey', $googleMapKey)->with('packages', $packages)->with('currency', $currency);
    }

    public function rentalBookStore(Request $request)
    {
        $user = Auth::user();
        $user_id = $user->id;
        $validator = Validator::make($request->all(), $rules = [
            'user_id' => 'required',
            'pickup' => 'required',
            'vehicle_id' => 'required',
            'package_id' => 'required',
            'driver_id'  => 'required_if:driver_assign,manual',
        ], $messages = [
            'user_id.required' => trans('lang.the_user_field_is_required'),
            'phone.required' => trans('lang.the_phone_field_is_required'),
            'pickup.required' => trans('lang.the_pickup_field_is_required'),
            'vehicle_id.required' => trans('lang.the_vehicle_type_field_is_required'),
            'package_id.required' => trans('lang.the_package_id_field_is_required'),
            'driver_id.required' => trans('lang.the_driver_field_is_required'),
        ]);
        if ($validator->fails()) {
            return redirect('rental-book')->withErrors($validator)->with(['message' => $messages])->withInput();
        }
        
        $settings = Settings::first();
        $mapType = $settings->map_for_application;
        $google_map_api_key = $settings->google_map_api_key;
        
        $lat_source = $request->get('pickup_lat');
        $lng_source = $request->get('pickup_long');
        $package_id = $request->get('package_id');
        $driver_assign = $request->get('driver_assign');
        $driver_id = $request->get('driver_id');

        $package = RentalPackage::find($package_id);
        $includedHours = $package->includedHours;
        if ($request->filled('start_date') && $request->filled('start_time')) {
            $startDateTime = Carbon::parse($request->start_date . ' ' . $request->start_time);
        } else {
            $startDateTime = Carbon::now();
        }
        $endDateTime = $startDateTime->copy()->addHours($includedHours);
        $start_date = $startDateTime->toDateString();
        $start_time = $startDateTime->format('H:i');
        $end_date   = $endDateTime->toDateString();
        $end_time   = $endDateTime->format('H:i');  
        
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
        
        if($driver_assign == "manual"){

            $driverData = Driver::find($driver_id);
            $eligibilityResult = Helper::isDriverEligibleForRental($driverData);
            if (!$eligibilityResult['eligible']) {
                return redirect()->route('rentalbook')->withErrors(['error' => trans('lang.driver_does_not_meet_criteria')]);
            }
            if (!Helper::isDriverBookingAllowed($driver_id, 'subscriptionTotalOrders')) {
                return redirect()->route('rentalbook')->withErrors(['error' => trans('lang.driver_do_not_have_valid_plan')]);
            }
            if($driverData->driver_on_ride == "yes"){
                return redirect()->route('rentalbook')->withErrors(['error' => trans('lang.driver_on_ride')]);
            }

            $driverData->driver_on_ride = 'yes';
            $driverData->save();

            $driver_name = $driverData->prenom . ' ' . $driverData->nom;
            if (!empty($driverData->ownerId)) {
                $ownerDriverData = Driver::find($driverData->ownerId);
                $admin_commission_type =  $ownerDriverData->adminCommission ? $ownerDriverData->adminCommission : null;
            }else{
                $admin_commission_type =  $driverData->adminCommission ? $driverData->adminCommission : null;
            }
            
            $newRentalOrder = RentalOrder::create([
                'id_user_app' => $request->get('user_id'),
                'lat_source' => $request->get('pickup_lat'),
                'lng_source' => $request->get('pickup_long'),
                'depart_name' => $request->get('pickup'),
                'id_rental_package' => $package_id,
                'id_vehicle_type' => $request->get('vehicle_id'),
                'status' => 'confirmed',
                'payment_status' => 'yes',
                'id_payment_method' => '5',
                'amount' => $package->baseFare,
                'admin_commission_type' => json_encode($admin_commission_type),
                'tax' => json_encode($taxes),
                'discount_type' => null,
                'transaction_id' => mt_rand(1000000000000000, 9999999999999999),
                'booking_number' => "#".random_int(100000, 999999),
                'start_date' => $start_date,
                'start_time' => $start_time,
                'end_date' => $end_date,
                'end_time' => $end_time,
                'ride_type' => 'dispatcher',
                'dispatcher_id' => $user_id,
                'id_conducteur' => $driver_id,
                'ownerId' => $driverData->ownerId,
                'otp' => random_int(100000, 999999),
                'driver_assign' => $driver_assign,
            ]);

            //Reset limit
            Helper::resetDriverSubscriptionLimit($driver_id, 'subscriptionTotalOrders', 'dec');

            $id_user = $request->get('user_id');
            $title = "Confirmation of your rental order";
            $msg = $driver_name. " is Confirmed your rental order.";
            $message = array("body" => $msg, "title" => $title, "sound" => 'mySound', "tag" => "rentalconfirmed");
            $fcm_token = UserApp::where('fcm_id', '!=','')->where('id','=',$id_user)->value('fcm_id');
            if (! empty($fcm_token)) {
                GcmController::sendNotification($fcm_token, $message);
                Notification::create([
                    'titre' => $title,
                    'message' => $msg,
                    'statut' => 'yes',
                    'creer' => date('Y-m-d H:i:s'),
                    'modifier' => date('Y-m-d H:i:s'),
                    'to_id' => $id_user,
                    'from_id' => $driver_id,
                    'type' => 'rentalconfirmed',
                ]);
            }
            
        }else{

            $newRentalOrder = RentalOrder::create([
                'id_user_app' => $request->get('user_id'),
                'lat_source' => $request->get('pickup_lat'),
                'lng_source' => $request->get('pickup_long'),
                'depart_name' => $request->get('pickup'),
                'id_rental_package' => $package_id,
                'id_vehicle_type' => $request->get('vehicle_id'),
                'status' => 'new',
                'payment_status' => 'yes',
                'id_payment_method' => '5',
                'amount' => $package->baseFare,
                'admin_commission_type' => null,
                'tax' => json_encode($taxes),
                'discount_type' => null,
                'transaction_id' => mt_rand(1000000000000000, 9999999999999999),
                'booking_number' => "#".random_int(100000, 999999),
                'start_date' => $start_date,
                'start_time' => $start_time,
                'end_date' => $end_date,
                'end_time' => $end_time,
                'ride_type' => 'dispatcher',
                'dispatcher_id' => $user_id,
                'driver_assign' => $driver_assign,
            ]);
        }

        if($driver_assign == "manual"){
            //Send new booking notification to selected driver
            $driver = Driver::find($driver_id);
            if (!empty($driver->fcm_id)) {
                $title = "New rental booking available";
                $msg = "A new rental booking has been assigned to you.";
                $message = [ "body" => $msg, "title" => $title, "sound" => 'mySound', "tag" => 'rentalnewbooking' ];
                GcmController::sendNotification($driver->fcm_id, $message);
                Notification::create([
                    'titre' => $title,
                    'message' => $msg,
                    'statut' => 'yes',
                    'creer' => now(),
                    'modifier' => now(),
                    'to_id' => $driver_id,
                    'from_id' => $newRentalOrder->id_user_app ?? 0,
                    'type' => 'rentalnewbooking',
                ]);
            }
        }else{
            //Send new booking notification to all drivers
            Helper::newBookingNotification('rental', $newRentalOrder);
        }
        
        return redirect('rental');
    }

    function changeDriver(Request $request){

        $driver_id = $request->get('driver_id');
        $ride_id = $request->get('ride_id');

        //Get driver details
        $driverData = Driver::find($driver_id);

        //Check eligibility
        $eligibilityResult = Helper::isDriverEligibleForRental($driverData);
        if (!$eligibilityResult['eligible']) {
            return redirect()->route('rental.show',['id' => $ride_id])->withErrors(['error' => trans('lang.driver_does_not_meet_criteria')]);
        }
        if (!Helper::isDriverBookingAllowed($driver_id, 'subscriptionTotalOrders')) {
            return redirect()->route('rental.show',['id' => $ride_id])->withErrors(['error' => trans('lang.driver_do_not_have_valid_plan')]);
        }

        //Reset limit of previous driver
        $ride = RentalOrder::find($ride_id);
        $oldDriver = Driver::find($ride->id_conducteur);
        $oldDriver->driver_on_ride = 'no';
        $oldDriver->save();
        Helper::resetDriverSubscriptionLimit($ride->id_conducteur, 'subscriptionTotalOrders', 'inc');

        //send notification to old driver
        $fcm_token = $oldDriver->fcm_id;
        if (!empty($fcm_token)) {
            $title = "Assigned Rental Ride Update";
            $msg = "The rental ride has been assigned to another driver.";
            $message = array("body" => $msg, "title" => $title, "sound" => "mySound", "tag" => "ridenewrider");
            GcmController::sendNotification($fcm_token, $message);
        }
        
        //Assign new driver & reset limit
        $ride->id_conducteur = $driver_id;
        $ride->save();
        Helper::resetDriverSubscriptionLimit($driver_id, 'subscriptionTotalOrders', 'dec');

        $newDriverData = Driver::find($driver_id);
        $newDriverData->driver_on_ride = 'yes';
        $newDriverData->save();
        
        //send notification to new driver
        $fcm_token = $newDriverData->fcm_id;
        if (!empty($fcm_token)) {
            $title = "New rental booking available";
            $msg = "A new rental booking has been assigned to you.";
            $message = array("body" => $msg, "title" => $title, "sound" => "mySound", "tag" => "ridenewrider");
            GcmController::sendNotification($fcm_token, $message);
        }

        $id_user = $ride->id_user_app;
        $title = "Confirmation of your rental order";
        $driver_name = $newDriverData->prenom . ' ' . $newDriverData->nom;
        $msg = $driver_name. " is Confirmed your rental order.";
        $message = array("body" => $msg, "title" => $title, "sound" => 'mySound', "tag" => "rentalconfirmed");
        $fcm_token = UserApp::where('fcm_id', '!=','')->where('id','=',$id_user)->value('fcm_id');
        if (! empty($fcm_token)) {
            GcmController::sendNotification($fcm_token, $message);
            Notification::create([
                'titre' => $title,
                'message' => $msg,
                'statut' => 'yes',
                'creer' => date('Y-m-d H:i:s'),
                'modifier' => date('Y-m-d H:i:s'),
                'to_id' => $id_user,
                'from_id' => $driver_id,
                'type' => 'rentalconfirmed',
            ]);
        }
        
        return redirect('rental');
    }
}
