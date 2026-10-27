@extends('layouts/layoutMaster')

@section('title', 'Fullcalendar - Apps')

@section('vendor-style')
@vite([
'resources/assets/vendor/libs/fullcalendar/fullcalendar.scss',
'resources/assets/vendor/libs/flatpickr/flatpickr.scss',
'resources/assets/vendor/libs/select2/select2.scss',
'resources/assets/vendor/libs/quill/editor.scss',
'resources/assets/vendor/libs/@form-validation/form-validation.scss',
])
@endsection

@section('page-style')
@vite(['resources/assets/vendor/scss/pages/app-calendar.scss'])
@endsection

@section('vendor-script')
@vite([
'resources/assets/vendor/libs/fullcalendar/fullcalendar.js',
'resources/assets/vendor/libs/@form-validation/popular.js',
'resources/assets/vendor/libs/@form-validation/bootstrap5.js',
'resources/assets/vendor/libs/@form-validation/auto-focus.js',
'resources/assets/vendor/libs/select2/select2.js',
'resources/assets/vendor/libs/flatpickr/flatpickr.js',
'resources/assets/vendor/libs/moment/moment.js',
])
@endsection

@section('page-script')
<script>
  window.calendarTeamOptions = @json($teamMembers ?? []);
  window.calendarClientOptions = @json($clientList ?? []);
</script>
@vite([
'resources/assets/js/app-calendar-events.js',
'resources/assets/js/app-calendar.js',
])
<script>
document.addEventListener('DOMContentLoaded', function () {
  const importIcsForm = document.getElementById('importIcsForm');
  if (importIcsForm) {
    importIcsForm.addEventListener('submit', function (e) {
      e.preventDefault();
      const fileInput = document.getElementById('icsFileInput');
      if (!fileInput.files || !fileInput.files[0]) {
        alert('Please select an .ics file to upload.');
        return;
      }

      const formData = new FormData(importIcsForm);
      const btnUpload = document.getElementById('btnUploadIcs');
      const alertBox = document.getElementById('importStatusAlert');

      btnUpload.disabled = true;
      btnUpload.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span> Importing...';
      alertBox.classList.add('d-none');

      fetch("{{ route('app-calendar.import-ics') }}", {
        method: 'POST',
        headers: {
          'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
        },
        body: formData
      })
      .then(res => res.json())
      .then(res => {
        btnUpload.disabled = false;
        btnUpload.innerHTML = '<i class="icon-base ri ri-upload-2-line me-1"></i> Import Events';

        if (res.status === 'success') {
          alertBox.className = 'alert alert-success mt-3 mb-0 d-flex align-items-center';
          alertBox.innerHTML = `<i class="icon-base ri ri-checkbox-circle-line me-2"></i> <div>${res.message}</div>`;
          alertBox.classList.remove('d-none');

          setTimeout(() => {
            const modalEl = document.getElementById('importIcsModal');
            const modal = bootstrap.Modal.getInstance(modalEl);
            if (modal) modal.hide();
            importIcsForm.reset();
            alertBox.classList.add('d-none');
            window.location.reload();
          }, 1500);
        } else {
          alertBox.className = 'alert alert-danger mt-3 mb-0 d-flex align-items-center';
          alertBox.innerHTML = `<i class="icon-base ri ri-error-warning-line me-2"></i> <div>${res.message || 'Import failed.'}</div>`;
          alertBox.classList.remove('d-none');
        }
      })
      .catch(err => {
        btnUpload.disabled = false;
        btnUpload.innerHTML = '<i class="icon-base ri ri-upload-2-line me-1"></i> Import Events';
        alertBox.className = 'alert alert-danger mt-3 mb-0 d-flex align-items-center';
        alertBox.innerHTML = `<i class="icon-base ri ri-error-warning-line me-2"></i> <div>An error occurred while uploading the file.</div>`;
        alertBox.classList.remove('d-none');
      });
    });
  }
});
</script>
@endsection

