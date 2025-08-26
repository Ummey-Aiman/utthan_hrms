@extends('layout.admin')
@section('content')
@section('css')
<link href="{{ url('') }}/datatable/dataTables.bootstrap5.min.css" rel="stylesheet">
<link href="{{ url('') }}/datatable/buttons.bootstrap5.min.css" rel="stylesheet">
@endsection

@section('js')
<script src="{{ url('') }}/datatable/jquery-3.7.1.min.js"></script>
<script src="{{ url('') }}/datatable/jquery.dataTables.min.js"></script>
<script src="{{ url('') }}/datatable/dataTables.bootstrap5.min.js"></script>
<script src="{{ url('') }}/datatable/dataTables.buttons.min.js"></script>
<script src="{{ url('') }}/datatable/buttons.bootstrap5.min.js"></script>
<script src="{{ url('') }}/datatable/jszip.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/pdfmake.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/vfs_fonts.js"></script>
<script src="{{ url('') }}/datatable/buttons.html5.min.js"></script>
<script src="{{ url('') }}/datatable/buttons.print.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
    $(document).ready(function () {
        let table = $('#datatable').DataTable({
            processing: true,
            serverSide: true,
            ajax: "{{ route('leave_applications.data') }}",
            responsive: true,
            dom: 'Bfrtip',
            buttons: [
                { extend: 'copy', className: 'btn btn-primary' },
                { extend: 'csv', className: 'btn btn-success' },
                { extend: 'excel', className: 'btn btn-info' },
                { extend: 'pdf', className: 'btn btn-danger' }
            ],
            columns: [
                { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false },
                { data: 'employee_id', name: 'employee_id' },
                { data: 'leave_type_id', name: 'leave_type_id' },
                { data: 'start_date', name: 'start_date' },
                { data: 'end_date', name: 'end_date' },
                { data: 'days_requested', name: 'days_requested' },
                { data: 'reason', name: 'reason' },
                // { data: 'status', name: 'status' },
                { data: 'status_badge', name: 'status', orderable: false, searchable: false },
                { data: 'action', name: 'action', orderable: false, searchable: false }
            ]
        });
        
        function calculateDaysAndValidate(modalId) {
            let startDate = $(`#${modalId} [name="start_date"]`).val();
            let endDate = $(`#${modalId} [name="end_date"]`).val();
            let leaveTypeId = $(`#${modalId} [name="leave_type_id"]`).val();
        
            if (startDate && endDate && leaveTypeId) {
                // Fetch leave type details from the backend to apply the rule
                $.ajax({
                    url: 'leave-type-details/' + leaveTypeId,
                    type: 'GET',
                    success: function(leaveType) {
                        let isSandwichRuleApplicable = leaveType.sandwich_rule_applicable == 0;
                        let start = new Date(startDate);
                        let end = new Date(endDate);
                        let diffDays = 0;
        
                        if (isSandwichRuleApplicable) {
                            let tempDate = new Date(start);
                            
                            while (tempDate <= end) {
                                let dayOfWeek = tempDate.getDay();
                                let dayOfMonth = tempDate.getDate();
                                let weekOfMonth = Math.floor((dayOfMonth - 1) / 7) + 1;
        
                                if (dayOfWeek !== 0 && !(dayOfWeek === 6 && (weekOfMonth === 2 || weekOfMonth === 4))) {
                                    diffDays++;
                                }
                                tempDate.setDate(tempDate.getDate() + 1);
                            }
        
                            let beforeDate = new Date(start);
                            beforeDate.setDate(beforeDate.getDate() - 1);
                            while (true) {
                                let dayOfWeek = beforeDate.getDay();
                                let dayOfMonth = beforeDate.getDate();
                                let weekOfMonth = Math.floor((dayOfMonth - 1) / 7) + 1;
                                
                                if (dayOfWeek === 0 || (dayOfWeek === 6 && (weekOfMonth === 2 || weekOfMonth === 4))) {
                                    diffDays++;
                                    beforeDate.setDate(beforeDate.getDate() - 1);
                                } else {
                                    break;
                                }
                            }
        
                            let afterDate = new Date(end);
                            afterDate.setDate(afterDate.getDate() + 1);
                            while (true) {
                                let dayOfWeek = afterDate.getDay();
                                let dayOfMonth = afterDate.getDate();
                                let weekOfMonth = Math.floor((dayOfMonth - 1) / 7) + 1;
        
                                if (dayOfWeek === 0 || (dayOfWeek === 6 && (weekOfMonth === 2 || weekOfMonth === 4))) {
                                    diffDays++;
                                    afterDate.setDate(afterDate.getDate() + 1);
                                } else {
                                    break;
                                }
                            }
                            
                        } else {
                            let diffTime = Math.abs(end - start);
                            diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24)) + 1;
                        }
        
                        $(`#${modalId} [name="days_requested"]`).val(diffDays);
                    },
                    error: function() {
                        Swal.fire('Error', 'Could not fetch leave type details. Please try again.', 'error');
                    }
                });
            } else {
                $(`#${modalId} [name="days_requested"]`).val('');
            }
        }
        
        // Event listeners for "Add" modal
        $('#addApplication [name="start_date"], #addApplication [name="end_date"], #addApplication [name="leave_type_id"]').change(function() {
            calculateDaysAndValidate('addApplication');
        });
        
        // Event listeners for "Edit" modal
        $('#editApplication [name="start_date"], #editApplication [name="end_date"], #editApplication [name="leave_type_id"]').change(function() {
            calculateDaysAndValidate('editApplication');
        });

        // Add Leave Application
        $('#addApplicationForm').submit(function(e) {
            e.preventDefault();
            let form = $(this);
            let formData = new FormData(this);
            
            $.ajax({
                url: "{{ route('leave_applications.storedata') }}",
                type: "POST",
                data: formData,
                processData: false,
                contentType: false,
                success: function(response) {
                    Swal.fire('Success', response.message, 'success');
                    $('#addApplication').modal('hide');
                    form[0].reset();
                    table.ajax.reload();
                    $('.error-text').text('');
                },
                error: function(xhr) {
                    let errors = xhr.responseJSON.errors;
                    $('.error-text').text('');
                    if (errors) {
                        $.each(errors, function(field, messages) {
                            $('.' + field + '_error').text(messages[0]);
                        });
                    } else if (xhr.responseJSON.message) {
                        Swal.fire('Error', xhr.responseJSON.message, 'error');
                    }
                }
            });
        });
        
        // Edit Button Click
        $(document).on('click', '.edit-btn', function() {
            let id = $(this).data('id');
            
            $.ajax({
                url: "{{ url('leaves/leave_applications') }}/" + id + "/edit",
                type: "GET",
                success: function(response) {
                    $('#editApplicationForm #application_id').val(response.id);
                    $('#editApplicationForm #edit_employee_id').val(response.employee_id);
                    $('#editApplicationForm #edit_leave_type_id').val(response.leave_type_id);
                    $('#editApplicationForm #edit_start_date').val(response.start_date);
                    $('#editApplicationForm #edit_end_date').val(response.end_date);
                    $('#editApplicationForm #edit_days_requested').val(response.days_requested);
                    $('#editApplicationForm #edit_reason').val(response.reason);
                    $('#editApplicationForm #edit_status').val(response.status);
                    $('#editApplication').modal('show');
                }
            });
        });
        
        // Update Leave Application
        $('#editApplicationForm').submit(function(e) {
            e.preventDefault();
            let form = $(this);
            let id = $('#application_id').val();
            let formData = new FormData(this);
            formData.append('_method', 'POST'); // Since your route is POST
            
            $.ajax({
                url: "{{ url('leaves/leave_applications') }}/" + id,
                type: "POST",
                data: formData,
                processData: false,
                contentType: false,
                success: function(response) {
                    Swal.fire('Success', response.message, 'success');
                    $('#editApplication').modal('hide');
                    table.ajax.reload();
                    $('.error-text').text('');
                },
                error: function(xhr) {
                    let errors = xhr.responseJSON.errors;
                    $('.error-text').text('');
                    if (errors) {
                        $.each(errors, function(field, messages) {
                            $('.edit_' + field + '_error').text(messages[0]);
                        });
                    } else if (xhr.responseJSON.message) {
                        Swal.fire('Error', xhr.responseJSON.message, 'error');
                    }
                }
            });
        });

        // Delete Leave Application
        $(document).on('click', '.delete-btn', function() {
            let id = $(this).data('id');
            Swal.fire({
                title: 'Are you sure?',
                text: "You want to delete this application.",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Yes, delete it!'
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        url: "{{ url('/leaves/leave_applications') }}/" + id,
                        type: "DELETE",
                        data: {
                            _token: "{{ csrf_token() }}"
                        },
                        success: function(response) {
                            Swal.fire('Deleted!', response.message, 'success');
                            table.ajax.reload();
                        },
                        error: function(xhr) {
                            Swal.fire('Error!', 'Something went wrong.', 'error');
                        }
                    });
                }
            });
        });
    });
