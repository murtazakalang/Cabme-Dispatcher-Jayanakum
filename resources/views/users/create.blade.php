@extends('layouts.app')
@section('content')
<div class="page-wrapper">
    <div class="row page-titles">
        <div class="col-md-5 align-self-center">
            <h3 class="text-themecolor">{{trans('lang.create_user')}}</h3>
        </div>
        <div class="col-md-7 align-self-center">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="{{url('/dashboard')}}">{{trans('lang.dashboard')}}</a></li>
                <li class="breadcrumb-item active">{{trans('lang.create_user')}}</li>
            </ol>
        </div>
    </div>
    <div class="container-fluid">
        <div class="row">
            <div class="col-12">
                <div class="card pb-4">
                    <div class="card-body">
                        <div id="data-table_processing" class="dataTables_processing panel panel-default"
                             style="display: none;">
                            {{trans('lang.processing')}}
                        </div>
                        <div class="error_top"></div>
                        @if($errors->any())
                        <div class="alert alert-danger">
                            <ul>
                                @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                        @endif
                        <form action="{{ route('storeuser') }}" method="post" enctype="multipart/form-data"
                              id="create_driver">
                            @csrf
                            <div class="row restaurant_payout_create">
                                <div class="restaurant_payout_create-inner">
                                    <fieldset>
                                        <legend>{{trans('lang.user_details')}}</legend>
                                        <div class="form-group row width-50">
                                            <label class="col-3 control-label">{{trans('lang.first_name')}}</label>
                                            <div class="col-7">
                                                <input placeholder="First Name" type="text" name="first_name"
                                                       class="form-control" required>
                                            </div>
                                        </div>
                                        <div class="form-group row width-50">
                                            <label class="col-3 control-label">{{trans('lang.last_name')}}</label>
                                            <div class="col-7">
                                                <input placeholder="Last Name" type="text" name="last_name"
                                                       class="form-control" required>
                                            </div>
                                        </div>
                                        <div class="form-group row width-50">
                                            <label class="col-3 control-label">{{ trans('lang.user_phone') }}</label>
                                            <div class="col-7">
                                                <div class="phone-box position-relative">
                                                    <span class="country_flag" style="top:13px;"><img id="flag_icon" src="{{ asset('images/af.png') }}" class="flag-icon"></span>
                                                    <select name="country_code" class="form-control" id="country_code">
                                                        @foreach($countries as $country)
                                                            <option value="{{ $country->phone }}" data-code="{{ strtolower($country->code) }}"
                                                                {{ old('country_code') == $country->phone ? 'selected' : '' }}>
                                                                {{ $country->libelle }} (+{{ $country->phone }})
                                                            </option>
                                                        @endforeach
                                                    </select>
                                                    <input type="text" class="form-control user_phone" name="phone" value="{{ Request::old('phone')}}" onkeypress="return event.charCode >= 48 && event.charCode <= 57" required>
                                                </div>
                                                <div class="form-text text-muted">
                                                    {{ trans('lang.user_phone_help') }}</div>
                                            </div>
                                        </div>
                                        <div class="form-group row width-50">
                                            <label class="col-3 control-label">{{trans('lang.email')}}</label>
                                            <div class="col-7">
                                                <input placeholder="Email Address" type="email" name="email"
                                                       class="form-control" required>
                                            </div>
                                        </div>
                                        <div class="form-group row width-50">
                                            <label class="col-3 control-label">{{trans('lang.password')}}</label>
                                            <div class="col-7">
                                                <input placeholder="Password" type="password" name="password"
                                                       class="form-control" id="password" autocomplete="new-password" required>
                                            </div>
                                        </div>
                                        <div class="form-group row width-50">
                                            <label class="col-3 control-label">{{trans('lang.confirm_password')}}</label>
                                            <div class="col-7">
                                                <input placeholder="Confirm Password" type="password" name="confirm_password"
                                                       class="form-control" id="conf_password" required>
                                                <span id="error_msg"></span>
                                            </div>
                                        </div>
                                    </fieldset>
                                </div>
                            </div>
                            <div class="form-group col-12 text-center btm-btn">
                                <button type="submit" id="saveBtn" class="btn btn-primary  create_user_btn"><i
                                            class="fa fa-save"></i> {{ trans('lang.save')}}
                                </button>
                                <a href="{!! route('home') !!}" class="btn btn-default"><i class="fa fa-undo"></i>{{ trans('lang.cancel')}}</a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

<link href="{{ asset('assets/plugins/select2/dist/css/select2.min.css')}}" rel="stylesheet">
<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>
<script src="{{ asset('assets/plugins/select2/dist/js/select2.min.js') }}"></script>

<script type="text/javascript">

    $(document).on('change','#conf_password',function(){
        var password=$('#password').val();
        var confirm_password=$('#conf_password').val();
        checkPassword(password,confirm_password);
    });

    $(document).on('click', '#saveBtn', function () {
        var password=$('#password').val();
        var confirm_passwor=$('#confirm_password').val();
        checkPassword(password,confirm_password);
    });

    function checkPassword(password,confirm_pass){
        if(password != confirm_pass){
        $('#error_msg').text("{{trans('lang.password_doesnt_match')}}");
        $('#error_msg').css('color','red');
        return false;
        }
        else{
        $('#error_msg').text("{{trans('lang.passWord_matched')}}!");
        $('#error_msg').css('color','green');
        }
    }
    
    jQuery(document).ready(function($) {
        $('#country_code').select2({
            templateSelection: function (data) {
                return data.id ? '+'+data.id : data.text;
            }
        });
    });

    $(document).on("change", "#country_code", function() {
        let code = $("#country_code option:selected").data('code');
        $("#flag_icon").attr("src", `https://flagcdn.com/w40/${code}.png`)
    });

</script>
