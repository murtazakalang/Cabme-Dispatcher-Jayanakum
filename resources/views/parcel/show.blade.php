@extends('layouts.app')
@section('content')
    <div class="page-wrapper ridedetail-page">
        <div class="row page-titles"> 
            <div class="col-md-5 align-self-center">
                <h3 class="text-themecolor">{{trans('lang.booking_detail')}}</h3>
            </div>
            <div class="col-md-7 align-self-center">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item">
                        <a href="{!! url('/dashboard') !!}">{{trans('lang.home')}}</a>
                    </li>
                    <li class="breadcrumb-item">
                        <a href="{!! route('rides') !!}">{{trans('lang.all_parcels')}}</a>
                    </li>
                    <li class="breadcrumb-item active">
                        {{trans('lang.booking_detail')}}
                    </li>
                </ol>
            </div>
        </div>
        <div class="container-fluid">
            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-body">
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
                            <div id="data-table_processing" class="dataTables_processing panel panel-default" style="display: none;">{{trans('lang.processing')}}</div>
                                <div class="order_detail px-2" id="order_detail">
                                    <div class="order_detail-top">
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
                                            <div class="order_edit-genrl col-md-6">
                                                <h3 class="mb-4">{{trans('lang.general_details')}}</h3>
                                                <div class="order_detail-top-box">
                                                    <div class="form-group row widt-100 gendetail-col">
                                                        <label class="col-12 control-label"><strong>{{trans('lang.date_created')}}
                                                                : </strong><span
                                                                    id="createdAt">{{ date('d F Y h:i A',strtotime($ride->created_at))}}</span></label>
                                                    </div>
                                                    <div class="form-group row widt-100 gendetail-col">
                                                        <label class="col-12 control-label">
                                                            <strong>{{trans('lang.payment_methods')}} : </strong>
                                                            <span id="payment_method">{{$ride->payment_methods}}</span>
                                                        </label>
                                                    </div>
                                                    <div class="form-group row widt-100 gendetail-col">
                                                        <label class="col-12 control-label"><strong>{{trans('lang.total_amount')}}
                                                        : </strong><span id="payment_method">
                                                            @if($currency->symbol_at_right=="true")
                                                            {{ number_format($totalAmount,$currency->decimal_digit).$currency->symbole }}
                                                            @else
                                                            {{ $currency->symbole.number_format($totalAmount,$currency->decimal_digit) }}
                                                            @endif
                                                        </span>
                                                        </label>
                                                    </div>
                                                    <div class="form-group row widt-100 gendetail-col">
                                                        <label class="col-12 control-label">
                                                            <strong>{{trans('lang.parcel_pick_date_time')}} : </strong>
                                                           <span id="payment_method">
                                                                {{ \Carbon\Carbon::parse($ride->parcel_date.' '.$ride->parcel_time)->format('d F Y h:i A') }}
                                                            </span>
                                                        </label>
                                                    </div>
                                                    <div class="form-group row widt-100 gendetail-col">
                                                        <label class="col-12 control-label">
                                                            <strong>{{trans('lang.parcel_drop_date_time')}} : </strong>
                                                           <span id="payment_method">
                                                                {{ \Carbon\Carbon::parse($ride->receive_date.' '.$ride->receive_time)->format('d F Y h:i A') }}
                                                            </span>
                                                        </label>
                                                    </div>
                                                    <div class="form-group row widt-100 gendetail-col">
                                                        <label class="col-12 control-label">
                                                            <strong>{{trans('lang.booking_status')}} : </strong>
                                                             <span id="payment_method">
                                                                @if($ride->status=='new')
                                                                <span class="badge badge-primary">{{ trans('lang.new')}}</span>
                                                                @elseif($ride->status=='on ride')
                                                                <span class="badge badge-warning"> {{ trans('lang.on_ride')}}</span>
                                                                @elseif($ride->status=='confirmed')
                                                                <span class="badge badge-success">{{ trans('lang.confirmed')}}</span>
                                                                @elseif($ride->status=='canceled')
                                                                <span class="badge badge-danger">{{ trans('lang.canceled')}}</span>
                                                                @elseif($ride->status=='completed')
                                                                <span class="badge badge-success"> {{ trans('lang.completed')}}</span>
                                                                @elseif($ride->status=='rejected')
                                                                <span class="badge badge-danger"> {{ trans('lang.driver_rejected')}}</span>
                                                                @endif
                                                            </span>
                                                        </label>
                                                    </div>
                                                    @if($ride->driver_assign == "manual" && $ride->status == "confirmed")
                                                        <form action="{{ route('parcelbook.changedriver') }}" method="post">
                                                        @csrf
                                                        <div class="form-group row width-100 gendetail-col">
                                                            <label class="col-3 control-label">{{trans('lang.assigned_driver')}}</label>
                                                            <div class="col-7">
                                                                <select id='driver_id' name="driver_id" class="form-control select2" required>
                                                                    <option value="">{{trans('lang.select_driver')}}</option>
                                                                </select>
                                                            </div>
                                                            <div class="mt-2">
                                                                <input type="hidden" name="ride_id" value="{{ $ride->id }}">
                                                                <button type="submit" class="btn btn-primary" id="changeDriverBtn" disabled>{{ trans('lang.change_driver')}}</button>
                                                            </div>
                                                        </div>
                                                        </form>
                                                    @endif
                                                </div>
                                            </div>
                                            <div class="order_edit-genrl col-md-6">
                                                <h3 class="mb-4">{{ trans('lang.customer_details')}}</h3>
                                                <div class="address order_detail-top-box">
                                                    <div class="form-group row widt-100 gendetail-col">
                                                        <label class="col-12 control-label"><strong
                                                                    style="width:30%">{{trans('lang.name')}}
                                                                : </strong><span style="margin-left: 10%;"
                                                                                 id="billing_name">{{ $ride->userPreNom}} {{ $ride->userNom}}</span></label>
                                                    </div>
                                                    <div class="form-group row widt-100 gendetail-col">
                                                        <label class="col-12 control-label"><strong
                                                                    style="width:30%">{{trans('lang.email')}}
                                                                : </strong><span style="margin-left: 10%;"
                                                                                 id="billing_email">{{$ride->userEmail}}</span></label>
                                                    </div>
                                                    <div class="form-group row widt-100 gendetail-col">
                                                        <label class="col-12 control-label"><strong
                                                                    style="width:30%">{{trans('lang.phone')}}
                                                                : </strong><span style="margin-left: 10%;"
                                                                                 id="billing_phone">{{$ride->userPhone}}</span></label>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="order-deta-btm mt-4">
                                            <div class="row">
                                                <div class="col-md-6 order-deta-btm-right">
                                                    <div class="resturant-detail">
                                                        <div class="card">
                                                            <div class="card-header">
                                                                <h4 class="card-header-title">{{trans('lang.parcel_detail')}}</h4>
                                                            </div>
                                                            <div class="card-body">
                                                                <h5 class="contact-info">{{trans('lang.sender_information')}}:</h5>
                                                                <p><strong>{{trans('lang.name')}}:</strong>
                                                                    <span id="vendor_name">{{$ride->sender_name}}</span>
                                                                </p>
                                                                <p><strong>{{trans('lang.phone')}}:</strong>
                                                                    <span id="vendor_phone">{{$ride->sender_phone}}</span>
                                                                </p>
                                                                <h5 class="contact-info">{{trans('lang.receiver_information')}}:</h5>
                                                                <p><strong>{{trans('lang.name')}}:</strong>
                                                                    <span id="vendor_name">{{$ride->receiver_name}}</span>
                                                                </p>
                                                                <p><strong>{{trans('lang.phone')}}:</strong>
                                                                    <span id="vendor_phone">{{$ride->receiver_phone}}</span>
                                                                </p>

                                                                <h5 class="contact-info">{{trans('lang.basic_details')}}:</h5>
                                                                <p><strong>{{trans('lang.pickup_location')}}:</strong>
                                                                    <span id="vendor_name">{{$ride->source}}</span>
                                                                </p>
                                                                <p><strong>{{trans('lang.dropup_location')}}:</strong>
                                                                    <span id="vendor_phone">{{$ride->destination}}</span>
                                                                </p>
                                                                <p><strong>{{trans('lang.parcel_category')}}:</strong>
                                                                    <span id="vendor_phone">{{$ride->parcel_category}}</span>
                                                                </p>
                                                                <p><strong>{{trans('lang.parcel_weight')}}:</strong>
                                                                    <span id="vendor_phone">{{$ride->parcel_weight}} Kg</span>
                                                                </p>
                                                                <p><strong>{{trans('lang.parcel_height')}}:</strong>
                                                                    <span id="vendor_phone">{{$ride->parcel_dimension}} Ft.</span>
                                                                </p>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="col-md-6 order-deta-btm-right">
                                                    <div class="resturant-detail">
                                                        <div class="card">
                                                            <div class="card-header">
                                                                <h4 class="card-header-title">{{trans('lang.driver_detail')}}</h4>
                                                            </div>
                                                            <div class="card-body">
                                                                <h5 class="contact-info">{{trans('lang.contact_info')}}:</h5>
                                                                <p><strong>{{trans('lang.name')}}:</strong>
                                                                    <span id="vendor_name">{{$ride->driverPreNom}} {{$ride->driverNom}}</span>
                                                                </p>
                                                                <p><strong>{{trans('lang.email')}}:</strong>
                                                                    <span id="vendor_email">{{$ride->driverEmail}}</span>
                                                                </p>
                                                                <p><strong>{{trans('lang.phone')}}:</strong>
                                                                    <span id="vendor_phone">{{$ride->driverPhone}}</span>
                                                                </p>
                                                                <h5 class="contact-info">{{trans('lang.car_info')}}:</h5>
                                                                <p><strong style="width:auto !important;">{{trans('lang.brand')}}
                                                                        :</strong>
                                                                    <span id="driver_carName">{{$ride->brand}}</span>
                                                                </p>
                                                                <p><strong style="width:auto !important;">{{trans('lang.car_number')}}
                                                                        :</strong>
                                                                    <span id="driver_carNumber">{{$ride->numberplate}}</span>
                                                                </p>
                                                                <p><strong style="width:auto !important;">{{trans('lang.car_model')}}
                                                                        :</strong>
                                                                    <span id="driver_carNumber">{{$ride->model}}</span>
                                                                </p>
                                                                <p><strong style="width:auto !important;">{{trans('lang.vehicle_type')}}
                                                                        :</strong>
                                                                    <span id="driver_car_make">{{$ride->vehicle_type}}</span>
                                                                </p>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                        </div>
                    </div>
                    <div class="form-group col-12 text-center btm-btn">
                        <a href="javascript:history.go(-1)" class="btn btn-default"><i class="fa fa-undo"></i>{{trans('lang.cancel')}}</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
    </div>
    </div>
