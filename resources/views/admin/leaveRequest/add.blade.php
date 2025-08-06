@extends('layouts.master')

@section('title',__('index.leave_request'))

@section('action',__('index.create'))

@section('main-content')
    <section class="content">

        @include('admin.section.flash_message')

        @include('admin.leaveRequest.common.breadcrumb')
        <div class="row">
{{--            <div class="col-lg-2">--}}
{{--                @include('admin.leaveRequest.common.leave_menu')--}}
{{--            </div>--}}
{{--            <div class="col-lg-10">--}}
                <div class="card">
                    <div class="card-body pb-0">
                        <form class="forms-sample"
                              action="{{route('admin.leave-request.save')}}" method="post">
                            @csrf

                            <div class="row">
                                @if(!isset(auth()->user()->branch_id))
                                <div class="col-lg-4 col-md-6 mb-4">
                                    <label for="branch_id" class="form-label">{{ __('index.branch') }} <span style="color: red">*</span></label>
                                    <select class="form-select" id="branch_id" name="branch_id" required>
                                        <option selected disabled>{{ __('index.select_branch') }}
                                        </option>
                                        @if(isset($companyDetail))
                                            @foreach($companyDetail->branches()->get() as $key => $branch)
                                                <option value="{{$branch->id}}">
                                                    {{ucfirst($branch->name)}}</option>
                                            @endforeach
                                        @endif
                                    </select>
                                </div>
                                @endif
                                <!-- Departments Field -->
                                <div class="col-lg-4 col-md-6 mb-4">
                                    <label for="department_id" class="form-label">{{ __('index.department') }} <span style="color: red">*</span></label>
                                    <select class="form-select" id="department_id" name="department_id" required>
                                        <option selected disabled>{{ __('index.select_department') }}</option>

                                    </select>
                                </div>
                                <div class="col-lg-4 col-md-6 mb-4">
                                    <label for="requestedBy" class="form-label">{{ __('index.requested_for') }}<span style="color: red">*</span></label>
                                    <select class="form-select" id="requestedBy" name="requested_by" required>
                                        <option selected disabled>{{ __('index.select_employee') }}</option>

                                    </select>
                                </div>
                                <div class="col-lg-4 col-md-6 mb-4">
                                    <label for="leaveType" class="form-label">{{ __('index.leave_type') }}<span style="color: red">*</span></label>
                                    <select class="form-select" id="leaveType" name="leave_type_id" required>
                                        <option selected disabled>{{ __('index.select_leave_type') }} </option>

                                    </select>
                                </div>

                                <div class="col-lg-4 col-md-6 mb-4">
                                    <label for="leave_from" class="form-label">{{ __('index.from_date') }}<span style="color: red">*</span></label>
                                    @if($bsEnabled)
                                        <input type="text" class="form-control leave_from" id="leave_from" value="{{old('leave_from')}}" name="leave_from" autocomplete="off">
                                    @else
                                        <input class="form-control" type="date" name="leave_from" value="{{old('leave_from')}}" required  />
                                    @endif
                                </div>
                                <div class="col-lg-4 col-md-6 mb-4">
                                    <label for="leave_to" class="form-label">{{ __('index.to_date') }}<span style="color: red">*</span></label>
                                    @if($bsEnabled)
                                        <input type="text" class="form-control leave_to" id="leave_to" value="{{old('leave_to')}}" name="leave_to" autocomplete="off">
                                    @else
                                        <input class="form-control" type="date" name="leave_to" value="{{old('leave_to')}}" required  />

                                    @endif
                                </div>

                                <div class="col-lg-4 mb-4">
                                    <label for="note" class="form-label">{{ __('index.reason') }}<span style="color: red">*</span></label>
                                    <textarea class="form-control" name="reasons" rows="6" >{{  old('reasons') }}</textarea>
                                </div>

                                <div class="col-lg-12 mb-4 text-start">
                                    <button type="submit" class="btn btn-primary">
                                        {{ __('index.submit') }}
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
{{--            </div>--}}
        </div>

    </section>
@endsection