@section('content')
<div class="card app-calendar-wrapper">
  <div class="row g-0">
    <!-- Calendar Sidebar -->
    <div class="col app-calendar-sidebar border-end" id="app-calendar-sidebar">
      <div class="border-bottom my-sm-0 mb-4 p-5">
        <button class="btn btn-primary btn-toggle-sidebar w-100 mb-3" data-bs-toggle="offcanvas"
          data-bs-target="#addEventSidebar" aria-controls="addEventSidebar">
          <i class="icon-base ri ri-add-line icon-16px me-1_5"></i>
          <span class="align-middle">Add Event</span>
        </button>
        <button class="btn btn-outline-primary w-100" data-bs-toggle="modal" data-bs-target="#importIcsModal">
          <i class="icon-base ri ri-upload-cloud-2-line icon-16px me-1_5"></i>
          <span class="align-middle">Import .ics File</span>
        </button>
      </div>
      <div class="px-4">
        <!-- inline calendar (flatpicker) -->
        <div class="inline-calendar"></div>

        <hr class="mb-5 mx-n4 mt-3" />
        <!-- Filter -->
        <div class="mb-4 ms-1">
          <h5>Event Filters</h5>
        </div>

        <div class="form-check form-check-secondary mb-5 ms-3">
          <input class="form-check-input select-all" type="checkbox" id="selectAll" data-value="all" checked />
          <label class="form-check-label" for="selectAll">View All</label>
        </div>

        <div class="app-calendar-events-filter text-heading">
          <div class="form-check form-check-danger mb-5 ms-3">
            <input class="form-check-input input-filter" type="checkbox" id="select-personal" data-value="personal"
              checked />
            <label class="form-check-label" for="select-personal">Personal</label>
          </div>
          <div class="form-check mb-5 ms-3">
            <input class="form-check-input input-filter" type="checkbox" id="select-business" data-value="business"
              checked />
            <label class="form-check-label" for="select-business">Business</label>
          </div>
          <div class="form-check form-check-warning mb-5 ms-3">
            <input class="form-check-input input-filter" type="checkbox" id="select-family" data-value="family"
              checked />
            <label class="form-check-label" for="select-family">Family</label>
          </div>
          <div class="form-check form-check-success mb-5 ms-3">
            <input class="form-check-input input-filter" type="checkbox" id="select-holiday" data-value="holiday"
              checked />
            <label class="form-check-label" for="select-holiday">Holiday</label>
          </div>
          <div class="form-check form-check-info mb-5 ms-3">
            <input class="form-check-input input-filter" type="checkbox" id="select-etc" data-value="etc" checked />
            <label class="form-check-label" for="select-etc">ETC</label>
          </div>
          <div class="form-check form-check-secondary ms-3">
            <input class="form-check-input input-filter" type="checkbox" id="select-marketing" data-value="marketing" checked />
            <label class="form-check-label" for="select-marketing">Marketing</label>
          </div>
        </div>
      </div>
    </div>
    <!-- /Calendar Sidebar -->

    <!-- Calendar & Modal -->
    <div class="col app-calendar-content">
      <div class="card shadow-none border-0 ">
        <div class="card-body pb-0">
          <!-- FullCalendar -->
          <div id="calendar"></div>
        </div>
      </div>
      <div class="app-overlay"></div>
      <!-- FullCalendar Offcanvas -->
      <div class="offcanvas offcanvas-end event-sidebar" tabindex="-1" id="addEventSidebar"
        aria-labelledby="addEventSidebarLabel">
        <div class="offcanvas-header border-bottom">
          <h5 class="offcanvas-title" id="addEventSidebarLabel">Add Event</h5>
          <button type="button" class="btn-close text-reset" data-bs-dismiss="offcanvas" aria-label="Close"></button>
        </div>
        <div class="offcanvas-body">
          <form class="event-form pt-0" id="eventForm" onsubmit="return false">
            <div class="form-floating form-floating-outline mb-5 form-control-validation">
              <input type="text" class="form-control" id="eventTitle" name="eventTitle" placeholder="Event Title" />
              <label for="eventTitle">Title</label>
            </div>
            <div class="form-floating form-floating-outline mb-5">
              <select class="select2 select-event-label form-select" id="eventLabel" name="eventLabel">
                <option data-label="primary" value="Business" selected>Business</option>
                <option data-label="secondary" value="Marketing">Marketing</option>
                <option data-label="danger" value="Personal">Personal</option>
                <option data-label="warning" value="Family">Family</option>
                <option data-label="success" value="Holiday">Holiday</option>
                <option data-label="info" value="ETC">ETC</option>
              </select>
              <label for="eventLabel">Label</label>
            </div>
            <div class="form-floating form-floating-outline mb-5 form-control-validation">
              <input type="text" class="form-control" id="eventStartDate" name="eventStartDate"
                placeholder="Start Date" />
              <label for="eventStartDate">Start Date</label>
            </div>
            <div class="form-floating form-floating-outline mb-5 form-control-validation">
              <input type="text" class="form-control" id="eventEndDate" name="eventEndDate" placeholder="End Date" />
              <label for="eventEndDate">End Date</label>
            </div>
            <div class="mb-5">
              <div class="form-check form-switch">
                <input type="checkbox" class="form-check-input allDay-switch" id="allDaySwitch" />
                <label class="form-check-label" for="allDaySwitch">All Day</label>
              </div>
            </div>
            <div class="form-floating form-floating-outline mb-5">
              <input type="url" class="form-control" id="eventURL" name="eventURL"
                placeholder="https://www.google.com" />
              <label for="eventURL">Event URL</label>
            </div>
            <div class="form-floating form-floating-outline mb-5 select2-primary">
              <select class="select2 select-event-guests form-select" id="eventGuests" name="eventGuests" multiple>
              </select>
              <label for="eventGuests">Add Guests</label>
            </div>

            <!-- Next Follow-up Section -->
            <div class="mb-5 p-3 rounded border border-light-subtle bg-light bg-opacity-25" id="followupSection">
              <div class="d-flex align-items-center justify-content-between">
                <label class="form-label text-heading fw-medium mb-0">
                  <i class="icon-base ri ri-calendar-check-line text-primary me-1"></i> Next Follow-up?
                </label>
                <div class="btn-group btn-group-sm" role="group" aria-label="Next Followup Options">
                  <input type="radio" class="btn-check" name="nextFollowupRadio" id="followupNo" value="no" checked autocomplete="off">
                  <label class="btn btn-outline-secondary px-3" for="followupNo">No</label>

                  <input type="radio" class="btn-check" name="nextFollowupRadio" id="followupYes" value="yes" autocomplete="off">
                  <label class="btn btn-outline-primary px-3" for="followupYes">Yes</label>
                </div>
              </div>
              <div class="form-floating form-floating-outline mt-3 d-none" id="followupDateWrapper">
                <input type="text" class="form-control" id="followupDate" name="followupDate" placeholder="Select Follow-up Date" />
                <label for="followupDate">Follow-up Date & Time</label>
                <div class="form-text text-muted mt-1 small">
                  <i class="icon-base ri ri-information-line text-primary me-1"></i> Adds both the main event and a follow-up event to the calendar.
                </div>
              </div>
            </div>

            <div class="form-floating form-floating-outline mb-5">
              <input type="text" class="form-control" id="eventLocation" name="eventLocation"
                placeholder="Enter Location" />
              <label for="eventLocation">Location</label>
            </div>
            <div class="form-floating form-floating-outline mb-5">
              <textarea class="form-control" name="eventDescription" id="eventDescription"></textarea>
              <label for="eventDescription">Description</label>
            </div>
            <div class="mb-5 d-flex justify-content-sm-between justify-content-start my-6 gap-2">
              <div class="d-flex">
                <button type="submit" id="addEventBtn" class="btn btn-primary btn-add-event me-4">Add</button>
                <button type="reset" class="btn btn-outline-secondary btn-cancel me-sm-0 me-1"
                  data-bs-dismiss="offcanvas">Cancel</button>
              </div>
              <button class="btn btn-outline-danger btn-delete-event d-none">Delete</button>
            </div>
          </form>
        </div>
      </div>
    </div>
    <!-- /Calendar & Modal -->
  </div>
