@php
    $mapCtx = is_object(company()) ? company() : companyOrGlobalSetting();
    if (! is_object($mapCtx)) {
        $mapCtx = global_setting();
    }
    $mapCenterLat = is_object($mapCtx) ? ($mapCtx->latitude ?? '0') : '0';
    $mapCenterLng = is_object($mapCtx) ? ($mapCtx->longitude ?? '0') : '0';
    $mapApiKeyPresent = global_google_map_key() !== '';
@endphp
@if (! $mapApiKeyPresent)
    <div class="alert alert-warning mb-0">@lang('messages.googleMapMessage')</div>
@else
<script type="text/javascript">
    var attendances = @json($attendances);

    var map = new google.maps.Map(document.getElementById('attendance-data'), {
        zoom: 13,
        center: new google.maps.LatLng(parseFloat({{ $mapCenterLat }}), parseFloat({{ $mapCenterLng }})),
        mapTypeId: google.maps.MapTypeId.ROADMAP
    });

    var infowindow = new google.maps.InfoWindow();
    var bounds = new google.maps.LatLngBounds();

    var marker, i;

    for (i = 0; i < attendances.length; i++) {
        if (!attendances[i].latitude || !attendances[i].longitude) {
            continue;
        }
        position = new google.maps.LatLng(attendances[i].latitude, attendances[i].longitude);
        var userImg = (attendances[i].user && attendances[i].user.image_url) ? attendances[i].user.image_url : '';

        marker = new google.maps.Marker({
            position: position,
            map: map,
            animation: google.maps.Animation.DROP,
            icon: userImg ? {
                url: userImg,
                scaledSize: new google.maps.Size(30, 30)
            } : undefined
        });
        bounds.extend(position);


        google.maps.event.addListener(marker, 'click', (function(marker, i) {
            var u = attendances[i].user || {};
            var infoContent = '<div class="card border-0 b-shadow-4"><div class="card-horizontal align-items-center"><div class="card-img"> <img class="" src="'+(u.image_url || '')+'" alt=""></div><div class="card-body border-0 pl-0"><p class="f-13 font-weight-bold text-dark-grey mb-0">'+(u.name || '')+'</p><p class="f-13 font-weight-normal text-dark-grey mb-0">@lang("modules.attendance.clock_in"): '+moment(attendances[i].clock_in_time).format('DD-MMMM-YYYY HH:mm:ss')+'</p><p class="f-13 font-weight-normal text-dark-grey mb-0">@lang("modules.attendance.clock_out"): '+(attendances[i].clock_out_time ? moment(attendances[i].clock_out_time).format('DD-MMMM-YYYY HH:mm:ss') : '@lang("modules.attendance.notClockOut")')+'</p><p class="f-13 font-weight-normal text-dark-grey mb-0">@lang("modules.attendance.working_from"): '+(attendances[i].working_from || '')+'</p></div></div>';
            return function() {
                infowindow.setContent(infoContent);
                infowindow.open(map, marker);
            }
        })(marker, i));
    }

    var markers = [];
    for (var j = 0; j < markers.length; j++) {
        bounds.extend(markers[j]);
    }

    if (!bounds.isEmpty()) {
        map.fitBounds(bounds);
    }
</script>
@endif
