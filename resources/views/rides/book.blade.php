@extends('layouts.app')
@section('content')
    <div class="page-wrapper">
        <div class="row page-titles">
            <div class="col-md-5 align-self-center">
                <h3 class="text-themecolor">{{trans('lang.book_now')}}</h3>
            </div>
            <div class="col-md-7 align-self-center">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="{{url('/dashboard')}}">{{trans('lang.dashboard')}}</a></li>
                    <li class="breadcrumb-item"><a href="{!! route('rides') !!}">{{trans('lang.all_rides')}}</a></li>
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
                            <form action="{{ route('ridebook.store') }}" method="post" enctype="multipart/form-data" id="create_driver">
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
                                                    <span id="error-user_id"></span>
                                                    <div class="mt-3"> 
                                                        <a target="_blank" href="{{route('createuser')}}" class=""><i class="fa fa-plus mr-2"></i>{{trans('lang.walk_in_customer')}}</a>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="form-group row width-50">
                                                <label class="col-3 control-label">{{trans('lang.number_poeple')}}</label>
                                                <div class="col-5">
                                                    <input type="number" min="1" value="1" class="form-control pickup" name="number_poeple" required>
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
                                                    <span id="error-pickup"></span>
                                                </div>
                                            </div>
                                            <div class="form-group row width-50">
                                                <label class="col-3 control-label">{{trans('lang.dropup_location')}}</label>
                                                <div class="col-7">
                                                    <input type="text" class="form-control dropup" id="dropup" name="dropup" autocomplete="on" required>
                                                    <input type="hidden" class="form-control drop_lat" id="drop_lat" name="drop_lat">
                                                    <input type="hidden" class="form-control drop_lng" id="drop_lng" name="drop_lng">
                                                    <span id="error-dropup"></span>
                                                </div>
                                            </div>
                                        </fieldset>
                                        <fieldset class="book_vehicle_type" id="vehicleTypeDiv" style="display:none">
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
                                            <div class="row ml-2">
                                                <div class="col-md-4">
                                                    <h4><strong id="wallet">{{trans('lang.total')}} : --</strong> </h4>
                                                </div>
                                                <div class="col-md-4">
                                                    <h4><strong id="distance">{{trans('lang.distance')}} : --</strong> </h4>
                                                </div>
                                                <div class="col-md-4">
                                                    <h4><strong id="duration">{{trans('lang.time')}} : --</strong> </h4>
                                                </div>
                                            </div>
                                        </fieldset>
                                        <fieldset>
                                            <legend>{{trans('lang.payment_method')}}</legend>
                                            <div class="form-group row width-50">
                                                <div class="form-check form-check-inline">
                                                    <input class="form-check-input" id="cash" type="radio" name="payment_opt" value="Cash" checked/>
                                                    <label class="form-check-label book" for="cash">{{trans('lang.cash')}}</label>
                                                </div>
                                            </div>
                                            <input type="text" id="montant"  name="montant" hidden />
                                            <input type="text" id="duree"  name="duree" hidden />
                                            <input type="text" id="dist"  name="distance" hidden />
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
                                    <a href="{!! route('rides') !!}" class="btn btn-default"><i class="fa fa-undo"></i>{{ trans('lang.cancel')}}</a>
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

    var defaultLatLong=JSON.parse('<?php echo json_encode($latlong); ?>');
    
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
        document.getElementById('dropup').addEventListener('input', dropLocation);
    }

    function initializeOSM() {
        
        map = L.map('map').setView([default_lat, default_lng], 7);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; OpenStreetMap contributors'
        }).addTo(map);
        pickupMarker = L.marker([0, 0]).addTo(map);
        dropMarker = L.marker([0, 0]).addTo(map);
        directionsLayer = L.layerGroup().addTo(map);
        
        document.getElementById("pickup").addEventListener("click", pickLocation);
        document.getElementById("dropup").addEventListener("click", dropLocation);
        document.getElementById('pickup').addEventListener('change', pickLocation);
        document.getElementById('dropup').addEventListener('change', dropLocation);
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
                    getDirection();
                    map.setView([ui.item.lat, ui.item.lon], 15);
                    $('.book_vehicle_type').show();
                    $("#vehicle_type").prop('required', true);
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
                var drop_lat=$('#drop_lat').val();
                var drop_lng=$('#drop_lng').val();
                if(drop_lat!='' && drop_lng!=''){
                    setTimeout(getDirection,1000);
                }
                $('.book_vehicle_type').show();
                $("#vehicle_type").prop('required', true);
            });
        }
    }

    function dropLocation() {
        if (mapType === "OSM") {
            $("#dropup").autocomplete({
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
                    $("#dropup").val(ui.item.value);
                    $("#drop_lat").val(ui.item.lat);
                    $("#drop_lng").val(ui.item.lon);
                    if (!dropMarker) {
                        dropMarker = L.marker([ui.item.lat, ui.item.lon]).addTo(map);
                    } else {
                        dropMarker.setLatLng([ui.item.lat, ui.item.lon]);
                    }
                    getDirection();
                }
            });
        }
        else
        {
            var input = document.getElementById('dropup');
            var autocomplete = new google.maps.places.Autocomplete(input);
            google.maps.event.addListener(autocomplete, 'place_changed', function () {
                var place = autocomplete.getPlace();
                drop_address_lat = place.geometry.location.lat();
                $('#drop_lat').val(drop_address_lat);
                drop_address_lng = place.geometry.location.lng();
                $('#drop_lng').val(drop_address_lng);
                setTimeout(getDirection,1000);
            });
        }
    }

    function getDirection(){
        
        var pickup_lat = $('#pickup_lat').val();
        var pickup_lng = $('#pickup_long').val();
        var drop_lat = $('#drop_lat').val();
        var drop_lng = $('#drop_lng').val();
                var drop_location = $('#dropup').val();

        if (!pickup_lat || !pickup_lng || !drop_lat || !drop_lng) return;

        if (mapType === "OSM") {

            if (!directionsLayer) {
                directionsLayer = L.layerGroup().addTo(map); // Initialize directions layer
            }
            directionsLayer.clearLayers();
            
            fetch(`https://router.project-osrm.org/route/v1/driving/${pickup_lng},${pickup_lat};${drop_lng},${drop_lat}?overview=full&geometries=geojson`)
            .then((response) => response.json())
            .then((data) => {
                if (data.routes && data.routes.length > 0) {
                    var route = L.geoJSON({
                        type: "Feature",
                        geometry: data.routes[0].geometry
                    }, {
                        style: { color: "blue", weight: 5 }
                    }).addTo(directionsLayer);

                    map.fitBounds(route.getBounds());
                } else {
                    console.warn("No route found in OSRM response.");
                }
            })
            .catch((error) => console.error("Error fetching OSRM route:", error));
        }
        else
        {
            var marker;
            var myLatlng = new google.maps.LatLng( parseFloat(drop_lat) , parseFloat(drop_lng) );
            var geocoder = new google.maps.Geocoder();
            var infowindow = new google.maps.InfoWindow();
            var mapOptions = {
                zoom: 10,
                center: myLatlng,
                streetViewControl: false,
                mapTypeId: google.maps.MapTypeId.ROADMAP
            };
            map = new google.maps.Map(document.getElementById("map"), mapOptions);
            marker = new google.maps.Marker({
                map: map,
                position: myLatlng,
                draggable: true
            });
            google.maps.event.addListener(marker, 'click', function () {
                infowindow.setContent( drop_location  );
                infowindow.open(map, marker);
            });
            //Set direction route
            let directionsService = new google.maps.DirectionsService();
            let directionsRenderer = new google.maps.DirectionsRenderer();
            directionsRenderer.setMap(map);
            const origin = {lat: parseFloat(pickup_lat) , lng: parseFloat(pickup_lng) };
            const destination = {lat: parseFloat(drop_lat) , lng: parseFloat(drop_lng) };
            const route = {
                origin: origin,
                destination: destination,
                travelMode: 'DRIVING'
            }
            directionsService.route(route, function (response, status) {
                if (status !== 'OK') {
                    window.alert('Directions request failed due to ' + status);
                    return;
                } else {
                    directionsRenderer.setDirections(response);
                    var directionsData = response.routes[0].legs[0];
                }
            });
        }
    }

    $(document).on('change','#vehicle_type',function(){
        var vehicle_type = $('#vehicle_type').val();
        var pickup_lat = $('#pickup_lat').val();
        var pickup_lng = $('#pickup_long').val();
        var drop_lat = $('#drop_lat').val();
        var drop_lng = $('#drop_lng').val();
        getDrivers(vehicle_type, 'ride');
        if(vehicle_type && pickup_lat && pickup_lng && drop_lat && drop_lng){
            $.ajax({
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                url:'/get-distance',
                method:"POST",
                data:{'vehicle_type':vehicle_type,'pickup_lat':pickup_lat,'pickup_lng':pickup_lng,'drop_lat':drop_lat,'drop_lng':drop_lng},
                success: function(data){
                    var wallet = parseFloat(data.amount).toFixed(2);
                    $('#montant').val(wallet);
                    var distance=  parseFloat(data.distance).toFixed(2);
                    $('#distance').text("Distance : "+distance+" KM");
                    $('#dist').val(distance);
                    $('#wallet').text("Total : "+data.currency+wallet);
                    $('#duration').text("Time :"+ data.duration);
                    $('#duree').val(data.duration);
                },
            });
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