</div>

<!-- Import ICS Modal -->
<div class="modal fade" id="importIcsModal" tabindex="-1" aria-labelledby="importIcsModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header border-bottom">
        <h5 class="modal-title" id="importIcsModalLabel">
          <i class="icon-base ri ri-calendar-event-line me-1 text-primary"></i> Import Google Calendar (.ics)
        </h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <form id="importIcsForm" enctype="multipart/form-data">
        @csrf
        <div class="modal-body py-4">
          <div class="mb-3">
            <label for="icsFileInput" class="form-label font-weight-medium">Upload .ics File</label>
            <input class="form-control" type="file" id="icsFileInput" name="ics_file" accept=".ics,text/calendar,text/plain" required />
            <div class="form-text mt-2 text-muted">
              Select an <code>.ics</code> file exported from Google Calendar or Apple iCal. Duplicate events will automatically be detected and skipped.
            </div>
          </div>
          <div id="importStatusAlert" class="alert alert-info d-none mt-3 mb-0" role="alert"></div>
        </div>
        <div class="modal-footer border-top">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" id="btnUploadIcs" class="btn btn-primary">
            <i class="icon-base ri ri-upload-2-line me-1"></i> Import Events
          </button>
        </div>
      </form>
    </div>
  </div>
</div>
@endsection
