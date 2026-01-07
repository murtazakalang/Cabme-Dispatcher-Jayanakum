<?php

namespace App\Http\Controllers;

use App\Models\ParcelOrder;
use App\Models\ParcelCategory;
use App\Models\Currency;
use App\Models\Country;
use App\Models\Driver;
use App\Models\VehicleType;
use App\Models\Settings;
use App\Models\UserApp;
use App\Models\Tax;
use App\Models\Notification;
use App\Models\EmailTemplate;
use App\Helpers\Helper;
use App\Jobs\AssignDriverJob;
use App\Http\Controllers\GcmController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Input;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Validator;
use Carbon\Carbon;

class ParcelController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index(Request $request, $id = null)
    {
        $dispatcher_id = Auth::user()->id;
        $currency = Currency::where('statut', 'yes')->first();
        $query = ParcelOrder::select('parcel_orders.*')->where('dispatcher_id', $dispatcher_id)->orderBy('created_at', 'DESC');
        if ($request->filled('ride_status')) {
            $query->where('status', 'LIKE', '%' . $request->ride_status . '%');
        }
        $rides = $query->paginate(20);
        return view('parcel.index', [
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
        
        $ride = ParcelOrder::leftjoin('user_app', 'user_app.id', '=', 'parcel_orders.id_user_app')
        ->join('payment_method','payment_method.id','=','parcel_orders.id_payment_method')
        ->leftjoin('conducteur','conducteur.id','=','parcel_orders.id_conducteur')
        ->leftjoin('dispatcher_user','dispatcher_user.id','=','parcel_orders.dispatcher_id')
        ->leftjoin('vehicule','vehicule.id_conducteur','=','parcel_orders.id_conducteur')
        ->leftjoin('type_vehicule','type_vehicule.id','=','vehicule.id_type_vehicule')
        ->leftjoin('parcel_category','parcel_category.id','=','parcel_orders.parcel_type')
       ->leftjoin('brands','vehicule.brand','=','brands.id')
       ->leftjoin('car_model','vehicule.model','=','car_model.id')
        ->select('parcel_orders.*','payment_method.libelle as payment_methods','type_vehicule.libelle as vehicle_type','conducteur.nom as driverNom','conducteur.prenom as driverPreNom',
            'conducteur.phone as driverPhone','conducteur.email as driverEmail','conducteur.photo_path',
             'user_app.nom as userNom','user_app.prenom as userPreNom','user_app.phone as userPhone',
            'user_app.email as userEmail','vehicule.numberplate','brands.name as brand','car_model.name as model','vehicule.car_make', 'parcel_category.title as parcel_category'
            )
        ->where('parcel_orders.id', $id)
        ->first();
        if (!$ride) {
            return redirect(route('parcel'))->withErrors(['error' => "Ride with ID $id not found"]);
        }

        $amount = $ride->amount;
        $tax = json_decode($ride->tax, true);
        $discount = $ride->discount;
        $totalAmount = floatval($amount) - floatval($discount);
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
        $totalAmount = floatval($totalAmount);

        return view("parcel.show")->with("ride", $ride)->with("currency", $currency)->with('mapType',$mapType)->with('googleMapKey',$googleMapKey)->with('totalAmount',$totalAmount);
    }

    public function parcelBook()
    {
        $UserApp = UserApp::orderBy('prenom','asc')->orderBy('nom','asc')->get();
        $LatLong = Helper::getLatLong();
        $mapType = Settings::pluck('map_for_application')->first();
        $googleMapKey = Settings::pluck('google_map_api_key')->first();
        $countries = Country::where('statut', 'yes')->select('id', 'code', 'libelle','phone','statut')->get();
        $categories = ParcelCategory::where('status', 'yes')->orderBy('title','asc')->get();
        
        $user = Auth::user();
        if($user->isOwner == "yes" && !empty($user->ownerId)){
            $drivers = Driver::where('role','driver')->where('statut','yes')->where('ownerId',$user->ownerId)->orderBy('prenom', 'asc')->orderBy('nom', 'asc')->get();
        }else{
            $drivers = Driver::where('role','driver')->where('statut','yes')->where('ownerId',null)->orderBy('prenom', 'asc')->orderBy('nom', 'asc')->get();
        }
        return view('parcel.book')->with('UserApp', $UserApp)->with('latlong',$LatLong)->with('mapType', $mapType)->with('googleMapKey', $googleMapKey)->with('countries', $countries)->with('categories', $categories);
    }

    public function parcelBookStore(Request $request)
    {
        $user = Auth::user();
        $user_id = $user->id;

        $validator = Validator::make($request->all(), $rules = [
            'user_id' => 'required',
            'driver_id'  => 'required_if:driver_assign,manual',
            'lat_source' => 'required',
            'lng_source' => 'required',
            'lat_destination' => 'required',
            'lng_destination' => 'required',
            'source' => 'required',
            'destination' => 'required',
            'sender_name' => 'required',
            'receiver_name' => 'required',
            'sender_phone' => 'required',
            'receiver_phone' => 'required',
            'parcel_weight' => 'required',
            'parcel_dimension' => 'required',
            'parcel_type' => 'required|integer|exists:parcel_category,id',
            'parcel_date' => 'required',
            'parcel_time' => 'required',
            'receive_date' => 'required',
            'receive_time' => 'required',
        ]);
        if ($validator->fails()) {
            return redirect('parcel-book')->withErrors($validator)->withInput();
        }

        $id_user = $request->get('user_id');
        $lat_source = $request->get('lat_source');
        $lng_source = $request->get('lng_source');
        $lat_destination = $request->get('lat_destination');
        $lng_destination = $request->get('lng_destination');
        $source = $request->get('source');
        $destination = $request->get('destination');
        $sender_name = $request->get('sender_name');
        $receiver_name = $request->get('receiver_name');
        $sender_phone = $request->get('sender_country_code').$request->get('sender_phone');
        $receiver_phone = $request->get('receiver_country_code').$request->get('receiver_phone');

        $note = $request->get('note');
        $parcel_weight = $request->get('parcel_weight');
        $parcel_dimension = $request->get('parcel_dimension');
        $parcel_images = $request->file('parcel_images');
        $parcel_type = $request->get('parcel_type');
        $driver_assign = $request->get('driver_assign');
        $driver_id = $request->get('driver_id');
        
        $parcelDateTime = Carbon::parse($request->parcel_date . ' ' . $request->parcel_time);
        $parcel_date = $parcelDateTime->format('d-M-Y'); 
        $parcel_time = $parcelDateTime->format('h:i A'); 

        $receiveDateTime = Carbon::parse($request->receive_date . ' ' . $request->receive_time);
        $receive_date = $receiveDateTime->format('d-M-Y'); 
        $receive_time = $receiveDateTime->format('h:i A'); 
        
        if($driver_assign == "manual" && $driver_id){
            $driverData = Driver::find($driver_id);
            $eligibilityResult = Helper::isDriverEligibleForParcel($driverData, $lat_source, $lng_source);
            if (!$eligibilityResult['eligible']) {
                return redirect()->route('parcelbook')->withErrors(['error' => trans('lang.driver_does_not_meet_criteria')]);
            }
            if (!Helper::isDriverBookingAllowed($driver_id, 'subscriptionTotalOrders')) {
                return redirect()->route('parcelbook')->withErrors(['error' => trans('lang.driver_do_not_have_valid_plan')]);
            }
        }
        
        $distanceData = $this->getDistance($request);
        $distance = $distanceData['distance'];
        $amount = $distanceData['amount'];
        
        $filenames = [];
        if ($request->hasfile('parcel_images') && $request->file('parcel_images') != null) {
            $images = is_array($parcel_images) ? $parcel_images : [$parcel_images];

            $path = public_path('images/parcel_order');
            if (!file_exists($path)) {
                mkdir($path, 0755, true);
            }
            foreach ($images as $i => $image) {
                $extension = $image->getClientOriginalExtension();
                $filename = 'parcel_' . time() . '_' . $i . '.' . $extension;
                Helper::compressFile($image->getPathName(), $path . '/' . $filename, 8);
                $filenames[] = $filename;
            }
        }
        
        $settings = Settings::first();
        $mapType = $settings->map_for_application;
        $google_map_api_key = $settings->google_map_api_key;
        $distance_unit = $settings->delivery_distance;

        $country = '';
        if($mapType == "Google" && !empty($google_map_api_key)){
            $url = "https://maps.googleapis.com/maps/api/geocode/json?latlng={$lat_source},{$lng_source}&key={$google_map_api_key}";
            $addressResponse = file_get_contents($url);
            $data = json_decode($addressResponse, true);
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
        
        $currencyData = Currency::where('statut','yes')->first();
        $currency = $currencyData->symbole ? $currencyData->symbole : '$';
        
        //Get subtotal
        $sub_total = $amount;
        $totalAmount = $sub_total;
        $discount = 0;
        
        //Calculate tax
        $totalTaxAmount = 0;
        $taxHtml = '';
        if (!empty($taxes)) {
            for ($i = 0; $i < sizeof($taxes); $i++) {
                $data = $taxes[$i];
                if ($data['type'] == "Percentage") {
                    $taxValue = (floatval($data['value']) * $totalAmount) / 100;
                    $taxlabel = $data['libelle'];
                    $value = $data['value'] . "%";
                } else {
                    $taxValue = floatval($data['value']);
                    $taxlabel = $data['libelle'];
                    if ($currencyData->symbol_at_right == "true") {
                        $value = number_format($data['value'], $currencyData->decimal_digit) . "" . $currency;
                    } else {
                        $value = $currency . "" . number_format($data['value'], $currencyData->decimal_digit);
                    }
                }
                $totalTaxAmount += floatval(number_format($taxValue, $currencyData->decimal_digit));
                if ($currencyData->symbol_at_right == "true") {
                    $taxValueAmount = number_format($taxValue, $currencyData->decimal_digit) . "" . $currency;
                } else {
                    $taxValueAmount = $currency . "" . number_format($taxValue, $currencyData->decimal_digit);
                }
                $taxHtml = $taxHtml . "<p><b>" . $taxlabel . "(" . $value . "): </b>" . $taxValueAmount . "</p>";
            }
            $totalAmount = floatval($totalAmount) + $totalTaxAmount;
        }

        if ($taxHtml == '') {
            $taxHtml = $taxHtml . "0";
        }
        
        if($driver_assign == "manual"){

            $driverData = Driver::find($driver_id);
            if($driverData->driver_on_ride == "yes"){
                return redirect()->route('parcelbook')->withErrors(['error' => trans('lang.driver_on_ride')]);
            }

            $id_conducteur = $driver_id;
            $status = "confirmed";
            $ownerId = $driverData->ownerId;
            $otp = random_int(100000, 999999);
            $admin_commission_type = $driverData->adminCommission ? $driverData->adminCommission : null;

            //Reset limit
            Helper::resetDriverSubscriptionLimit($driver_id, 'subscriptionTotalOrders', 'dec');

            $driver_name = $driverData->prenom . ' ' . $driverData->nom;
            $title = "Confirmation of your parcel order";
            $msg = $driver_name. " is Confirmed your parcel order.";
            $message = array("body" => $msg, "title" => $title, "sound" => 'mySound', "tag" => "parcelconfirmed");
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
                    'type' => 'parcelconfirmed',
                ]);
            }

        }else{
            $status = "new";
            $id_conducteur = $ownerId = $otp = $admin_commission_type = null;
        }

        $newParcelOrder = ParcelOrder::create([
            'id_conducteur' => $id_conducteur,
            'id_user_app' => $id_user,
            'source' => $source,
            'destination' => $destination,
            'lat_source' => $lat_source,
            'lng_source' => $lng_source,
            'lat_destination' => $lat_destination,
            'lng_destination' => $lng_destination,
            'sender_name' => $sender_name,
            'sender_phone' => $sender_phone,
            'receiver_name' => $receiver_name,
            'receiver_phone' => $receiver_phone,
            'parcel_weight' => $parcel_weight,
            'parcel_dimension' => $parcel_dimension,
            'parcel_type' => $parcel_type,
            'parcel_image' => json_encode($filenames ?? []),
            'note' => $note,
            'parcel_date' => $parcel_date,
            'parcel_time' => $parcel_time,
            'receive_date' => $receive_date,
            'receive_time' => $receive_time,
            'status' => $status,
            'id_payment_method' => '5',
            'distance' => number_format($distance, 2),
            'distance_unit' => $distance_unit,
            'amount' => $sub_total,
            'admin_commission_type' => json_encode($admin_commission_type),
            'tax' => json_encode($taxes),
            'discount_type' => null,
            'transaction_id' => mt_rand(1000000000000000, 9999999999999999),
            'payment_status' => 'yes',
            'booking_number' => "#".random_int(100000, 999999),
            'ride_type' => 'dispatcher',
            'dispatcher_id' => $user_id,
            'driver_assign' => $driver_assign,
            'ownerId' => $ownerId,
            'otp' => $otp,
        ]);

        //Send email
        $userData = UserApp::find($id_user);
        if ($userData->email != "") {
            $emailsubject = '';
            $emailmessage = '';
            $emailtemplate = EmailTemplate::select('*')->where('type', 'parcel_payment_receipt')->first();
            if (!empty($emailtemplate)) {
                $emailsubject = $emailtemplate->subject;
                $emailmessage = $emailtemplate->message;
            }
            
            $contact_us_email = Settings::select('contact_us_email')->value('contact_us_email');
            $admin_email = $contact_us_email ? $contact_us_email : 'none@none.com';
            $app_name = env('APP_NAME', 'Cabme');            
           
            $subtotal = !empty($sub_total) ? number_format($sub_total, $currencyData->decimal_digit) : 0;
                        $subtotal = $currencyData->symbol_at_right == "true" 
                            ? $subtotal . $currency 
                            : $currency . $subtotal;

            $to = $userData->email;
        
            $tip_amount = !empty($tip) ? number_format($tip, $currencyData->decimal_digit) : 0;
                        $tip_amount = $currencyData->symbol_at_right == "true" 
                            ? $tip_amount . $currency 
                            : $currency . $tip_amount;
                                      
            $total = !empty($totalAmount) ? number_format($totalAmount, $currencyData->decimal_digit) : 0;
                        $total = $currencyData->symbol_at_right == "true" 
                            ? $total . $currency 
                            : $currency . $total;


            $discount = !empty($discount) ? number_format($discount, $currencyData->decimal_digit) : 0;
            $discount = $currencyData->symbol_at_right == "true" ? $discount . $currency : $currency . $discount;
            
            $date = date('Y-m-d H:i:s');

            $emailsubject = str_replace("{AppName}", $app_name, $emailsubject);
            $emailmessage = str_replace("{AppName}", $app_name, $emailmessage);
            $emailmessage = str_replace("{UserName}", $userData->prenom . " " . $userData->nom, $emailmessage);
            $emailmessage = str_replace('{Subtotal}', $subtotal, $emailmessage);
            $emailmessage = str_replace('{Discount}', $discount, $emailmessage);
            $emailmessage = str_replace('{Tax}', $taxHtml, $emailmessage);
            $emailmessage = str_replace('{Total}', $total, $emailmessage);
            $emailmessage = str_replace('{Date}', $date, $emailmessage);
            
            Mail::html($emailmessage, function ($message) use ($to, $admin_email, $emailsubject, $emailtemplate) {
                $message->to($to)->subject($emailsubject);
                if ($emailtemplate->send_to_admin) {
                    $message->cc($admin_email);
                }
            });
        }

        if($driver_assign == "manual"){
            //Send new booking notification to selected driver
            $driver = Driver::find($driver_id);
            if (!empty($driver->fcm_id)) {
                $title = "New parcel booking available";
                $msg = "A new parcel booking has been assigned to you.";
                $message = [ "body" => $msg, "title" => $title, "sound" => 'mySound', "tag" => 'parcelnewbooking' ];
                GcmController::sendNotification($driver->fcm_id, $message);
                Notification::create([
                    'titre' => $title,
                    'message' => $msg,
                    'statut' => 'yes',
                    'creer' => now(),
                    'modifier' => now(),
                    'to_id' => $driver_id,
                    'from_id' => $newParcelOrder->id_user_app ?? 0,
                    'type' => 'parcelnewbooking',
                ]);
            }
        }else{
            //Send new booking notification to all drivers
            Helper::newBookingNotification('parcel', $newParcelOrder);
        }
        
        return redirect('parcel');
    }

    public function getDistance(Request $request){
        
        $parcel_weight = $request->input('parcel_weight');
        $pickup_lat = $request->input('lat_source');
        $pickup_lng = $request->input('lng_source');
        $drop_lat = $request->input('lat_destination');
        $drop_lng = $request->input('lng_destination');
        
        $settings = Settings::first();
        $mapType = $settings->map_for_application;
        $google_map_api_key = $settings->google_map_api_key;
        $delivery_charge_parcel = $settings->delivery_charge_parcel;
        $parcel_per_weight_charge = $settings->parcel_per_weight_charge;

        $currencyData = Currency::where('statut','yes')->first();
        $currency = $currencyData->symbole ? $currencyData->symbole : '$';
        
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
            } else {
                $distance = 0;
            }

            $parcel_distance_charge = $distance * $delivery_charge_parcel;
            $parcel_weight_charge = $parcel_weight * $parcel_per_weight_charge;
            $amount = $parcel_distance_charge + $parcel_weight_charge;

            return [
                'distance' => $distance,
                'amount' => $amount,
                'currency' => $currency
            ];
            
        } else {

            $distance_data = file_get_contents(
                'https://maps.googleapis.com/maps/api/distancematrix/json?units=imperial&origins='.$pickup_lat.'%2C'.$pickup_lng.'&destinations='.$drop_lat.'%2C'.$drop_lng.'&key='.$google_map_api_key
            );
            
            $distance_arr = json_decode($distance_data, true);

            $element = $distance_arr['rows'][0]['elements'][0];
            $distance_meters = $element['distance']['value'] ?? 0;
            $distance = $distance_meters / 1000;
            
            $parcel_distance_charge = $distance * $delivery_charge_parcel;
            $parcel_weight_charge = $parcel_weight * $parcel_per_weight_charge;
            $amount = $parcel_distance_charge + $parcel_weight_charge;

            return [
                'distance' => $distance,
                'amount' => $amount,
                'currency' => $currency
            ];
            
        }
    }

    function changeDriver(Request $request){

        $driver_id = $request->get('driver_id');
        $ride_id = $request->get('ride_id');

        //Get ride details
        $ride = ParcelOrder::find($ride_id);

        //Get driver details
        $driverData = Driver::find($driver_id);

        //Check eligibility
        $eligibilityResult = Helper::isDriverEligibleForParcel($driverData, $ride->lat_source, $ride->lng_source);
        if (!$eligibilityResult['eligible']) {
            return redirect()->route('parcel.show',['id' => $ride_id])->withErrors(['error' => trans('lang.driver_does_not_meet_criteria')]);
        }
        if (!Helper::isDriverBookingAllowed($driver_id, 'subscriptionTotalOrders')) {
            return redirect()->route('parcel.show',['id' => $ride_id])->withErrors(['error' => trans('lang.driver_do_not_have_valid_plan')]);
        }
        
        //Reset limit of previous driver
        Helper::resetDriverSubscriptionLimit($ride->id_conducteur, 'subscriptionTotalOrders', 'inc');

        //send notification to old driver
        $oldDriver = Driver::find($ride->id_conducteur);
        $fcm_token = $oldDriver->fcm_id;
        if (!empty($fcm_token)) {
            $title = "Assigned Parcel Update";
            $msg = "The parcel has been assigned to another driver.";
            $message = array("body" => $msg, "title" => $title, "sound" => "mySound", "tag" => "ridenewrider");
            GcmController::sendNotification($fcm_token, $message);
        }

        //Assign new driver & reset limit
        $ride->id_conducteur = $driver_id;
        $ride->save();
        Helper::resetDriverSubscriptionLimit($driver_id, 'subscriptionTotalOrders', 'dec');

        //send notification to new driver
        $driverData = Driver::find($driver_id);
        $fcm_token = $driverData->fcm_id;
        if (!empty($fcm_token)) {
            $title = "New parcel booking available";
            $msg = "A new parcel booking has been assigned to you.";
            $message = array("body" => $msg, "title" => $title, "sound" => "mySound", "tag" => "ridenewrider");
            GcmController::sendNotification($fcm_token, $message);
        }

        $id_user = $ride->id_user_app;
        $title = "Confirmation of your parcel order";
        $driver_name = $driverData->prenom . ' ' . $driverData->nom;
        $msg = $driver_name. " is Confirmed your parcel order.";
        $message = array("body" => $msg, "title" => $title, "sound" => 'mySound', "tag" => "parcelconfirmed");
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
                'type' => 'parcelconfirmed',
            ]);
        }
        
        return redirect('parcel');
    }
}
