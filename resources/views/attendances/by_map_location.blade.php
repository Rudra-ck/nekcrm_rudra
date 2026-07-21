@extends('layouts.app')

@push('styles')
    <style>
        #attendance-data {
            height: 500px;
        }
    </style>
@endpush

@section('filter-section')

    @php
        $mapLocationCompany = is_object(company()) ? company() : companyOrGlobalSetting();
        if (! is_object($mapLocationCompany)) {
            $mapLocationCompany = global_setting();
        }
        $mapLocationTz = is_object($mapLocationCompany) ? ($mapLocationCompany->timezone ?? config('app.timezone')) : config('app.timezone');
        $mapLocationDateFormat = is_object($mapLocationCompany) ? ($mapLocationCompany->date_format ?? 'Y-m-d') : 'Y-m-d';
        $attSetMap = attendance_setting();
        $googleMapKey = global_google_map_key();
    @endphp

    <x-filters.filter-box>

        <div class="select-box d-flex py-2 pr-2 border-right-grey border-right-grey-sm-0">
            <p class="mb-0 pr-2 f-14 text-dark-grey d-flex align-items-center">@lang('app.date')</p>
            <div class="select-status">
                <input type="text" class="position-relative text-dark form-control border-0 p-2 text-left f-14 f-w-500 border-additional-grey"
                    id="attendance_date" placeholder="@lang('placeholders.date')"
                    value="{{ now($mapLocationTz)->translatedFormat($mapLocationDateFormat) }}">
            </div>
        </div>

        <div class="select-box d-flex py-2 px-lg-2 px-md-2 px-0 border-right-grey border-right-grey-sm-0">
            <p class="mb-0 pr-2 f-14 text-dark-grey d-flex align-items-center">@lang('app.employee')</p>
            <div class="select-status d-flex align-self-center">
                <select class="form-control select-picker" name="user_id" id="user_id" data-live-search="true" data-size="8">
                    <option value="all">@lang('app.all')</option>
                    @foreach ($employees as $item)
                        <x-user-option :user="$item" :selected="request('employee_id') == $item->id"></x-user-option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="select-box d-flex py-2 px-lg-2 px-md-2 px-0 border-right-grey border-right-grey-sm-0">
            <p class="mb-0 pr-2 f-14 text-dark-grey d-flex align-items-center">@lang('app.department')</p>
            <div class="select-status d-flex align-self-center">
                <select class="form-control select-picker" name="department" id="department" data-live-search="true"
                    data-size="8">
                    <option value="all">@lang('app.all')</option>
                    @foreach ($departments as $department)
                        <option value="{{ $department->id }}">{{ $department->team_name }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="select-box d-flex py-2 px-lg-2 px-md-2 px-0 border-right-grey border-right-grey-sm-0">
            <p class="mb-0 pr-2 f-14 text-dark-grey d-flex align-items-center">@lang('modules.attendance.late')</p>
            <div class="select-status d-flex align-self-center">
                <select class="form-control select-picker" name="late" id="late">
                    <option value="all">@lang('app.all')</option>
                    <option @if (request('late') == 'yes')
                        selected
                        @endif value="yes">@lang('app.yes')</option>
                    <option value="no">@lang('app.no')</option>
                </select>
            </div>
        </div>


        <!-- RESET START -->
        <div class="select-box d-flex py-1 px-lg-2 px-md-2 px-0">
            <x-forms.button-secondary class="btn-xs d-none" id="reset-filters" icon="times-circle">
                @lang('app.clearFilters')
            </x-forms.button-secondary>
        </div>
        <!-- RESET END -->

    </x-filters.filter-box>

@endsection

@section('content')
    <!-- CONTENT WRAPPER START -->
    <div class="content-wrapper px-4">

        <div class="d-flex justify-content-end">

            <div class="btn-group" role="group">
                <a href="{{ route('attendances.index') }}" class="btn btn-secondary f-14" data-toggle="tooltip"
                    data-original-title="@lang('app.summary')"><i class="side-icon bi bi-list-ul"></i></a>

                <a href="{{ route('attendances.by_member') }}" class="btn btn-secondary f-14" data-toggle="tooltip"
                    data-original-title="@lang('modules.attendance.attendanceByMember')"><i
                        class="side-icon bi bi-person"></i></a>

                <a href="{{ route('attendances.by_hour') }}" class="btn btn-secondary f-14" data-toggle="tooltip"
                    data-original-title="@lang('modules.attendance.attendanceByHour')"><i class="fa fa-clock"></i></a>

                @if ($attSetMap && $attSetMap->save_current_location)
                    <a href="{{ route('attendances.by_map_location') }}" class="btn btn-secondary f-14 btn-active"
                        data-toggle="tooltip" data-original-title="@lang('modules.attendance.attendanceByLocation')"><i
                            class="fa fa-map-marked-alt"></i></a>
                @endif

            </div>
        </div>

        <!-- Task Box Start -->
        <x-cards.data class="mt-3">

            <div class="row">
                <div class="col-sm-12 my-2"><h4><i
                    class="fa fa-map-marked-alt"></i> @lang('modules.attendance.attendanceByLocation')</h4></div>
                <div class="col-md-12" id="attendance-data"></div>
            </div>
        </x-cards.data>
        <!-- Task Box End -->
    </div>
    <!-- CONTENT WRAPPER END -->

@endsection

@push('scripts')

    <script>
        /**
         * jQuery .html() does not run <script> tags from AJAX HTML; map init must be executed explicitly.
         */
        function attendanceMapSetContent(html) {
            var el = document.getElementById('attendance-data');
            if (!el) {
                return;
            }
            el.innerHTML = html;
            var scripts = el.querySelectorAll('script');
            scripts.forEach(function (oldScript) {
                var s = document.createElement('script');
                s.type = oldScript.type || 'text/javascript';
                if (oldScript.src) {
                    s.src = oldScript.src;
                    s.async = oldScript.async;
                } else {
                    s.text = oldScript.textContent || oldScript.innerHTML || '';
                }
                oldScript.parentNode.replaceChild(s, oldScript);
            });
        }

        function showTable(loading = true) {
            var attendance_date = $('#attendance_date').val();
            var userId = $('#user_id').val();
            var department = $('#department').val();
            var late = $('#late').val();
            var url = "{{ route('attendances.by_map_location') }}";
            var token = "{{ csrf_token() }}";

            $.easyAjax({
                data: {
                    '_token': token,
                    attendance_date: attendance_date,
                    department: department,
                    late: late,
                    userId: userId
                },
                url: url,
                blockUI: loading,
                container: '.content-wrapper',
                success: function (response) {
                    attendanceMapSetContent(response.data);
                }
            });
        }

        function attendanceMapBootstrap() {
            @if ($googleMapKey !== '')
            if (typeof google !== 'undefined' && google.maps) {
                showTable(false);
            }
            @else
            showTable(false);
            @endif
        }
    </script>
    @if ($googleMapKey !== '')
    <script src="https://maps.googleapis.com/maps/api/js?key={{ rawurlencode($googleMapKey) }}&callback=attendanceMapBootstrap"
        async defer>
    </script>
    @endif
    <script>
        $('#user_id, #department, #late').on('change', function() {
            if ($('#user_id').val() != "all") {
                $('#reset-filters').removeClass('d-none');
                showTable();
            } else if ($('#department').val() != "all") {
                $('#reset-filters').removeClass('d-none');
                showTable();
            } else if ($('#late').val() != "all") {
                $('#reset-filters').removeClass('d-none');
                showTable();
            } else {
                $('#reset-filters').addClass('d-none');
                showTable();
            }
        });

        $('#reset-filters').click(function() {
            var form = document.getElementById('filter-form');
            if (form) {
                form.reset();
            }
            $('.filter-box .select-picker').selectpicker("refresh");
            $('#reset-filters').addClass('d-none');
            showTable();
        });

        $('#attendance-data').on('click', '.view-attendance', function() {
            var attendanceID = $(this).data('attendance-id');
            var url = "{{ route('attendances.show', ':attendanceID') }}";
            url = url.replace(':attendanceID', attendanceID);

            $(MODAL_XL + ' ' + MODAL_HEADING).html('...');
            $.ajaxModal(MODAL_XL, url);
        });

        const dp1 = datepicker('#attendance_date', {
            position: 'bl',
            onSelect: (instance, date) => {
                showTable();
                if (typeof dp2 !== 'undefined' && dp2 && typeof dp2.setMin === 'function') {
                    dp2.setMin(date);
                }
            },
            ...datepickerConfig
        });

        @if ($googleMapKey === '')
        $(function () {
            attendanceMapBootstrap();
        });
        @endif
    </script>

@endpush
