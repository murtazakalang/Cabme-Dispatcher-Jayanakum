<?php

namespace App\Http\Controllers;

use App\Models\Requests;
use App\Models\UserApp;
use App\Models\Country;
use App\Models\VehicleType;
use App\Http\Controllers\API\v1\GcmController;;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Hash;

class UserController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function create()
    {
        $countries = Country::where('statut', 'yes')->get();
        return view('users.create')->with('countries',$countries);
    }
    
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), $rules = [
            'first_name' => 'required',
            'last_name' => 'required',
            'phone' => 'required|unique:user_app',
            'email' => 'required|unique:user_app',
            'password'=>'required',
        ], $messages = [
            'first_name.required' => trans('lang.the_first_name_field_is_required'),
            'last_name.required' => trans('lang.the_last_name_field_is_required'),
            'email.required' => trans('lang.the_email_field_is_required'),
            'email.unique' => trans('lang.the_email_field_is_unique'),
            'phone.required' => trans('lang.the_phone_field_is_required'),
            'phone.unique' => trans('lang.the_phone_field_is_unique'),
            'password'=> trans('lang.the_password_field_is_required')
        ]);

        if ($validator->fails()) {
            return redirect('create-user')->withErrors($validator)->with(['message' => $messages])->withInput();
        }
        
        $user = new UserApp;
        $user->nom = $request->input('last_name');
        $user->prenom = $request->input('first_name');
        $user->email = $request->input('email');
        $user->mdp = Hash::make($request->input('password'));
        $user->login_type = 'phone';
        $user->phone = $request->input('phone');
        $user->country_code = '+'.$request->input('country_code');
        $user->statut ='yes';
        $user->creer = date('Y-m-d H:i:s');
        $user->save();

        return redirect('/');
    }
}