@section('scripts')
    <script>
        $('document').ready(function(){

            $('#earlyExit').change(function() {
                let selected = $('#earlyExit option:selected').val();
                let leaveTypeId = "{{ old('leave_type_id') }}";
                $('#leaveType').empty();
                if (selected) {
                    $('.inputLeaveType').removeClass('d-none');
                    if (selected === '1') {
                        $('.leaveTime').removeClass('d-none');
                    } else {
                        $('.leaveTime').addClass('d-none');
                    }
                    $.ajax({
                        type: 'GET',
                        url: "{{ url('admin/leaves/get-leave-types')}}" + '/' + selected,
                    }).done(function(response) {
                        let leaveTypeData = response.data;
                        if(!leaveTypeId){
                            $('#leaveType').append('<option value=""  selected >Select Leave Type </option>')
                        }
                        for (const leaveId in leaveTypeData) {
                            const leaveTypeName = leaveTypeData[leaveId];
                            $('#leaveType').append('<option ' + ((leaveTypeId == leaveId) ? "selected" : '' ) +' value="'+leaveId+'" >'+leaveTypeName+'</option>')
                        }
                    });
                }
            }).trigger('change');


            $('.leave_from').nepaliDatePicker({
                language: "english",
                dateFormat: "YYYY-MM-DD",
                ndpYear: true,
                ndpMonth: true,
                ndpYearCount: 20,
                readOnlyInput: true,
                disableAfter: "2089-12-30",
            });
            $('.leave_to').nepaliDatePicker({
                language: "english",
                dateFormat: "YYYY-MM-DD",
                ndpYear: true,
                ndpMonth: true,
                ndpYearCount: 50,
                readOnlyInput: true,
                disableAfter: "2089-12-30",
            });
        });

        $(document).ready(function () {

            $("#department_id").select2({});
            $("#branch_id").select2({});
            $("#requestedBy").select2({});
            $("#leaveType").select2({});


            const loadLeaveTypeAndDepartments = async () => {
                const isAdmin = {{ auth('admin')->check() ? 'true' : 'false' }};
                const defaultBranchId = {{ auth()->user()->branch_id ?? 'null' }};
                const selectedBranchId = isAdmin ? $('#branch_id').val() : defaultBranchId;

                if (!selectedBranchId) return;

                try {
                    const response = await $.ajax({
                        type: 'GET',
                        url: `{{ url('admin/get-branch-leave-data') }}/${selectedBranchId}`,
                    });

                    // Clear existing options
                    $('#leaveType').empty();
                    $('#department_id').empty();

                    $('#leaveType').append('<option selected disabled>{{ __("index.select_leave_type") }}</option>');
                    if (response.types && response.types.length > 0) {
                        response.types.forEach(type => {
                            $('#leaveType').append(
                                `<option value="${type.id}" >${type.name}</option>`
                            );
                        });
                    } else {
                        $('#leaveType').append('<option disabled>{{ __("index.leave_type_not_found") }}</option>');
                    }

                    $('#department_id').append('<option selected disabled>{{ __("index.select_department") }}</option>');
                    // Populate project leaders (multi-select)
                    if (response.departments && response.departments.length > 0) {
                        response.departments.forEach(department => {
                            $('#department_id').append(
                                `<option value="${department.id}">${department.dept_name}</option>`
                            );
                        });
                    } else {
                        $('#department_id').append('<option disabled>{{ __("index.no_department_found") }}</option>');
                    }


                } catch (error) {
                    console.error('Error loading data:', error);
                    $('#leaveType').append('<option disabled>{{ __("index.error_loading_leave_types") }}</option>');
                    $('#department_id').append('<option disabled>{{ __("index.error_loading_department") }}</option>');
                }
            };

            const loadEmployees = async () => {
                const selectedDepartmentId = $('#department_id').val();
                if (!selectedDepartmentId) return;

                try {
                    $('#requestedBy').empty().append('<option selected disabled>{{ __("index.select_employee") }}</option>');

                    const response = await fetch(`{{ url('admin/employees/get-all-employees') }}/${selectedDepartmentId}`, {
                        method: 'GET',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        }
                    });

                    const data = await response.json(); // Missing in original code
                    $('#requestedBy').empty();
                    $('#requestedBy').append('<option selected disabled>{{ __("index.select_employee") }}</option>');

                    if (data.data && data.data.length > 0) {
                        // Populate dropdown with employee options
                        data.data.forEach(user => {
                            $('#requestedBy').append(`<option value="${user.id}">${user.name}</option>`);
                        });
                    } else {
                        $('#requestedBy').append('<option disabled>{{ __("index.no_employees_found") }}</option>');
                    }

                } catch (error) {
                    $('#requestedBy').append('<option disabled>{{ __("index.error_loading_employees") }}</option>');
                }
            };
            // Load data when branch is selected
            const isAdmin = {{ auth('admin')->check() ? 'true' : 'false' }};
            if (isAdmin) {
                $('#branch_id').change(loadLeaveTypeAndDepartments).trigger('change');
            } else {
                loadLeaveTypeAndDepartments(); // Load directly for regular users
            }
            // Corrected selector and trigger
            $('#department_id').change(loadEmployees).trigger('change'); // Corrected selector and trigger
        });

    </script>


@endsection

