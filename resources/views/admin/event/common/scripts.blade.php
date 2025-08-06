<script>

    $(document).ready(function () {



        $("#employee_id").select2({
            placeholder: "{{__('index.select_employee')}}"
        });
        $("#department_id").select2({
            placeholder: "{{ __('index.select_department') }}"
        });


        $.ajaxSetup({
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            }
        });

        $("#withEventNotification").on('click', function (event) {

            $("#eventNotification").value = 1;
        });



        $('.delete').click(function (event) {
            event.preventDefault();
            let href = $(this).data('href');
            Swal.fire({
                title: `{{__('index.delete_event_confirmation')}}`,
                showDenyButton: true,
                confirmButtonText: `{{__('index.yes')}}`,
                denyButtonText: `{{__('index.no')}}`,
                padding:'10px 50px 10px 50px',
                allowOutsideClick: false
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = href;
                }
            })
        })

        $('.removeImage').click(function (event){
            event.preventDefault();
            let href = $(this).data('href');
            Swal.fire({
                title: `{{ __('index.image_delete_confirmation') }}`,
                showDenyButton: true,
                confirmButtonText: `{{__('index.yes')}}`,
                denyButtonText: `{{__('index.no')}}`,
                padding:'10px 50px 10px 50px',
                allowOutsideClick: false
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = href;
                }
            })
        });

        $('.nepali_date').nepaliDatePicker({
            language: "english",
            dateFormat: "MM/DD/YYYY",
            ndpYear: true,
            ndpMonth: true,
            ndpYearCount: 20,
            readOnlyInput: true,
            disableAfter: "2089-12-30",
        });

    });
    document.addEventListener('DOMContentLoaded', function() {
        // Department checkbox logic
        const departmentCheckbox = document.getElementById('department_checkbox');
        $(departmentCheckbox).on('change', function() {
            if (this.checked) {
                $('#department').select2('destroy').find('option').prop('selected', 'selected').end().select2();
            } else {
                $('#department').select2('destroy').find('option').prop('selected', false).end().select2();
            }
        });

        // Employee checkbox logic
        const employeeCheckbox = document.getElementById('employee_checkbox');
        $(employeeCheckbox).on('change', function() {
            if (this.checked) {
                $('#employee').select2('destroy').find('option').prop('selected', 'selected').end().select2();
            } else {
                $('#employee').select2('destroy').find('option').prop('selected', false).end().select2();
            }
        });
    });



    $(document).ready(function () {
        const isAdmin = {{ auth('admin')->check() ? 'true' : 'false' }};
        const defaultBranchId = {{ auth()->user()->branch_id ?? 'null' }};
        const branchId = "{{ $filterParameters['branch_id'] ?? null }}";

        const filterDepartmentIds = Array.isArray(JSON.parse('{!! json_encode($filterParameters['department_id'] ?? []) !!}'))
            ? JSON.parse('{!! json_encode($filterParameters['department_id'] ?? []) !!}').map(String)
            : [String(JSON.parse('{!! json_encode($filterParameters['department_id'] ?? []) !!}'))].filter(Boolean);
        const filterEmployeeIds = Array.isArray(JSON.parse('{!! json_encode($filterParameters['employee_id'] ?? []) !!}'))
            ? JSON.parse('{!! json_encode($filterParameters['employee_id'] ?? []) !!}').map(String)
            : [String(JSON.parse('{!! json_encode($filterParameters['employee_id'] ?? []) !!}'))].filter(Boolean);

        const formDepartmentIds = {!! isset($departmentIds) ? json_encode($departmentIds) : '[]' !!}.map(String);
        const formEmployeeIds = {!! isset($userIds) ? json_encode($userIds) : '[]' !!}.map(String);

        const isFilterContext = {{ isset($filterParameters) && !isset($trainingDetail) ? 'true' : 'false' }};
        const departmentIds = isFilterContext && filterDepartmentIds.length > 0 ? filterDepartmentIds : formDepartmentIds;
        let employeeIds = isFilterContext && filterEmployeeIds.length > 0 ? filterEmployeeIds : formEmployeeIds;

        const preloadDepartments = async (selectedBranchId) => {
            if (!selectedBranchId) {
                return;
            }

            try {
                const response = await $.ajax({
                    type: 'GET',
                    url: `{{ url('admin/departments/get-All-Departments') }}/${selectedBranchId}`,
                });

                $('#department_id').empty();
                if (!response || !response.data || response.data.length === 0) {
                    $('#department_id').append('<option disabled>{{ __("index.no_departments_found") }}</option>');
                    return;
                }

                response.data.forEach(data => {
                    const isSelected = departmentIds.includes(String(data.id));
                    $('#department_id').append(`
                    <option value="${data.id}" ${isSelected ? "selected" : ""}>
                        ${data.dept_name}
                    </option>
                `);
                });
            } catch (error) {

                $('#department_id').empty().append('<option disabled>{{ __("index.error_loading_departments") }}</option>');
            }
        };


        const preloadEmployees = async () => {
            const selectedDepartments = $('#department_id').val() || [];


            if (selectedDepartments.length === 0) {
                $('#employee_id').empty().append('<option disabled>{{ __("index.no_employees_found") }}</option>');
                return;
            }

            try {
                const response = await fetch('{{ route('admin.employees.fetchByDepartment') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    },
                    body: JSON.stringify({ department_ids: selectedDepartments }),
                });
                if (!response.ok) {
                    throw new Error(`HTTP error! status: ${response.status}`);
                }
                const data = await response.json();
                console.log('Employees data:', data);

                $('#employee_id').empty();
                if (!data || data.length === 0) {
                    $('#employee_id').append('<option disabled>{{ __("index.no_employees_found") }}</option>');
                    return;
                }

                const previouslySelectedEmployees = $('#employee_id').val() || [];
                data.forEach(employee => {
                    const isSelected = employeeIds.includes(String(employee.id)) ||
                        previouslySelectedEmployees.includes(employee.id.toString());
                    $('#employee_id').append(`
                    <option value="${employee.id}" ${isSelected ? "selected" : ""}>
                        ${employee.name}
                    </option>
                `);
                });
            } catch (error) {

                $('#employee_id').empty().append('<option disabled>{{ __("index.error_loading_employees") }}</option>');
            }
        };

        const initializeDropdowns = async () => {
            let selectedBranchId;

            if (isAdmin) {
                selectedBranchId = $('#branch_id').val() || branchId || defaultBranchId;

                $('#branch_id').on('change', async () => {
                    const newBranchId = $('#branch_id').val();
                    await preloadDepartments(newBranchId);
                    await preloadEmployees();
                });
            } else {
                selectedBranchId = defaultBranchId;

            }

            if (selectedBranchId) {
                await preloadDepartments(selectedBranchId);
                await preloadEmployees();
            }

            $('#department_id').on('change', preloadEmployees);
        };

        // Initialize everything
        initializeDropdowns();
    });
</script>
