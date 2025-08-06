<script src="{{asset('assets/vendors/tinymce/tinymce.min.js')}}"></script>
<script src="{{asset('assets/js/tinymce.js')}}"></script>
<script src="{{asset('assets/js/imageuploadify.min.js')}}"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/lightbox2/2.11.3/js/lightbox.min.js"></script>


<script>
    $(document).ready(function () {


        $('.errorClient').hide();

        $("#branch_id").select2({
            placeholder: "@lang('index.search_by_member')"
        });

        $("#member").select2({
            placeholder: "@lang('index.search_by_member')"
        });

        $("#projectLead").select2({
            placeholder: "@lang('index.search_by_project')"
        });

        $("#employeeAdd").select2({
            placeholder: "@lang('index.add_employee_to_project')"
        });

        $("#filter").select2({
            placeholder: "@lang('index.search_by_member')"
        });

        $("#project_name").select2({
            placeholder: "@lang('index.search_by_project')"
        });

        $("#image-uploadify").imageuploadify();

        lightbox.option({
            'resizeDuration': 200,
            'wrapAround': true
        });


        $('#client_form').on('submit', function (e) {
            e.preventDefault()
            let url = $(this).attr('action');
            let formData = new FormData(this);
            $.ajax({
                url: url,
                type: 'post',
                data: formData,
                dataType: 'json',
                contentType: false,
                processData: false,
            }).done(function (response) {
                if (response.status_code == 200) {
                    $('#email').val('');
                    $('#clientName').val('');
                    $('#contact_no').val('');
                    $('#address').val('');
                    $('#country').val('');
                    $('#avatar').val('');
                    $('#client_id').append('<option value="' + response.data.id + '" selected>' + response.data.name + '</option>');
                    setTimeout(function () {
                            $('#addslider').modal('hide');
                        }, 600
                    );
                }
            }).error(function (error) {
                let errorMessage = error.responseJSON.message;
                $('#showErrorMessageResponse').removeClass('d-none');
                $('.errorClient').show();
                $('.errorClientMessage').text(errorMessage);
                $('div.alert.alert-danger').not('.alert-important').delay(5000).slideUp(900);
            });
        });

        $('.startDate').nepaliDatePicker({
            language: "english",
            dateFormat: "YYYY-MM-DD",
            ndpYear: true,
            ndpMonth: true,
            ndpYearCount: 20,
            disableAfter: "2089-12-30",
        });

        $('.deadline').nepaliDatePicker({
            language: "english",
            dateFormat: "YYYY-MM-DD",
            ndpYear: true,
            ndpMonth: true,
            ndpYearCount: 20,
            disableAfter: "2089-12-30",
        });
    });

    document.getElementById('withProjectNotification').addEventListener('click', function (event) {

        document.getElementById('projectNotification').value = 1;
    });


    $(document).ready(function () {
        const loadClientAndUsers = async () => {
            const isAdmin = {{ auth('admin')->check() ? 'true' : 'false' }};
            const defaultBranchId = {{ auth()->user()->branch_id ?? 'null' }};
            const selectedBranchId = isAdmin ? $('#branch_id').val() : defaultBranchId;

            // Get existing values (for edit forms or old input)
            let clientId = "{{ $projectDetail->client_id ?? old('client_id') ?? '' }}";
            let leaderIds = {!! isset($projectDetail) && !empty($leaderId) ? json_encode($leaderId) : '[]' !!}; // Array of leader IDs
            let memberIds = {!! isset($projectDetail) && !empty($memberId) ? json_encode($memberId) : '[]' !!}; // Array of member IDs

            if (!selectedBranchId) return;

            try {
                const response = await $.ajax({
                    type: 'GET',
                    url: `{{ url('admin/get-branch-project-data') }}/${selectedBranchId}`,
                });

                // Clear existing options
                $('#client_id').empty();
                $('#projectLead').empty();
                $('#member').empty();

                // Populate clients
                if (!clientId) {

                    $('#client_id').append('<option value="" disabled selected>{{ __('index.select_client') }}</option>');
                }
                if (response.clients && response.clients.length > 0) {
                    response.clients.forEach(client => {
                        $('#client_id').append(
                            `<option value="${client.id}" ${client.id == clientId ? 'selected' : ''}>${client.name}</option>`
                        );
                    });
                }

                // Populate project leaders (multi-select)
                if (response.users && response.users.length > 0) {
                    response.users.forEach(user => {
                        $('#projectLead').append(
                            `<option value="${user.id}" ${leaderIds.includes(user.id) ? 'selected' : ''}>${user.name}</option>`
                        );
                    });
                }

                // Populate assigned members (multi-select)
                if (response.users && response.users.length > 0) {
                    response.users.forEach(user => {
                        $('#member').append(
                            `<option value="${user.id}" ${memberIds.includes(user.id) ? 'selected' : ''}>${user.name}</option>`
                        );
                    });
                }

            } catch (error) {
                console.error('Error loading data:', error);
                $('#client_id').append('<option disabled>{{ __("index.error_loading_clients") }}</option>');
                $('#projectLead').append('<option disabled>{{ __("index.error_loading_users") }}</option>');
                $('#member').append('<option disabled>{{ __("index.error_loading_users") }}</option>');
            }
        };

        // Load data when branch is selected
        const isAdmin = {{ auth('admin')->check() ? 'true' : 'false' }};
        if (isAdmin) {
            $('#branch_id').on('change', loadClientAndUsers);
            $('#branch_id').trigger('change');
        } else {
            loadClientAndUsers(); // Load directly for regular users
        }
    });

</script>
