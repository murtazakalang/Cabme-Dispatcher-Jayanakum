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
                    <li class="breadcrumb-item"><a href="{!! route('parcel') !!}">{{trans('lang.all_parcels')}}</a></li>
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
                            <form action="{{ route('parcelbook.store') }}" method="post" enctype="multipart/form-data"
                                  id="create_driver">
                                @csrf
                                <div class="row restaurant_payout_create">
                                    <div class="restaurant_payout_create-inner">
                                        <fieldset>
                                            <legend>{{trans('lang.sender_information')}}</legend>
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
                                            <div class="form-group row width-50">
                                                <label class="col-3 control-label">{{trans('lang.select_category')}}</label>
                                                <div class="col-7">
                                                    <select id='parcel_type' name="parcel_type" class="form-control select2" required>
                                                        <option value="">{{trans('lang.select_category')}}</option>
                                                        @foreach($categories as $category)
                                                            <option value="{{$category->id}}">{{$category->title}}</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                            </div>
                                            <div class="form-group row width-100">
                                                <label class="col-3 control-label">{{trans('lang.sender_address')}}</label>
                                                <div class="col-7">
                                                    <input type="text" class="form-control" id="source" name="source" autocomplete="on" required>
                                                    <input type="hidden" class="form-control" id="lat_source" name="lat_source">
                                                    <input type="hidden" class="form-control" id="lng_source" name="lng_source">
                                                </div>
                                            </div>
                                            <div class="form-group row width-50">
                                                <label class="col-3 control-label">{{trans('lang.sender_name')}}</label>
                                                <div class="col-7">
                                                    <input type="text" class="form-control" id="sender_name" name="sender_name" required>
                                                </div>
                                            </div>
                                            <div class="form-group row width-50">
                                                <label class="col-3 control-label">{{trans('lang.sender_phone')}}</label>
                                                <div class="col-7">
                                                    <div class="phone-box position-relative">
                                                        <span class="country_flag"><img id="sender_flag_icon" src="{{ asset('images/af.png') }}" class="flag-icon"></span>
                                                        <select name="sender_country_code" class="form-control" id="sender_country_code">
                                                            @foreach($countries as $country)
                                                                <option value="+{{ $country->phone }}" data-code="{{ strtolower($country->code) }}">
                                                                    {{ $country->libelle }} (+{{ $country->phone }})
                                                                </option>
                                                            @endforeach
                                                        </select>
                                                        <input type="text" class="form-control user_phone" id="sender_phone" name="sender_phone" onkeypress="return event.charCode >= 48 && event.charCode <= 57" required>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="form-group row width-100">
                                                <label class="col-3 control-label">{{trans('lang.parcel_pick_date_time')}}</label>
                                                <div class="col-12">
                                                    <div class="row">   
                                                        <div class="col-md-6">  
                                                            <input class="form-control" type="date" name="parcel_date" id="parcel_date" min="{{ date('Y-m-d') }}" required>
                                                        </div>
                                                        <div class="col-md-6">
                                                            <input class="form-control" type="time" name="parcel_time" id="parcel_time" required>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="form-group row width-50">
                                                <label class="col-3 control-label">{{trans('lang.parcel_height')}}</label>
                                                <div class="col-7">
                                                    <select class="form-control" name="parcel_dimension" id="parcel_dimension" required>
                                                        <option value="">{{ trans('lang.select_height') }}</option>
                                                        @for ($i = 1; $i <= 60; $i++)
                                                            <option value="{{ $i }}">{{ $i }} ft.</option>
                                                        @endfor
                                                    </select>
                                                </div>
                                            </div>
                                            <div class="form-group row width-50">
                                                <label class="col-3 control-label">{{trans('lang.parcel_weight')}}</label>
                                                <div class="col-7">
                                                    <select class="form-control" name="parcel_weight" id="parcel_weight" required>
                                                        <option value="">{{ trans('lang.select_weight') }}</option>
                                                        @for ($i = 1; $i <= 60; $i++)
                                                            <option value="{{ $i }}">{{ $i }} Kg</option>
                                                        @endfor
                                                    </select>
                                                </div>
                                            </div>
                                            <div class="form-group row width-100">
                                                <label class="col-3 control-label">{{trans('lang.note')}}</label>
                                                <div class="col-7">
                                                    <input type="text" class="form-control" id="note" name="note">
                                                </div>
                                            </div>
                                        </fieldset>
                                        <fieldset>
                                            <legend>{{trans('lang.receiver_information')}}</legend>
                                            <div class="form-group row width-100">
                                                <label class="col-3 control-label">{{trans('lang.receiver_address')}}</label>
                                                <div class="col-7">
                                                    <input type="text" class="form-control" id="destination" name="destination" autocomplete="on" required>
                                                    <input type="hidden" class="form-control" id="lat_destination" name="lat_destination">
                                                    <input type="hidden" class="form-control" id="lng_destination" name="lng_destination">
                                                </div>
                                            </div>
                                            <div class="form-group row width-50">
                                                <label class="col-3 control-label">{{trans('lang.receiver_name')}}</label>
                                                <div class="col-7">
                                                    <input type="text" class="form-control" id="receiver_name" name="receiver_name" required>
                                                </div>
                                            </div>
                                            <div class="form-group row width-50">
                                                <label class="col-3 control-label">{{trans('lang.receiver_phone')}}</label>
                                                <div class="col-7">
                                                    <div class="phone-box position-relative">
                                                        <span class="country_flag"><img id="receiver_flag_icon" src="{{ asset('images/af.png') }}" class="flag-icon"></span>
                                                        <select name="receiver_country_code" class="form-control" id="receiver_country_code">
                                                            @foreach($countries as $country)
                                                                <option value="+{{ $country->phone }}" data-code="{{ strtolower($country->code) }}">
                                                                    {{ $country->libelle }} (+{{ $country->phone }})
                                                                </option>
                                                            @endforeach
                                                        </select>
                                                        <input type="text" class="form-control user_phone" id="receiver_phone" name="receiver_phone" onkeypress="return event.charCode >= 48 && event.charCode <= 57" required>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="form-group row width-100">
                                                <label class="col-3 control-label">{{trans('lang.parcel_drop_date_time')}}</label>
                                                <div class="col-12">
                                                    <div class="row">   
                                                        <div class="col-md-6">  
                                                            <input class="form-control" type="date" name="receive_date" id="receive_date" min="{{ date('Y-m-d') }}" required>
                                                        </div>
                                                        <div class="col-md-6">
                                                            <input class="form-control" type="time" name="receive_time" id="receive_time" required>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="row ml-2" id="total_estimation" style="display:none">
                                                <div class="col-md-4">
                                                    <h4><strong id="total_amount">{{trans('lang.total')}} : --</strong> </h4>
                                                </div>
                                                <div class="col-md-4">
                                                    <h4><strong id="total_distance">{{trans('lang.distance')}} : --</strong> </h4>
                                                </div>
                                            </div>
                                        </fieldset>
                                        <fieldset>
                                            <legend>{{trans('lang.upload_parcel_images')}}</legend>
                                            <div class="form-group row width-100">
                                                <div class="col-7">
                                                    <input type="file" class="" name="parcel_images[]" id="parcel_images" multiple onchange="previewImages(this);">
                                                </div>
                                                <div id="image_preview" style="display: none; padding-left: 15px; padding-top: 15px;">
                                                    <img class="rounded" style="width:50px" id="uploding_image" src="#" alt="image">
                                                </div>
                                                 <div class="form-text text-muted pl-3 pt-2">
                                                    {{ trans('lang.upload_parcel_images_help') }}
                                                </div>
                                            </div>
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
                                                    <input class="form-check-input" id="automatic" type="radio" name="driver_assign" value="automatic" checked/>
                                                    <label class="form-check-label book" for="automatic">{{trans('lang.automatic')}}</label>
                                                </div>
                                                <div class="form-check form-check-inline">
                                                    <input class="form-check-input" id="manual" type="radio" name="driver_assign" value="manual"/>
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
                                    <a href="{!! route('parcel') !!}" class="btn btn-default"><i class="fa fa-undo"></i>{{ trans('lang.cancel')}}</a>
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
    var sourceMarker;
    var dropMarker;
    var markers = [];
    var data = [];
    let mapType = "{{ $mapType }}"; 
    let googleMapKey = "{{ $googleMapKey }}"; 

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
        document.getElementById('source').addEventListener('input', pickLocation);
        document.getElementById('destination').addEventListener('input', dropLocation);
    }

    function initializeOSM() {
        map = L.map('map').setView([default_lat, default_lng], 7);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; OpenStreetMap contributors'
        }).addTo(map);
        sourceMarker = L.marker([0, 0]).addTo(map);
        directionsLayer = L.layerGroup().addTo(map);
        
        document.getElementById("source").addEventListener("click", pickLocation);
        document.getElementById("destination").addEventListener("click", dropLocation);
        document.getElementById('source').addEventListener('change', pickLocation);
        document.getElementById('destination').addEventListener('change', dropLocation);
    }

    function pickLocation() {
        if(mapType == "OSM"){
            $("#source").autocomplete({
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
                    $("#source").val(ui.item.value);
                    $("#lat_source").val(ui.item.lat);
                    $("#lng_source").val(ui.item.lon);
                    if (!sourceMarker) {
                        sourceMarker = L.marker([ui.item.lat, ui.item.lon]).addTo(map);
                    } else {
                        sourceMarker.setLatLng([ui.item.lat, ui.item.lon]);
                    }
                    map.setView([ui.item.lat, ui.item.lon], 15);
                    getDirection();
                }
            });
        }
        else
        {
            var input = document.getElementById('source');
            var autocomplete = new google.maps.places.Autocomplete(input);
            google.maps.event.addListener(autocomplete, 'place_changed', function () {
                var place = autocomplete.getPlace();
                address_lat = place.geometry.location.lat();
                $('#lat_source').val(address_lat);
                address_lng = place.geometry.location.lng();
                $('#lng_source').val(address_lng);
                map.setCenter({ lat: address_lat, lng: address_lng });
                map.setZoom(15);
                setTimeout(getDirection,1000);
            });
        }
    }

    function dropLocation() {
        if (mapType === "OSM") {
            $("#destination").autocomplete({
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
                    $("#destination").val(ui.item.value);
                    $("#lat_destination").val(ui.item.lat);
                    $("#lng_destination").val(ui.item.lon);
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
            var input = document.getElementById('destination');
            var autocomplete = new google.maps.places.Autocomplete(input);
            google.maps.event.addListener(autocomplete, 'place_changed', function () {
                var place = autocomplete.getPlace();
                drop_address_lat = place.geometry.location.lat();
                $('#lat_destination').val(drop_address_lat);
                drop_address_lng = place.geometry.location.lng();
                $('#lng_destination').val(drop_address_lng);
                setTimeout(getDirection,1000);
            });
        }
    }
    
    function getDirection(){
        
        var lat_source = $('#lat_source').val();
        var lng_source = $('#lng_source').val();
        var lat_destination = $('#lat_destination').val();
        var lng_destination = $('#lng_destination').val();
                var drop_location = $('#destination').val();

        if (!lat_source || !lng_source || !lat_destination || !lng_destination) return;

        getDistance();

        if (mapType === "OSM") {

            if (!directionsLayer) {
                directionsLayer = L.layerGroup().addTo(map); // Initialize directions layer
            }
            directionsLayer.clearLayers();
            
            fetch(`https://router.project-osrm.org/route/v1/driving/${lng_source},${lat_source};${lng_destination},${lat_destination}?overview=full&geometries=geojson`)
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
            var myLatlng = new google.maps.LatLng( parseFloat(lat_destination) , parseFloat(lng_destination) );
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
            const origin = {lat: parseFloat(lat_source) , lng: parseFloat(lng_source) };
            const destination = {lat: parseFloat(lat_destination) , lng: parseFloat(lng_destination) };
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

    $(document).on('change','input[name="driver_assign"]',function(){
        if($(this).val() == "manual"){
            $("#manual_driver").removeClass('d-none');
            $("#driver_id").prop('required', true);
        }else{
            $("#manual_driver").addClass('d-none');
            $("#driver_id").prop('required', false);
        }
    });

    $('#sender_country_code, #receiver_country_code').select2({
        templateSelection: function (data, container) {
            if (data.id) {
                return data.id;
            }
            return data.text;
        }
    });

    $(document).on("change", "#sender_country_code", function() {
        let code = $("#sender_country_code option:selected").data('code');
        $("#sender_flag_icon").attr("src", `https://flagcdn.com/w40/${code}.png`)
    });

    $(document).on("change", "#receiver_country_code", function() {
        let code = $("#receiver_country_code option:selected").data('code');
        $("#receiver_flag_icon").attr("src", `https://flagcdn.com/w40/${code}.png`)
    });

    $(document).on("change", "#parcel_weight", function() {
        getDistance();
    });

    function previewImages(input) {
        var preview = document.getElementById('image_preview');
        preview.innerHTML = '';
        if (input.files) {
            preview.style.display = 'flex';
            Array.from(input.files).forEach(file => {
                var reader = new FileReader();
                reader.onload = function(e) {
                    var img = document.createElement('img');
                    img.src = e.target.result;
                    img.style.width = '50px';
                    img.style.height = '50px';
                    img.style.margin = '0px 10px 0px 0px';
                    img.style.objectFit = 'cover';
                    img.classList.add('rounded');
                    preview.appendChild(img);
                }
                reader.readAsDataURL(file);
            });
        }
    }

    getDrivers('all', 'parcel');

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

    function getDistance(){
        //get distance calculation
        $("#total_estimation").hide();
        var parcel_weight = $('#parcel_weight').val();
        var lat_source = $('#lat_source').val();
        var lng_source = $('#lng_source').val();
        var lat_destination = $('#lat_destination').val();
        var lng_destination = $('#lng_destination').val();
        if(parcel_weight && lat_source && lng_source && lat_destination && lng_destination){
            $.ajax({
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                url:'/get-parcel-distance',
                method:"POST",
                data:{'parcel_weight':parcel_weight,'lat_source':lat_source,'lng_source':lng_source,'lat_destination':lat_destination,'lng_destination':lng_destination},
                success: function(data){
                    $("#total_estimation").show();
                    var total_amount = parseFloat(data.amount).toFixed(2);
                    var total_distance = parseFloat(data.distance).toFixed(2);
                    $('#total_distance').text("Distance : "+total_distance+" KM");
                    $('#total_amount').text("Total : "+data.currency+total_amount);
                },
            });
        }
    }

</script>
@endsection
