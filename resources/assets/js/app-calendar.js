/**
 * App Calendar
 */

/**
 * ! If both start and end dates are same Full calendar will nullify the end date value.
 * ! Full calendar will end the event on a day before at 12:00:00AM thus, event won't extend to the end date.
 * ! We are getting events from a separate file named app-calendar-events.js. You can add or remove events from there.
 *
 **/

'use strict';

document.addEventListener('DOMContentLoaded', function () {
  const direction = isRtl ? 'rtl' : 'ltr';
  (function () {
    // DOM Elements
    const calendarEl = document.getElementById('calendar');
    const appCalendarSidebar = document.querySelector('.app-calendar-sidebar');
    const addEventSidebar = document.getElementById('addEventSidebar');
    const appOverlay = document.querySelector('.app-overlay');
    const offcanvasTitle = document.querySelector('.offcanvas-title');
    const btnToggleSidebar = document.querySelector('.btn-toggle-sidebar');
    const btnSubmit = document.getElementById('addEventBtn');
    const btnDeleteEvent = document.querySelector('.btn-delete-event');
    const btnCancel = document.querySelector('.btn-cancel');
    const eventTitle = document.getElementById('eventTitle');
    const eventStartDate = document.getElementById('eventStartDate');
    const eventEndDate = document.getElementById('eventEndDate');
    const eventUrl = document.getElementById('eventURL');
    const eventLocation = document.getElementById('eventLocation');
    const eventDescription = document.getElementById('eventDescription');
    const allDaySwitch = document.querySelector('.allDay-switch');
    const selectAll = document.querySelector('.select-all');
    const filterInputs = Array.from(document.querySelectorAll('.input-filter'));
    const inlineCalendar = document.querySelector('.inline-calendar');

    // Calendar settings
    const calendarColors = {
      Business: 'primary',
      Holiday: 'success',
      Personal: 'danger',
      Family: 'warning',
      ETC: 'info',
      Marketing: 'secondary'
    };

    // External jQuery Elements
    const eventLabel = $('#eventLabel'); // ! Using jQuery vars due to select2 jQuery dependency
    const eventGuests = $('#eventGuests'); // ! Using jQuery vars due to select2 jQuery dependency

    // Event Data
    let currentEvents = events; // Assuming events are imported from app-calendar-events.js
    let isFormValid = false;
    let eventToUpdate = null;
    let inlineCalInstance = null;

    // Next Follow-up Elements
    const followupNoRadio = document.getElementById('followupNo');
    const followupYesRadio = document.getElementById('followupYes');
    const followupDateWrapper = document.getElementById('followupDateWrapper');
    const followupDate = document.getElementById('followupDate');
    let followupPicker = null;

    if (followupDate) {
      followupPicker = followupDate.flatpickr({
        monthSelectorType: 'static',
        static: true,
        enableTime: true,
        altFormat: 'Y-m-dTH:i:S',
        onReady: function (selectedDates, dateStr, instance) {
          if (instance.isMobile) {
            instance.mobileInput.setAttribute('step', null);
          }
        }
      });
    }

    document.querySelectorAll('input[name="nextFollowupRadio"]').forEach(radio => {
      radio.addEventListener('change', function () {
        if (followupYesRadio && followupYesRadio.checked) {
          if (followupDateWrapper) followupDateWrapper.classList.remove('d-none');
          if (followupDate && !followupDate.value && eventStartDate.value) {
            const defaultFollowup = moment(eventStartDate.value).add(3, 'days').format('YYYY-MM-DD HH:mm:ss');
            if (followupPicker) {
              followupPicker.setDate(defaultFollowup, true, 'Y-m-d');
            } else {
              followupDate.value = defaultFollowup;
            }
          }
        } else {
          if (followupDateWrapper) followupDateWrapper.classList.add('d-none');
          if (followupPicker) followupPicker.clear();
          if (followupDate) followupDate.value = '';
        }
      });
    });

    // Offcanvas Instance
    const bsAddEventSidebar = new bootstrap.Offcanvas(addEventSidebar);

    //! TODO: Update Event label and guest code to JS once select removes jQuery dependency
    // Initialize Select2 with custom templates
    if (eventLabel.length) {
      function renderBadges(option) {
        if (!option.id) {
          return option.text;
        }
        var $badge =
          "<span class='badge badge-dot bg-" + $(option.element).data('label') + " me-2'> " + '</span>' + option.text;

        return $badge;
      }
      select2Focus(eventLabel);
      eventLabel.select2({
        placeholder: 'Select value',
        dropdownParent: eventLabel.parent(),
        templateResult: renderBadges,
        templateSelection: renderBadges,
        minimumResultsForSearch: -1,
        escapeMarkup: function (es) {
          return es;
        }
      });
    }

    // Render guest avatars or client initials
    if (eventGuests.length) {
      function renderGuestAvatar(option) {
        if (!option.id) return option.text;
        const avatar = $(option.element).data('avatar');
        const code = $(option.element).data('code');
        const isClient = $(option.element).data('type') === 'client';

        if (avatar && (avatar.endsWith('.png') || avatar.endsWith('.jpg'))) {
          return `
<div class='d-flex flex-wrap align-items-center'>
  <div class='avatar avatar-xs me-2'>
    <img src='${assetsPath}img/avatars/${avatar}' alt='avatar' class='rounded-circle' />
  </div>
  <span>${option.text}</span>
</div>`;
        }

        const cleanText = option.text.replace(/[^a-zA-Z]/g, '');
        const initials = cleanText.substring(0, 2).toUpperCase() || 'CL';
        const badgeBg = isClient ? 'bg-label-primary' : 'bg-label-info';

        return `
<div class='d-flex flex-wrap align-items-center justify-content-between w-100'>
  <div class='d-flex align-items-center'>
    <div class='avatar avatar-xs me-2'>
      <span class='avatar-initial rounded-circle ${badgeBg} fs-tiny fw-bold'>${initials}</span>
    </div>
    <span>${option.text}</span>
  </div>
</div>`;
      }
      select2Focus(eventGuests);
      eventGuests.select2({
        placeholder: 'Select value',
        dropdownParent: eventGuests.parent(),
        closeOnSelect: false,
        templateResult: renderGuestAvatar,
        templateSelection: renderGuestAvatar,
        escapeMarkup: function (es) {
          return es;
        }
      });
    }

    // Function to populate guests dropdown: Clients if Marketing, Team if otherwise
    function updateGuestsByLabel(labelVal, preservedValues = null) {
      if (!eventGuests.length) return;
      const currentVal = preservedValues !== null ? preservedValues : (eventGuests.val() || []);
      const labelText = document.querySelector('label[for="eventGuests"]');

      eventGuests.empty();

      if (labelVal === 'Marketing') {
        if (labelText) labelText.textContent = 'Add Client (Optional)';
        const clients = window.calendarClientOptions || [];
        clients.forEach(c => {
          const opt = new Option(c.text, c.value, false, false);
          $(opt).attr('data-type', 'client');
          if (c.code) $(opt).attr('data-code', c.code);
          if (c.phone) $(opt).attr('data-phone', c.phone);
          eventGuests.append(opt);
        });
      } else {
        if (labelText) labelText.textContent = 'Add Guests';
        const team = window.calendarTeamOptions || [];
        team.forEach(t => {
          const opt = new Option(t.text, t.value, false, false);
          $(opt).attr('data-type', 'user');
          if (t.avatar) $(opt).attr('data-avatar', t.avatar);
          eventGuests.append(opt);
        });
      }

      // Re-select preserved values if any
      if (currentVal && currentVal.length) {
        const valArr = Array.isArray(currentVal) ? currentVal : [currentVal];
        valArr.forEach(v => {
          if (v && !eventGuests.find(`option[value="${v}"]`).length) {
            const opt = new Option(v, v, true, true);
            $(opt).attr('data-type', labelVal === 'Marketing' ? 'client' : 'user');
            eventGuests.append(opt);
          }
        });
        eventGuests.val(valArr);
      }
      eventGuests.trigger('change');
    }

    // Initialize guests dropdown based on default label
    updateGuestsByLabel(eventLabel.val() || 'Business');

    eventLabel.on('change', function () {
      updateGuestsByLabel($(this).val());
    });

    // Event start (flatpicker)
    if (eventStartDate) {
      var start = eventStartDate.flatpickr({
        monthSelectorType: 'static',
        static: true,
        enableTime: true,
        altFormat: 'Y-m-dTH:i:S',
        onReady: function (selectedDates, dateStr, instance) {
          if (instance.isMobile) {
            instance.mobileInput.setAttribute('step', null);
          }
        }
      });
    }

    // Event end (flatpicker)
    if (eventEndDate) {
      var end = eventEndDate.flatpickr({
        monthSelectorType: 'static',
        static: true,
        enableTime: true,
        altFormat: 'Y-m-dTH:i:S',
        onReady: function (selectedDates, dateStr, instance) {
          if (instance.isMobile) {
            instance.mobileInput.setAttribute('step', null);
          }
        }
      });
    }

    // Inline sidebar calendar (flatpicker)
    if (inlineCalendar) {
      inlineCalInstance = inlineCalendar.flatpickr({
        monthSelectorType: 'static',
        static: true,
        inline: true
      });
    }

    // Event click function
    function eventClick(info) {
      eventToUpdate = info.event;
      if (eventToUpdate.url) {
        info.jsEvent.preventDefault();
        window.open(eventToUpdate.url, '_blank');
      }
      bsAddEventSidebar.show();
      // For update event set offcanvas title text: Update Event
      if (offcanvasTitle) {
        offcanvasTitle.innerHTML = 'Update Event';
      }
      btnSubmit.innerHTML = 'Update';
      btnSubmit.classList.add('btn-update-event');
      btnSubmit.classList.remove('btn-add-event');
      btnDeleteEvent.classList.remove('d-none');

      eventTitle.value = eventToUpdate.title;
      start.setDate(eventToUpdate.start, true, 'Y-m-d');
      eventToUpdate.allDay === true ? (allDaySwitch.checked = true) : (allDaySwitch.checked = false);
      eventToUpdate.end !== null
        ? end.setDate(eventToUpdate.end, true, 'Y-m-d')
        : end.setDate(eventToUpdate.start, true, 'Y-m-d');
      eventLabel.val(eventToUpdate.extendedProps.calendar).trigger('change');
      updateGuestsByLabel(eventToUpdate.extendedProps.calendar, eventToUpdate.extendedProps.guests || []);
      if (followupNoRadio) followupNoRadio.checked = true;
      if (followupDateWrapper) followupDateWrapper.classList.add('d-none');
      if (followupPicker) followupPicker.clear();
      if (followupDate) followupDate.value = '';
      eventToUpdate.extendedProps.location !== undefined
        ? (eventLocation.value = eventToUpdate.extendedProps.location)
        : null;
      eventToUpdate.extendedProps.description !== undefined
        ? (eventDescription.value = eventToUpdate.extendedProps.description)
        : null;
    }

    // Modify sidebar toggler
    function modifyToggler() {
      const fcSidebarToggleButton = document.querySelector('.fc-sidebarToggle-button');
      const fcPrevButton = document.querySelector('.fc-prev-button');
      const fcNextButton = document.querySelector('.fc-next-button');
      const fcHeaderToolbar = document.querySelector('.fc-header-toolbar');
      fcPrevButton.classList.add('btn', 'btn-sm', 'btn-icon', 'btn-outline-secondary', 'me-2');
      fcNextButton.classList.add('btn', 'btn-sm', 'btn-icon', 'btn-outline-secondary', 'me-4');
      fcHeaderToolbar.classList.add('row-gap-4', 'gap-2');
      fcSidebarToggleButton.classList.remove('fc-button-primary');
      fcSidebarToggleButton.classList.add('d-lg-none', 'd-inline-block', 'ps-0');
      while (fcSidebarToggleButton.firstChild) {
        fcSidebarToggleButton.firstChild.remove();
      }
      fcSidebarToggleButton.setAttribute('data-bs-toggle', 'sidebar');
      fcSidebarToggleButton.setAttribute('data-overlay', '');
      fcSidebarToggleButton.setAttribute('data-target', '#app-calendar-sidebar');
      fcSidebarToggleButton.insertAdjacentHTML(
        'beforeend',
        '<i class="icon-base ri ri-menu-line icon-24px text-body"></i>'
      );
    }

    // Filter events by calender
    function selectedCalendars() {
      let selected = [],
        filterInputChecked = [].slice.call(document.querySelectorAll('.input-filter:checked'));

      filterInputChecked.forEach(item => {
        selected.push(item.getAttribute('data-value'));
      });

      return selected;
    }

    // --------------------------------------------------------------------------------------------------
    // AJAX: fetchEvents
    // --------------------------------------------------------------------------------------------------
    function fetchEvents(info, successCallback) {
      let calendars = selectedCalendars();
      $.ajax({
        url: '/app/calendar/events',
        type: 'GET',
        data: {
          calendars: calendars.join(',')
        },
        success: function (res) {
          currentEvents = res;
          successCallback(res);
        },
        error: function (err) {
          console.error('Error fetching calendar events:', err);
        }
      });
    }

    // Init FullCalendar
    // ------------------------------------------------
    let calendar = new Calendar(calendarEl, {
      initialView: 'dayGridMonth',
      events: fetchEvents,
      plugins: [dayGridPlugin, interactionPlugin, listPlugin, timegridPlugin],
      editable: true,
      dragScroll: true,
      dayMaxEvents: 2,
      eventResizableFromStart: true,
      customButtons: {
        sidebarToggle: {
          text: 'Sidebar'
        }
      },
      headerToolbar: {
        start: 'sidebarToggle, prev,next, title',
        end: 'dayGridMonth,timeGridWeek,timeGridDay,listMonth'
      },
      direction: direction,
      initialDate: new Date(),
      navLinks: true, // can click day/week names to navigate views
      eventClassNames: function ({ event: calendarEvent }) {
        const colorName = calendarColors[calendarEvent._def.extendedProps.calendar];
        // Background Color
        return ['bg-label-' + colorName];
      },
      dateClick: function (info) {
        let date = moment(info.date).format('YYYY-MM-DD HH:mm:ss');
        resetValues();
        bsAddEventSidebar.show();

        // For new event set offcanvas title text: Add Event
        if (offcanvasTitle) {
          offcanvasTitle.innerHTML = 'Add Event';
        }
        btnSubmit.innerHTML = 'Add';
        btnSubmit.classList.remove('btn-update-event');
        btnSubmit.classList.add('btn-add-event');
        btnDeleteEvent.classList.add('d-none');
        eventStartDate.value = date;
        eventEndDate.value = date;
      },
      eventClick: function (info) {
        eventClick(info);
      },
      eventDrop: function (info) {
        let event = info.event;
        let startStr = moment(event.start).format('YYYY-MM-DD HH:mm:ss');
        let endStr = event.end ? moment(event.end).format('YYYY-MM-DD HH:mm:ss') : startStr;
        $.ajax({
          url: '/app/calendar/events/' + event.id + '/drag',
          type: 'POST',
          headers: {
            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
          },
          data: {
            start: startStr,
            end: endStr,
            allDay: event.allDay ? 1 : 0
          },
          error: function (err) {
            console.error('Error updating drag:', err);
            info.revert();
          }
        });
      },
      eventResize: function (info) {
        let event = info.event;
        let startStr = moment(event.start).format('YYYY-MM-DD HH:mm:ss');
        let endStr = event.end ? moment(event.end).format('YYYY-MM-DD HH:mm:ss') : startStr;
        $.ajax({
          url: '/app/calendar/events/' + event.id + '/drag',
          type: 'POST',
          headers: {
            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
          },
          data: {
            start: startStr,
            end: endStr,
            allDay: event.allDay ? 1 : 0
          },
          error: function (err) {
            console.error('Error updating resize:', err);
            info.revert();
          }
        });
      },
      datesSet: function () {
        modifyToggler();
      },
      viewDidMount: function () {
        modifyToggler();
      }
    });

    // Render calendar
    calendar.render();
    // Modify sidebar toggler
    modifyToggler();

    const eventForm = document.getElementById('eventForm');
    const fv = FormValidation.formValidation(eventForm, {
      fields: {
        eventTitle: {
          validators: {
            notEmpty: {
              message: 'Please enter event title '
            }
          }
        },
        eventStartDate: {
          validators: {
            notEmpty: {
              message: 'Please enter start date '
            }
          }
        },
        eventEndDate: {
          validators: {
            notEmpty: {
              message: 'Please enter end date '
            }
          }
        }
      },
      plugins: {
        trigger: new FormValidation.plugins.Trigger(),
        bootstrap5: new FormValidation.plugins.Bootstrap5({
          // Use this for enabling/changing valid/invalid class
          eleValidClass: '',
          rowSelector: function (field, ele) {
            // field is the field name & ele is the field element
            return '.form-control-validation';
          }
        }),
        submitButton: new FormValidation.plugins.SubmitButton(),
        // Submit the form when all fields are valid
        // defaultSubmit: new FormValidation.plugins.DefaultSubmit(),
        autoFocus: new FormValidation.plugins.AutoFocus()
      }
    })
      .on('core.form.valid', function () {
        // Jump to the next step when all fields in the current step are valid
        isFormValid = true;
      })
      .on('core.form.invalid', function () {
        // if fields are invalid
        isFormValid = false;
      });

    // Sidebar Toggle Btn
    if (btnToggleSidebar) {
      btnToggleSidebar.addEventListener('click', e => {
        btnCancel.classList.remove('d-none');
      });
    }

    // Add Event
    // ------------------------------------------------
    function addEvent(eventData) {
      $.ajax({
        url: '/app/calendar/events',
        type: 'POST',
        headers: {
          'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
        },
        data: eventData,
        success: function (res) {
          calendar.refetchEvents();
          bsAddEventSidebar.hide();
        },
        error: function (err) {
          console.error('Error adding event:', err);
        }
      });
    }

    // Update Event
    // ------------------------------------------------
    function updateEvent(eventData) {
      $.ajax({
        url: '/app/calendar/events/' + eventData.id,
        type: 'PUT',
        headers: {
          'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
        },
        data: eventData,
        success: function (res) {
          calendar.refetchEvents();
          bsAddEventSidebar.hide();
        },
        error: function (err) {
          console.error('Error updating event:', err);
        }
      });
    }

    // Remove Event
    // ------------------------------------------------
    function removeEvent(eventId) {
      $.ajax({
        url: '/app/calendar/events/' + eventId,
        type: 'DELETE',
        headers: {
          'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
        },
        success: function (res) {
          calendar.refetchEvents();
          bsAddEventSidebar.hide();
        },
        error: function (err) {
          console.error('Error deleting event:', err);
        }
      });
    }

    // Add new event / Update event button handler
    // ------------------------------------------------
    btnSubmit.addEventListener('click', e => {
      const isFollowup = followupYesRadio && followupYesRadio.checked;
      if (isFollowup && (!followupDate || !followupDate.value)) {
        alert('Please select a valid Follow-up Date & Time or select No for Next Follow-up.');
        if (followupDate) followupDate.focus();
        return;
      }

      if (btnSubmit.classList.contains('btn-add-event')) {
        if (isFormValid) {
          let newEvent = {
            title: eventTitle.value,
            start: eventStartDate.value,
            end: eventEndDate.value,
            url: eventUrl.value,
            calendar: eventLabel.val(),
            location: eventLocation.value,
            description: eventDescription.value,
            guests: eventGuests.val(),
            allDay: allDaySwitch.checked ? 1 : 0,
            next_followup: isFollowup ? 'yes' : 'no',
            followup_date: isFollowup ? followupDate.value : ''
          };
          addEvent(newEvent);
        }
      } else {
        if (isFormValid) {
          let eventData = {
            id: eventToUpdate.id,
            title: eventTitle.value,
            start: eventStartDate.value,
            end: eventEndDate.value,
            url: eventUrl.value,
            calendar: eventLabel.val(),
            location: eventLocation.value,
            description: eventDescription.value,
            guests: eventGuests.val(),
            allDay: allDaySwitch.checked ? 1 : 0,
            next_followup: isFollowup ? 'yes' : 'no',
            followup_date: isFollowup ? followupDate.value : ''
          };
          updateEvent(eventData);
        }
      }
    });

    // Call removeEvent function
    btnDeleteEvent.addEventListener('click', e => {
      if (eventToUpdate && eventToUpdate.id) {
        removeEvent(eventToUpdate.id);
      }
    });

    // Reset event form inputs values
    // ------------------------------------------------
    function resetValues() {
      eventEndDate.value = '';
      eventUrl.value = '';
      eventStartDate.value = '';
      eventTitle.value = '';
      eventLocation.value = '';
      allDaySwitch.checked = false;
      eventGuests.val('').trigger('change');
      eventDescription.value = '';
      if (followupNoRadio) followupNoRadio.checked = true;
      if (followupDateWrapper) followupDateWrapper.classList.add('d-none');
      if (followupPicker) followupPicker.clear();
      if (followupDate) followupDate.value = '';
      eventLabel.val('Business').trigger('change');
      updateGuestsByLabel('Business');
    }

    // When modal hides reset input values
    addEventSidebar.addEventListener('hidden.bs.offcanvas', function () {
      resetValues();
    });

    // Hide left sidebar if the right sidebar is open
    btnToggleSidebar.addEventListener('click', e => {
      if (offcanvasTitle) {
        offcanvasTitle.innerHTML = 'Add Event';
      }
      btnSubmit.innerHTML = 'Add';
      btnSubmit.classList.remove('btn-update-event');
      btnSubmit.classList.add('btn-add-event');
      btnDeleteEvent.classList.add('d-none');
      appCalendarSidebar.classList.remove('show');
      appOverlay.classList.remove('show');
    });

    // Calender filter functionality
    // ------------------------------------------------
    if (selectAll) {
      selectAll.addEventListener('click', e => {
        if (e.currentTarget.checked) {
          document.querySelectorAll('.input-filter').forEach(c => (c.checked = 1));
        } else {
          document.querySelectorAll('.input-filter').forEach(c => (c.checked = 0));
        }
        calendar.refetchEvents();
      });
    }

    if (filterInputs) {
      filterInputs.forEach(item => {
        item.addEventListener('click', () => {
          document.querySelectorAll('.input-filter:checked').length < document.querySelectorAll('.input-filter').length
            ? (selectAll.checked = false)
            : (selectAll.checked = true);
          calendar.refetchEvents();
        });
      });
    }

    // Jump to date on sidebar(inline) calendar change
    inlineCalInstance.config.onChange.push(function (date) {
      calendar.changeView(calendar.view.type, moment(date[0]).format('YYYY-MM-DD'));
      modifyToggler();
      appCalendarSidebar.classList.remove('show');
      appOverlay.classList.remove('show');
    });
  })();
});