</script>

@endsection

<div class="page-wrapper">
    <div class="content">
        <div class="d-md-flex d-block align-items-center justify-content-between page-breadcrumb mb-3">
            <div class="my-auto mb-2">
                <h2 class="mb-1">Leave Applications</h2>
                <nav>
                    <ol class="breadcrumb mb-0">
                        <li class="breadcrumb-item active" aria-current="page">Leave Application List</li>
                    </ol>
                </nav>
            </div>
            <div class="d-flex my-xl-auto right-content align-items-center flex-wrap ">
                @php
                    $userId = Auth::guard('employee')->id();
                    $employee = \App\Models\Employees::find($userId);
                @endphp
                
                <div class="mb-2 d-flex gap-2">
                    {{-- ✅ Sirf designation = 6 wale ko dikhाना --}}
                    @if($employee && $employee->designation == 6)
                        <a href="{{ url('leaves/leave_application_request') }}" 
                           class="btn btn-primary d-flex align-items-center">
                            Leave Application Request
                        </a>
                    @endif
                
                    <a href="#" data-bs-toggle="modal" data-bs-target="#addApplication" 
                       class="btn btn-primary d-flex align-items-center">
                        <i class="ti ti-circle-plus me-2"></i>Add Leave Application
                    </a>
                </div>
            </div>
        </div>
        
        <div class="card">
            <div class="card-body p-0">
                <div class="custom-datatable-filter table-responsive">
                    <table class="table datatable table-responsive w-100 table-hover" id="datatable">
                        <thead class="thead-light">
                            <tr>
                                <th>S/N</th>
                                <th>Employee Name</th>
                                <th>Leave Type</th>
                                <th>Start Date</th>
                                <th>End Date</th>
                                <th>Days Requested</th>
                                <th>Reason</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Add Leave Application Modal --}}