@endsection

@section('scripts')

<script type="text/javascript">

    var map, marker, osmMap, osmMarker, osmLayer;
    
    $(document).ready(function () {
        var initialDriver = $('#driver_id').val();
        $('#driver_id').on('change', function() {
            var selectedDriver = $(this).val();
            if (selectedDriver && selectedDriver !== initialDriver) {
                $('#changeDriverBtn').prop('disabled', false);
            } else {
                $('#changeDriverBtn').prop('disabled', true);
            }
        });
        getDrivers('all', 'parcel');
    });
    
    function  initializeGoogleMap() {
        var myLatlng = new google.maps.LatLng({!! $ride->lat_source !!},{!! $ride->lng_source !!});
        const origin = {lat: {!! $ride->lat_destination !!}, lng: {!! $ride->lng_destination !!}};
        const destination = {lat: {!! $ride->lat_source !!}, lng: {!! $ride->lng_source !!}};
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
            infowindow.setContent('{!! $ride->destination_name !!}');
            infowindow.open(map, marker);
        });
        //Set direction route
        let directionsService = new google.maps.DirectionsService();
        let directionsRenderer = new google.maps.DirectionsRenderer();
        directionsRenderer.setMap(map);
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

    function initializeOSM() {
        let lat = parseFloat({!! $ride->lat_source !!});
        let lng = parseFloat({!! $ride->lng_source !!});
        if (isNaN(lat) || isNaN(lng)) {
            console.error("Invalid latitude or longitude for OSM map.");
            return;
        }
        osmMap = L.map('map').setView([lat, lng], 10);
        osmLayer = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; OpenStreetMap contributors'
        }).addTo(osmMap);
        osmMarker = L.marker([lat, lng], { draggable: true }).addTo(osmMap);
        L.Routing.control({
            waypoints: [
                L.latLng(parseFloat({!! $ride->lat_destination !!}), parseFloat({!! $ride->lng_destination !!})),
                L.latLng(lat, lng)
            ],
            routeWhileDragging: false,
            draggableWaypoints: false,
            addWaypoints: false
        }).addTo(osmMap);
    }

    function getDrivers(vehicle_type, service_type){
        let $driverSelect = $('#driver_id');
        $driverSelect.find('option:not(:first)').remove();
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
                        let driverName = driver.prenom + ' ' + driver.nom;
                        let assignedDriverId = "{{ $ride->assigned_driver_id }}";
                        let rideDriverId = "{{ $ride->id_conducteur }}";
                        let selected = '';
                        if (driver.id == assignedDriverId || driver.id == rideDriverId) {
                            selected = ' selected="selected"';
                        }
                        $('#driver_id').append(
                            '<option value="' + driver.id + '"' + selected + '>' + driverName + '</option>'
                        );
                    });
                }
            },
        });
    }

</script>

@endsection
