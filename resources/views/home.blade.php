<!--@extends('layouts.app')-->
@section('content')
<div id="main-wrapper" class="page-wrapper">
    <!-- start container-->
    <div class="container-fluid">
        <!--map Start-->
        <div class="row daes-sec-sec">
            <div class="col-12">
                <div class="card">
                    <div class="box-header">
                        <h3 class="box-title">{{trans('lang.on_ride_cars')}}</h3>
                    </div>
                    <div class="card-body">
                        <div id="map" style="height:500px"></div>
                    </div>
                </div>
            </div>
        </div>
        <!--map End-->
    </div>
    <!-- end container -->
</div>
<!-- end page-wrapper -->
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
    
    var data = JSON.parse('<?php echo json_encode($data); ?>'); 
    var markers = [];
    var map;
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
        setTimeout(function () {
            LoadRides(data);
        }, 1000);
    }

    function initializeOSM() {
        map = L.map('map').setView([default_lat, default_lng], 7);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; OpenStreetMap contributors'
        }).addTo(map);
        setTimeout(function () {
            LoadRides(data);
        }, 1000);
    }
   
    function LoadRides(data) {
        if (!data || data.length === 0) {
            console.warn("No rides data found.");
            return;
        }
        $.each(data, function (key, val) {
            if (typeof val.latlong !== 'undefined' && val.latlong.length === 2) {
                var lat = parseFloat(val.latlong[0]);
                var lng = parseFloat(val.latlong[1]);
                if (isNaN(lat) || isNaN(lng)) {
                    console.error("Invalid lat/lng values:", val.latlong);
                    return; // Skip invalid coordinates
                }
                var content = `
                    <div class="p-2">
                        <h6>Driver Name : ${val.name ?? '-'} </h6>
                        <h6>Mobile : ${val.mobile ?? '-'} </h6>
                        <h6>Car Number : ${val.vehicle_number ?? '-'} </h6>
                        <h6>Car Type : ${val.vehicle_type_name ?? '-'} </h6>
                        <h6>Ride Type : ${val.type ?? '-'} </h6>
                    </div>`;
                var iconImg = "{{ asset('images/sport-car.png') }}";
                if (mapType === "OSM") {
                    var osmIcon = L.icon({
                        iconUrl: iconImg,
                        iconSize: [35, 35]
                    });
                    var osmMarker = L.marker([lat, lng], { icon: osmIcon }).addTo(map);
                    osmMarker.bindPopup(content);
                    markers.push(osmMarker);
                }
                else
                {
                    var infowindow = new google.maps.InfoWindow({
                        content: content
                    });
                    var carIcon = new google.maps.Marker({
                        position: new google.maps.LatLng(lat, lng),
                        icon: {
                            url: iconImg,
                            scaledSize: new google.maps.Size(35, 35)
                        },
                        map: map
                    });
                    carIcon.addListener('click', function () {
                        infowindow.open(map, carIcon);
                    });
                    markers.push(carIcon);
                    setInterval(function() {
                        toggleBounce(carIcon);
                    },10000);
                }
            }
        });
        function toggleBounce(carIcon) {
            if (carIcon.getAnimation() !== null) {
                carIcon.setAnimation(null);
            } else {
                carIcon.setAnimation(google.maps.Animation.VA);
            }
        }
    }
</script>
@endsection
