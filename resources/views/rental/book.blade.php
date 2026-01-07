@extends('layouts.app')
<head>
<meta name="csrf-token" content="{{ csrf_token() }}">
</head>
@section('content')
    <div class="page-wrapper">
        <div class="row page-titles">
            <div class="col-md-5 align-self-center">
                <h3 class="text-themecolor">{{trans('lang.book_now')}}</h3>
            </div>
            <div class="col-md-7 align-self-center">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="{{url('/dashboard')}}">{{trans('lang.dashboard')}}</a></li>
                    <li class="breadcrumb-item"><a href="{!! route('rental') !!}">{{trans('lang.all_rentals')}}</a></li>
                    <li class="breadcrumb-item active">{{trans('lang.book_now')}}</li>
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
                            <div class="row">
                                 <div class="col-12">
                                     <div class="box">
                                         <div class="box-header bb-2 border-primary">
                                            <h3 class="box-title">{{trans('lang.map_view')}}</h3>
                                         </div>
                                         <div class="box-body">
                                             <div id="map" style="height:300px">
                                             </div>
                                         </div>
                                     </div>
                                 </div>
                             </div>
                            <form action="{{ route('rentalbook.store') }}" method="post" enctype="multipart/form-data"
                                  id="create_driver">
                                @csrf
                                <div class="row restaurant_payout_create">
                                    <div class="restaurant_payout_create-inner">
                                        <fieldset>
                                            <legend>{{trans('lang.user_details')}}</legend>
                                            <div class="form-group row width-50">
                                                <label class="col-3 control-label">{{trans('lang.select_user')}}</label>
                                                <div class="col-7">
                                                    <select id='user_list' name="user_id" class="form-control select2" required>
                                                        <option value="">{{trans('lang.select_user')}}</option>
                                                        @foreach($UserApp as $value)
                                                            <option value="{{$value->id}}">{{$value->prenom}} {{$value->nom}} </option>
                                                        @endforeach
                                                    </select>
                                                   <div class="mt-3"> 
                                                        <a target="_blank" href="{{route('createuser')}}" class=""><i class="fa fa-plus mr-2"></i>{{trans('lang.walk_in_customer')}}</a>
                                                    </div>
                                                </div>
                                            </div>
                                        </fieldset>
                                        <fieldset>
                                            <legend>{{trans('lang.location_detail')}}</legend>
                                            <div class="form-group row width-50">
                                                <label class="col-3 control-label">{{trans('lang.pickup_location')}}</label>
                                                <div class="col-7">
                                                    <input type="text" class="form-control pickup" id="pickup" name="pickup" autocomplete="on" required>
                                                    <input type="hidden" class="form-control pickup_lat" id="pickup_lat" name="pickup_lat">
                                                    <input type="hidden" class="form-control pickup_long" id="pickup_long" name="pickup_long">
                                                </div>
                                            </div>
                                        </fieldset>
                                        <fieldset class=" book_vehicle_type" id="vehicleTypeDiv" style="display:none">
                                            <legend>{{trans('lang.vehicle_type')}}</legend>
                                            <div class="form-group row width-50">
                                                <div class="col-7">
                                                    <select class="form-control brand_id" name="vehicle_id" id="vehicle_type">
                                                        <option value="">{{trans('lang.select_vehicle_type')}}</option>
                                                        @foreach($vehicleType as $value)
                                                            <option value="{{$value->id}}">{{$value->libelle}}</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                            </div>
                                            <div class="form-group row width-50">
                                                <div class="col-7">
                                                    <select name="package_id" id="package_id" class="form-control select2">
                                                        <option value="">{{trans('lang.select_package')}}</option>
                                                        @foreach($packages as $package)
                                                            <option value="{{$package->id}}" data-type="{{$package->vehicleTypeId}}" data-package="{{ json_encode($package) }}">{{$package->title}}</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                            </div>
                                            <div class="form-group row width-100">
                                                <label class="col-3 control-label">{{trans('lang.choose_start_date_time')}}</label>
                                                <div class="col-12">
                                                    <div class="row">   
                                                        <div class="col-md-6">  
                                                            <input class="form-control" type="date" name="start_date" id="start_date" min="{{ date('Y-m-d') }}">
                                                        </div>
                                                        <div class="col-md-6">
                                                            <input class="form-control" type="time" name="start_time" id="start_time">
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="form-group row width-100" id="package_details"></div>
                                        </fieldset>
                                        <fieldset>
                                            <legend>{{trans('lang.payment_method')}}</legend>
                                            <div class="form-group row width-50">
                                               <div class="col-7"> 
                                                    <div class="form-check form-check-inline">
                                                        <input class="form-check-input" id="cash" type="radio" name="payment_opt" value="Cash" checked/>
                                                        <label class="form-check-label book" for="cash">{{trans('lang.cash')}}</label>
                                                    </div>
                                                </div>
                                            </div>
                                        </fieldset>
                                        <fieldset>
                                            <legend>{{trans('lang.driver_assignment')}}</legend>
                                            <div class="form-group row width-100">
                                                <div class="form-check form-check-inline">
                                                    <input class="form-check-input" id="automatic" type="radio"
                                                           name="driver_assign" value="automatic" checked/>
                                                    <label class="form-check-label book" for="automatic">{{trans('lang.automatic')}}</label>
                                                </div>
                                                <div class="form-check form-check-inline">
                                                    <input class="form-check-input" id="manual" type="radio"
                                                           name="driver_assign" value="manual"/>
                                                    <label class="form-check-label book" for="manual">{{trans('lang.manual')}}</label>
                                                </div>
                                            </div>
                                            <div class="form-group row width-50 d-none" id="manual_driver">
                                                <label class="col-3 control-label">{{trans('lang.select_driver')}}</label>
                                                <div class="col-7">
                                                    <select id='driver_id' name="driver_id" class="form-control select2">
                                                        <option value="">{{trans('lang.select_driver')}}</option>
                                                    </select>
                                                </div>
                                            </div>
                                        </fieldset>
                                    </div>
                                </div>
                                <div class="form-group col-12 text-center btm-btn">
                                    <button type="submit" class="btn btn-primary  create_user_btn"><i class="fa fa-save"></i> {{ trans('lang.book')}}</button>
                                    <a href="{!! route('rental') !!}" class="btn btn-default"><i class="fa fa-undo"></i>{{ trans('lang.cancel')}}</a>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('scripts')