<div class="modal fade" id="addApplication">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title">Add Leave Application</h4>
                <button type="button" class="btn-close custom-btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="addApplicationForm">
                @csrf
                <div class="modal-body pb-0">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Employee</label>
                            <input type="hidden" name="employee_id" value="{{ $employees->first()->id }}">
                            <select class="form-control" name="employee_id" disabled>
                                @foreach($employees as $employee)
                                <option value="{{ $employee->id }}">{{ $employee->first_name }}</option>
                                @endforeach
                            </select>
                            <span class="text-danger error-text employee_id_error"></span>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Leave Type</label>
                            <select class="form-control" name="leave_type_id">
                                <option value="">-- Select Leave Type --</option>
                                @foreach($leaveTypes as $leaveType)
                                <option value="{{ $leaveType->id }}">{{ $leaveType->leave_name }}</option>
                                @endforeach
                            </select>
                            <span class="text-danger error-text leave_type_id_error"></span>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Start Date</label>
                            <input type="date" name="start_date" class="form-control" autocomplete="off">
                            <span class="text-danger error-text start_date_error"></span>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">End Date</label>
                            <input type="date" name="end_date" class="form-control" autocomplete="off">
                            <span class="text-danger error-text end_date_error"></span>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Days Requested</label>
                            <input type="number" name="days_requested" class="form-control" autocomplete="off" readonly>
                            <span class="text-danger error-text days_requested_error"></span>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Reason</label>
                            <textarea name="reason" class="form-control"></textarea>
                            <span class="text-danger error-text reason_error"></span>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-light border" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" id="saveApplicationBtn" class="btn btn-primary">Save</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Edit Leave Application Modal --}}
<div class="modal fade" id="editApplication">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title">Edit Leave Application</h4>
                <button type="button" class="btn-close custom-btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="editApplicationForm">
                @csrf
                @method('POST')
                <input type="hidden" name="id" id="application_id">
                <div class="modal-body pb-0">
                    <div class="row">
                        <div class="col-md-6 mb-3">
    <label class="form-label">Employee</label>
    <select class="form-control" name="employee_id" id="edit_employee_id" readonly>
        @foreach($employees as $employee)
        <option value="{{ $employee->id }}">{{ $employee->first_name }}</option>
        @endforeach
    </select>
    <span class="text-danger error-text edit_employee_id_error"></span>
</div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Leave Type</label>
                            <select class="form-control" name="leave_type_id" id="edit_leave_type_id">
                                <option value="">-- Select Leave Type --</option>
                                @foreach($leaveTypes as $leaveType)
                                <option value="{{ $leaveType->id }}">{{ $leaveType->leave_name }}</option>
                                @endforeach
                            </select>
                            <span class="text-danger error-text edit_leave_type_id_error"></span>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Start Date</label>
                            <input type="date" name="start_date" id="edit_start_date" class="form-control" autocomplete="off">
                            <span class="text-danger error-text edit_start_date_error"></span>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">End Date</label>
                            <input type="date" name="end_date" id="edit_end_date" class="form-control" autocomplete="off">
                            <span class="text-danger error-text edit_end_date_error"></span>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Days Requested</label>
                            <input type="number" name="days_requested" id="edit_days_requested" class="form-control" autocomplete="off" readonly>
                            <span class="text-danger error-text edit_days_requested_error"></span>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Reason</label>
                            <textarea name="reason" id="edit_reason" class="form-control"></textarea>
                            <span class="text-danger error-text edit_reason_error"></span>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Status</label>
                            <select name="status" id="edit_status" class="form-control">
                                <option value="Pending">Pending</option>
                                <!--<option value="Approved">Approved</option>-->
                                <!--<option value="Rejected">Rejected</option>-->
                            </select>
                            <span class="text-danger error-text edit_status_error"></span>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-light border" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" id="updateApplicationBtn" class="btn btn-primary">Update</button>
                </div>
            </form>
        </div>
    </div>
</div>

@endsection