<script type="text/javascript">

    var defaultLatLong = JSON.parse('<?php echo json_encode($latlong); ?>');
    
    if (!defaultLatLong || Object.keys(defaultLatLong).length === 0) {
        var default_lat = 23.022505;
        var default_lng = 72.571365;
    } else {
        var default_lat = parseFloat(defaultLatLong.lat);
        var default_lng = parseFloat(defaultLatLong.lng);
    }
  
    var map;
    var markers = [];
    var data = [];
    let mapType = "{{ $mapType }}"; 
    
    function initializeGoogleMap() {
        map = new google.maps.Map(document.getElementById('map'), {
            center: new google.maps.LatLng(default_lat, default_lng),
            zoom: 7,
            mapTypeId: 'roadmap',
            mapTypeControl: false,
            zoomControl: true,
            scaleControl: true,
            streetViewControl: false,
            fullscreenControl: true,
        });
        var directionsService = new google.maps.DirectionsService();
        var directionsRenderer = new google.maps.DirectionsRenderer();
        directionsRenderer.setMap(map);
        document.getElementById('pickup').addEventListener('input', pickLocation);
    }

    function initializeOSM() {
        map = L.map('map').setView([default_lat, default_lng], 7);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; OpenStreetMap contributors'
        }).addTo(map);
        pickupMarker = L.marker([0, 0]).addTo(map);
        directionsLayer = L.layerGroup().addTo(map);
        document.getElementById("pickup").addEventListener("click", pickLocation);
        document.getElementById('pickup').addEventListener('change', pickLocation);
    }

    function pickLocation() {
        if(mapType == "OSM"){
            $("#pickup").autocomplete({
                source: function (request, response) {
                    $.getJSON("https://nominatim.openstreetmap.org/search", {
                        format: "json",
                        q: request.term,
                        addressdetails: 1,
                        limit: 5
                    }, function (data) {
                        response($.map(data, function (item) {
                            return {
                                label: item.display_name,
                                value: item.display_name,
                                lat: item.lat,
                                lon: item.lon
                            };
                        }));
                    });
                },
                select: function (event, ui) {
                    $("#pickup").val(ui.item.value);
                    $("#pickup_lat").val(ui.item.lat);
                    $("#pickup_long").val(ui.item.lon);
                    if (!pickupMarker) {
                        pickupMarker = L.marker([ui.item.lat, ui.item.lon]).addTo(map);
                    } else {
                        pickupMarker.setLatLng([ui.item.lat, ui.item.lon]);
                    }
                    map.setView([ui.item.lat, ui.item.lon], 15);
                    $('.book_vehicle_type').show();
                    $("#vehicle_type").prop('required', true);
                    $("#package_id").prop('required', true);
                }
            });
        }
        else
        {
            var input = document.getElementById('pickup');
            var autocomplete = new google.maps.places.Autocomplete(input);
            google.maps.event.addListener(autocomplete, 'place_changed', function () {
                var place = autocomplete.getPlace();
                address_lat = place.geometry.location.lat();
                $('#pickup_lat').val(address_lat);
                address_lng = place.geometry.location.lng();
                $('#pickup_long').val(address_lng);
                map.setCenter({ lat: address_lat, lng: address_lng });
                map.setZoom(15);
                $('.book_vehicle_type').show();
                $("#vehicle_type").prop('required', true);
                $("#package_id").prop('required', true);
            });
        }
    }

    $(document).on('change','#vehicle_type',function(){
        var vehicle_type=$('#vehicle_type').val();
        var pickup_lat=  $('#pickup_lat').val();
        var pickup_lng=$('#pickup_long').val();
        var packages = @json($packages);
        var $package = $("#package_id");
        $package.empty().append('<option value="">{{ trans("lang.select_package") }}</option>');
        if(vehicle_type){
            packages.forEach(function(pkg) {
                if (pkg.vehicleTypeId == vehicle_type) {
                    $package.append(
                        `<option value="${pkg.id}" data-type="${pkg.vehicleTypeId}" data-package='${JSON.stringify(pkg)}'>${pkg.title}</option>`
                    );
                }
            });
        }
        getDrivers(vehicle_type, 'rental');
        $("#package_details").hide();
    });

    $(document).on('change', '#package_id', function() {
        var selectedOption = $(this).find('option:selected');
        var packageData = selectedOption.data('package');
        var currencySymbol = '{{ $currency-> symbole }}';
        if (packageData) {
            $("#package_details").show();
            var html = '<label class="col-3 control-label ml-2">{{ trans("lang.package_details") }}</label>' +
            '<ul class="package-details-list">' +
                '<li><strong>{{ trans("lang.package_name") }}:</strong> ' + packageData.title + '</li>' +
                '<li><strong>{{ trans("lang.package_price") }}:</strong> ' + currencySymbol + parseFloat(packageData.baseFare).toFixed(2) + '</li>' +
                '<li><strong>{{ trans("lang.package_included_hours") }}:</strong> ' + packageData.includedHours + ' H</li>' +
                '<li><strong>{{ trans("lang.package_included_distance") }}:</strong> ' + packageData.includedDistance + ' Km</li>' +
                '<li><strong>{{ trans("lang.package_extra_km_fare") }}:</strong> ' + currencySymbol + parseFloat(packageData.extraKmFare).toFixed(2) + '</li>' +
                '<li><strong>{{ trans("lang.package_extra_min_fare") }}:</strong> ' + currencySymbol + parseFloat(packageData.extraMinuteFare).toFixed(2) + '</li>' +
            '</ul>';
           $("#package_details").html(html);
        } else {
            $("#package_details").hide();
        }
    });

    $(document).on('change','input[name="driver_assign"]',function(){
        if($(this).val() == "manual"){
            $("#manual_driver").removeClass('d-none');
            $("#driver_id").prop('required', true);
        }else{
            $("#manual_driver").addClass('d-none');
            $("#driver_id").prop('required', false);
        }
    });

    function getDrivers(vehicle_type, service_type){
        var $driverSelect = $('#driver_id');
        $driverSelect.find('option:not(:first)').remove();
        if(vehicle_type && service_type){
            $.ajax({
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                url:'/get-drivers',
                method:"POST",
                data:{'vehicle_type':vehicle_type,'service_type':service_type},
                success: function(response){
                    if(response.data && response.data.length > 0){
                        $.each(response.data, function(index, driver){
                            var driverName = driver.prenom + ' ' + driver.nom;
                            $driverSelect.append('<option value="'+driver.id+'">'+driverName+'</option>');
                        });
                    }
                },
            });
        }
    }

</script>
@endsection
