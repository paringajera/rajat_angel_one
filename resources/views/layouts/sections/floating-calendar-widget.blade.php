<!-- ========================================================
     FLOATING CALENDAR & BIRTHDAYS WIDGET (LEFT SIDE)
     Appears on every page to show Today + 2 Next Days Events & Birthdays
     ======================================================== -->

<style>
  /* Floating Round Action Button on Left Side */
  .floating-calendar-widget-btn {
    position: fixed;
    left: 20px;
    bottom: 28px;
    width: 54px;
    height: 54px;
    border-radius: 50%;
    background: linear-gradient(135deg, #7367f0 0%, #4f46e5 100%);
    color: #ffffff;
    display: flex;
    align-items: center;
    justify-content: center;
    box-shadow: 0 6px 20px rgba(115, 103, 240, 0.45);
    border: 2px solid rgba(255, 255, 255, 0.3);
    cursor: pointer;
    z-index: 1080;
    transition: all 0.25s cubic-bezier(0.34, 1.56, 0.64, 1);
    outline: none;
    user-select: none;
    padding: 0;
  }

  .floating-calendar-widget-btn .floating-calendar-btn-icon {
    width: 26px;
    height: 26px;
    display: block;
    color: #ffffff;
    pointer-events: none;
    transition: transform 0.2s cubic-bezier(0.34, 1.56, 0.64, 1);
  }

  .floating-calendar-widget-btn:hover {
    transform: scale(1.1) translateY(-3px);
    box-shadow: 0 10px 25px rgba(115, 103, 240, 0.6);
    color: #ffffff;
  }

  .floating-calendar-widget-btn:hover .floating-calendar-btn-icon {
    transform: scale(1.08);
  }

  .floating-calendar-widget-btn:active {
    transform: scale(0.96);
  }

  /* Badge indicator on top-right of round button */
  .floating-calendar-badge {
    position: absolute;
    top: -4px;
    right: -4px;
    background: #ff3e1d;
    color: #fff;
    font-size: 0.72rem;
    font-weight: 700;
    min-width: 22px;
    height: 22px;
    padding: 0 5px;
    border-radius: 11px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    border: 2px solid #ffffff;
    box-shadow: 0 2px 6px rgba(255, 62, 29, 0.5);
  }

  /* Pulse animation when today has events or birthdays */
  @keyframes calendarPulse {
    0% { box-shadow: 0 0 0 0 rgba(115, 103, 240, 0.6); }
    70% { box-shadow: 0 0 0 12px rgba(115, 103, 240, 0); }
    100% { box-shadow: 0 0 0 0 rgba(115, 103, 240, 0); }
  }

  .floating-calendar-widget-btn.has-today-events {
    animation: calendarPulse 2.5s infinite;
  }

  /* Smart responsive alignment: shift right when vertical sidebar is open on large screens */
  @media (min-width: 1200px) {
    html:not(.layout-menu-collapsed) .layout-menu-fixed .floating-calendar-widget-btn {
      left: 275px;
    }
  }

  /* Offcanvas Drawer Custom Styles */
  #offcanvasUpcomingEvents {
    width: 440px;
    max-width: 95vw;
    z-index: 1090;
    border-top-right-radius: 16px;
    border-bottom-right-radius: 16px;
    box-shadow: 10px 0 30px rgba(0, 0, 0, 0.15);
  }

  .offcanvas-gradient-header {
    background: linear-gradient(135deg, #7367f0 0%, #4f46e5 100%);
    color: #ffffff;
    padding: 1.1rem 1.25rem;
  }

  .filter-pill-btn {
    font-size: 0.78rem;
    padding: 0.28rem 0.65rem;
    border-radius: 20px;
    transition: all 0.15s ease;
  }

  .filter-pill-btn.active {
    background-color: #7367f0 !important;
    color: #ffffff !important;
    border-color: #7367f0 !important;
    font-weight: 600;
  }

  /* Card styling inside drawer */
  .event-card-item {
    border-radius: 10px;
    border: 1px solid #e7e7e8;
    background: #ffffff;
    transition: all 0.18s ease;
    cursor: pointer;
  }

  .event-card-item:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 14px rgba(67, 89, 113, 0.1);
    border-color: #7367f0;
  }

  .birthday-card-item {
    background: linear-gradient(to right, #fff9f0 0%, #ffffff 100%);
    border-left: 4px solid #ffab00 !important;
  }

  .birthday-card-item:hover {
    border-color: #ffab00 !important;
    box-shadow: 0 4px 15px rgba(255, 171, 0, 0.25);
  }

  .calendar-event-item {
    border-left: 4px solid #7367f0 !important;
  }

  .calendar-event-item:hover {
    border-color: #7367f0 !important;
    box-shadow: 0 4px 15px rgba(115, 103, 240, 0.2);
  }

  .day-section-header {
    position: sticky;
    top: 0;
    background: #f8f9fa;
    z-index: 5;
    padding: 0.5rem 0.75rem;
    border-radius: 8px;
    margin-bottom: 0.65rem;
    border: 1px solid #eef0f2;
  }
</style>

<!-- Floating Round Icon Button (Left Side) -->
<button type="button"
        id="floatingCalendarWidgetBtn"
        class="floating-calendar-widget-btn"
        onclick="openUpcomingEventsWidget()"
        title="Upcoming Events & Birthdays (Today + 2 Days)"
        aria-label="Upcoming Events and Birthdays">
  <svg xmlns="http://www.w3.org/2000/svg" width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="#ffffff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="floating-calendar-btn-icon" aria-hidden="true">
    <rect x="3" y="4" width="18" height="18" rx="3" fill="rgba(255, 255, 255, 0.15)"></rect>
    <line x1="16" y1="2" x2="16" y2="6"></line>
    <line x1="8" y1="2" x2="8" y2="6"></line>
    <line x1="3" y1="10" x2="21" y2="10"></line>
    <circle cx="8" cy="14" r="1.2" fill="#ffffff"></circle>
    <circle cx="12" cy="14" r="1.2" fill="#ffffff"></circle>
    <circle cx="16" cy="14" r="1.2" fill="#ffffff"></circle>
    <circle cx="8" cy="18" r="1.2" fill="#ffffff"></circle>
    <circle cx="12" cy="18" r="1.2" fill="#ffffff"></circle>
    <circle cx="16" cy="18" r="1.2" fill="#ffffff"></circle>
  </svg>
  <span id="floatingWidgetBadge" class="floating-calendar-badge" style="display: none;">0</span>
</button>

<!-- Slide-out Drawer: Today + Next 2 Days Events & Birthdays -->
<div class="offcanvas offcanvas-start" tabindex="-1" id="offcanvasUpcomingEvents" aria-labelledby="offcanvasUpcomingEventsLabel">
  
  <!-- Offcanvas Header -->
  <div class="offcanvas-gradient-header d-flex align-items-center justify-content-between">
    <div class="d-flex align-items-center gap-2">
      <div class="avatar avatar-sm bg-white rounded-circle text-primary d-flex align-items-center justify-content-center shadow-xs">
        <i class="icon-base ri ri-calendar-todo-fill fs-5 text-primary"></i>
      </div>
      <div>
        <h6 class="offcanvas-title text-white mb-0 fw-bold" id="offcanvasUpcomingEventsLabel">
          Events & Birthdays
        </h6>
        <small class="text-white-50 fs-tiny">Today + Next 2 Days Window</small>
      </div>
    </div>
    <div class="d-flex align-items-center gap-1">
      <button type="button" 
              class="btn btn-sm btn-icon btn-text-light rounded-circle text-white" 
              id="btnRefreshUpcomingEvents" 
              title="Refresh Events" 
              onclick="fetchUpcomingEventsWidget(true)">
        <i class="icon-base ri ri-refresh-line fs-5"></i>
      </button>
      <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" aria-label="Close"></button>
    </div>
  </div>

  <!-- Quick Filter Pills Bar -->
  <div class="px-3 py-2 bg-light border-bottom d-flex align-items-center gap-1 flex-wrap" id="widgetFilterPills">
    <button type="button" class="btn btn-outline-secondary btn-sm filter-pill-btn active" data-filter="all" onclick="filterWidgetDisplay('all', this)">
      All (<span id="countAllPill">0</span>)
    </button>
    <button type="button" class="btn btn-outline-secondary btn-sm filter-pill-btn" data-filter="today" onclick="filterWidgetDisplay('today', this)">
      Today (<span id="countTodayPill">0</span>)
    </button>
    <button type="button" class="btn btn-outline-secondary btn-sm filter-pill-btn" data-filter="tomorrow" onclick="filterWidgetDisplay('tomorrow', this)">
      Tomorrow (<span id="countTomorrowPill">0</span>)
    </button>
    <button type="button" class="btn btn-outline-secondary btn-sm filter-pill-btn" data-filter="day_after" onclick="filterWidgetDisplay('day_after', this)">
      Day +2 (<span id="countDayAfterPill">0</span>)
    </button>
    <button type="button" class="btn btn-outline-secondary btn-sm filter-pill-btn text-warning" data-filter="birthdays" onclick="filterWidgetDisplay('birthdays', this)">
      🎂 Birthdays (<span id="countBirthdaysPill">0</span>)
    </button>
  </div>

  <!-- Offcanvas Body -->
  <div class="offcanvas-body p-3" id="upcomingEventsDrawerBody" style="overflow-y: auto;">
    
    <!-- Loading Spinner State -->
    <div id="widgetLoadingState" class="text-center py-5 text-muted">
      <div class="spinner-border text-primary spinner-border-md mb-2" role="status"></div>
      <p class="mb-0 fw-semibold fs-tiny">Fetching events & birthdays...</p>
      <small class="text-muted">Loading Today, Tomorrow & Next Day</small>
    </div>

    <!-- Container where dynamic content will be rendered -->
    <div id="widgetEventsContent" style="display: none;"></div>

    <!-- Error State -->
    <div id="widgetErrorState" class="text-center py-5 text-muted" style="display: none;">
      <i class="icon-base ri ri-error-warning-line fs-1 text-danger d-block mb-2"></i>
      <h6 class="text-dark fw-bold mb-1">Unable to load events</h6>
      <p class="fs-tiny text-muted mb-3">Server could not be reached. Please check your connection.</p>
      <button type="button" class="btn btn-sm btn-outline-primary" onclick="fetchUpcomingEventsWidget(true)">
        <i class="icon-base ri ri-refresh-line me-1"></i> Try Again
      </button>
    </div>
  </div>

  <!-- Offcanvas Footer -->
  <div class="offcanvas-footer p-3 border-top bg-light d-flex align-items-center justify-content-between">
    <div class="d-flex align-items-center gap-1 text-muted fs-tiny">
      <i class="icon-base ri ri-time-line text-primary"></i> <span id="widgetLastUpdated">Updated just now</span>
    </div>
    <a href="{{ route('app-calendar') }}" class="btn btn-sm btn-primary">
      <i class="icon-base ri ri-calendar-line me-1"></i> Open Full Calendar
    </a>
  </div>
</div>

<!-- Event & Birthday Detail Quick View Modal -->
<div class="modal fade" id="modalEventDetailQuickView" tabindex="-1" aria-hidden="true" style="z-index: 1095;">
  <div class="modal-dialog modal-dialog-centered" style="max-width: 560px; width: 100%;">
    <div class="modal-content shadow-lg border-0">
      <div class="modal-header py-3 px-3 bg-light border-bottom">
        <h6 class="modal-title fw-bold d-flex align-items-center gap-2 mb-0" id="detailModalTitle">
          <i class="icon-base ri ri-information-line text-primary"></i> Details
        </h6>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body p-3" id="detailModalBody">
        <!-- Injected via JavaScript -->
      </div>
      <div class="modal-footer py-2 px-3 bg-light border-top d-flex align-items-center justify-content-between gap-2 flex-wrap">
        <button type="button" class="btn btn-sm btn-outline-secondary d-inline-flex align-items-center" data-bs-dismiss="modal">
          <i class="icon-base ri ri-close-line me-1"></i> Close
        </button>
        <div id="detailModalActions" class="d-flex align-items-center gap-2 flex-wrap justify-content-end"></div>
      </div>
    </div>
  </div>
</div>

<!-- ==========================================
     FRONTEND JAVASCRIPT FOR FLOATING WIDGET
     ========================================== -->
<script>
  let upcomingWidgetData = null;
  let activeWidgetFilter = 'all';
  let isWidgetFetching = false;

  // Open the offcanvas drawer and fetch fresh events
  function openUpcomingEventsWidget() {
    const offcanvasEl = document.getElementById('offcanvasUpcomingEvents');
    if (!offcanvasEl) return;

    if (window.bootstrap && bootstrap.Offcanvas) {
      const bsOffcanvas = bootstrap.Offcanvas.getOrCreateInstance(offcanvasEl);
      bsOffcanvas.show();
    }

    // Fetch fresh data when opened
    fetchUpcomingEventsWidget(false);
  }

  // Fetch upcoming events from backend AJAX endpoint
  function fetchUpcomingEventsWidget(isManualRefresh = false) {
    if (isWidgetFetching) return;
    isWidgetFetching = true;

    const loadingState = document.getElementById('widgetLoadingState');
    const contentState = document.getElementById('widgetEventsContent');
    const errorState = document.getElementById('widgetErrorState');
    const refreshBtn = document.getElementById('btnRefreshUpcomingEvents');

    if (refreshBtn) {
      refreshBtn.querySelector('i')?.classList.add('ri-spin');
    }

    if (!upcomingWidgetData || isManualRefresh) {
      if (loadingState) loadingState.style.display = 'block';
      if (contentState) contentState.style.display = 'none';
      if (errorState) errorState.style.display = 'none';
    }

    const endpoint = "{{ route('app-calendar.upcoming-summary') }}";

    fetch(endpoint, {
      headers: {
        'Accept': 'application/json',
        'X-Requested-With': 'XMLHttpRequest'
      }
    })
    .then(res => {
      if (!res.ok) throw new Error('Network response was not ok');
      return res.json();
    })
    .then(data => {
      isWidgetFetching = false;
      if (refreshBtn) {
        refreshBtn.querySelector('i')?.classList.remove('ri-spin');
      }

      if (data && data.status === 'success') {
        upcomingWidgetData = data;
        renderUpcomingWidget(data);
        updateWidgetBadges(data);
      } else {
        showWidgetError();
      }
    })
    .catch(err => {
      isWidgetFetching = false;
      if (refreshBtn) {
        refreshBtn.querySelector('i')?.classList.remove('ri-spin');
      }
      console.error('Failed to load upcoming events widget:', err);
      if (!upcomingWidgetData) {
        showWidgetError();
      }
    });
  }

  function showWidgetError() {
    const loadingState = document.getElementById('widgetLoadingState');
    const contentState = document.getElementById('widgetEventsContent');
    const errorState = document.getElementById('widgetErrorState');

    if (loadingState) loadingState.style.display = 'none';
    if (contentState) contentState.style.display = 'none';
    if (errorState) errorState.style.display = 'block';
  }

  // Update button badges and filter pill counts
  function updateWidgetBadges(data) {
    const floatingBadge = document.getElementById('floatingWidgetBadge');
    const floatingBtn = document.getElementById('floatingCalendarWidgetBtn');
    const counts = data.summary_counts || {};

    const total = counts.total || 0;
    const todayCount = counts.today || 0;

    if (floatingBadge) {
      if (total > 0) {
        floatingBadge.textContent = total > 99 ? '99+' : total;
        floatingBadge.style.display = 'inline-flex';
      } else {
        floatingBadge.style.display = 'none';
      }
    }

    // If today has events or birthdays, make the button pulse to draw attention
    if (floatingBtn) {
      if (todayCount > 0) {
        floatingBtn.classList.add('has-today-events');
      } else {
        floatingBtn.classList.remove('has-today-events');
      }
    }

    // Update Pill Badges
    const countAll = document.getElementById('countAllPill');
    const countToday = document.getElementById('countTodayPill');
    const countTomorrow = document.getElementById('countTomorrowPill');
    const countDayAfter = document.getElementById('countDayAfterPill');
    const countBirthdays = document.getElementById('countBirthdaysPill');

    if (countAll) countAll.textContent = total;
    if (countToday) countToday.textContent = counts.today || 0;
    if (countTomorrow) countTomorrow.textContent = counts.tomorrow || 0;
    if (countDayAfter) countDayAfter.textContent = counts.day_after || 0;
    if (countBirthdays) countBirthdays.textContent = counts.birthdays || 0;

    const updatedText = document.getElementById('widgetLastUpdated');
    if (updatedText) {
      const now = new Date();
      updatedText.textContent = 'Updated ' + now.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
    }
  }

  // Render events and birthdays into the offcanvas body
  function renderUpcomingWidget(data) {
    const loadingState = document.getElementById('widgetLoadingState');
    const contentState = document.getElementById('widgetEventsContent');
    const errorState = document.getElementById('widgetErrorState');

    if (loadingState) loadingState.style.display = 'none';
    if (errorState) errorState.style.display = 'none';
    if (!contentState) return;
    contentState.style.display = 'block';

    const days = data.days || [];
    const totalCount = data.summary_counts ? data.summary_counts.total : 0;

    if (totalCount === 0) {
      contentState.innerHTML = `
        <div class="text-center py-5 text-muted">
          <div class="avatar avatar-lg bg-label-primary rounded-circle mx-auto mb-3 d-flex align-items-center justify-content-center">
            <i class="icon-base ri ri-calendar-check-line fs-2 text-primary"></i>
          </div>
          <h6 class="text-dark fw-bold mb-1">All Caught Up!</h6>
          <p class="fs-tiny text-muted mb-3">No calendar events or client birthdays scheduled for Today, Tomorrow, or the next day.</p>
          <a href="{{ route('app-calendar') }}" class="btn btn-sm btn-outline-primary">
            <i class="icon-base ri ri-add-line me-1"></i> Add Event to Calendar
          </a>
        </div>
      `;
      return;
    }

    let html = '';

    days.forEach(day => {
      const isToday = day.is_today;
      const bDays = day.birthdays || [];
      const events = day.events || [];
      const dayTotal = bDays.length + events.length;

      const dayClass = `day-block-${day.key}`;
      const badgeStyle = isToday ? 'bg-primary text-white' : (day.key === 'tomorrow' ? 'bg-label-info' : 'bg-label-secondary');

      html += `
        <div class="mb-4 day-section-container ${dayClass}" data-day="${day.key}">
          <!-- Day Header Sticky Strip -->
          <div class="day-section-header d-flex justify-content-between align-items-center">
            <div class="d-flex align-items-center gap-2">
              <span class="badge ${badgeStyle} fs-tiny px-2 py-1 fw-bold">
                ${day.label.toUpperCase()}
              </span>
              <span class="fw-semibold text-dark fs-tiny">${day.date_formatted}</span>
            </div>
            <span class="badge rounded-pill bg-light text-muted border fs-tiny">
              ${dayTotal} ${dayTotal === 1 ? 'item' : 'items'}
            </span>
          </div>

          <div class="day-items-list d-flex flex-column gap-2">
      `;

      if (dayTotal === 0) {
        html += `
          <div class="text-center py-2 text-muted fs-tiny bg-light rounded border border-dashed">
            <i class="icon-base ri ri-check-line text-success me-1"></i> No events or birthdays on this day
          </div>
        `;
      }

      // Render Birthdays First with special celebration styling
      bDays.forEach(b => {
        const safeName = escapeWidgetHtml(b.client_name || b.title);
        const safeCode = escapeWidgetHtml(b.client_code || '');
        const phone = b.mobile || '';
        const phoneFormatted = b.formatted_phone || phone;
        const ageText = b.age ? `<span class="badge bg-label-warning fs-tiny ms-1"><i class="icon-base ri ri-cake-2-line me-1"></i>Turning ${b.age}</span>` : '';
        const waUrl = b.whatsapp_url || '';

        html += `
          <div class="event-card-item birthday-card-item p-3 widget-item-birthday" 
               data-day="${day.key}"
               data-type="birthday"
               onclick="openEventQuickDetail(${b.id}, 'birthday', '${day.key}')">
            <div class="d-flex align-items-start justify-content-between gap-2">
              <div class="d-flex align-items-center gap-2 overflow-hidden flex-grow-1">
                <div class="avatar avatar-sm bg-warning text-white rounded-circle flex-shrink-0 d-flex align-items-center justify-content-center">
                  <i class="icon-base ri ri-cake-2-fill fs-5"></i>
                </div>
                <div class="overflow-hidden">
                  <div class="d-flex align-items-center gap-1 flex-wrap">
                    <span class="fw-bold text-dark text-truncate">${safeName}</span>
                    ${ageText}
                  </div>
                  <div class="d-flex align-items-center gap-2 mt-1">
                    ${safeCode ? `<span class="badge bg-label-primary fs-tiny font-monospace">${safeCode}</span>` : ''}
                    <small class="text-warning fw-semibold fs-tiny"><i class="icon-base ri ri-sparkles-line me-1"></i>Birthday Celebration</small>
                  </div>
                </div>
              </div>
              <span class="badge bg-warning-subtle text-warning border border-warning-subtle fs-tiny flex-shrink-0">
                🎂 Birthday
              </span>
            </div>

            ${phone ? `
              <div class="d-flex align-items-center justify-content-between mt-2 pt-2 border-top border-warning-subtle">
                <code class="text-dark fw-semibold fs-tiny"><i class="icon-base ri ri-phone-line text-muted me-1"></i>${phoneFormatted}</code>
                <div class="d-flex align-items-center gap-1" onclick="event.stopPropagation()">
                  <button type="button" class="btn btn-xs btn-success py-1 px-2 fs-tiny" onclick="executeBirthdayWishApi('${phone}', '${safeName}', '${safeCode}', this)" title="Send Birthday Wish using Gupshup API (birthday_wishing_1)">
                    <i class="icon-base ri ri-whatsapp-fill me-1"></i> Wish API
                  </button>
                  ${waUrl ? `
                    <a href="${waUrl}" target="_blank" class="btn btn-xs btn-outline-success py-1 px-2 fs-tiny" title="Open in WhatsApp Web">
                      <i class="icon-base ri ri-external-link-line"></i>
                    </a>
                  ` : ''}
                  <a href="tel:${phone}" class="btn btn-xs btn-outline-secondary py-1 px-2 fs-tiny" title="Call Client">
                    <i class="icon-base ri ri-phone-fill"></i>
                  </a>
                </div>
              </div>
            ` : ''}
          </div>
        `;
      });

      // Render Regular Calendar Events
      events.forEach(ev => {
        const safeTitle = escapeWidgetHtml(ev.title);
        const calCategory = ev.calendar || 'Business';
        let badgeColor = 'bg-label-primary';
        let categoryIcon = 'ri-calendar-event-line';
        if (calCategory.toLowerCase() === 'holiday') { badgeColor = 'bg-label-success'; categoryIcon = 'ri-gift-line'; }
        if (calCategory.toLowerCase() === 'personal') { badgeColor = 'bg-label-info'; categoryIcon = 'ri-user-line'; }
        if (calCategory.toLowerCase() === 'family') { badgeColor = 'bg-label-warning'; categoryIcon = 'ri-team-line'; }
        if (calCategory.toLowerCase() === 'marketing') { badgeColor = 'bg-label-secondary'; categoryIcon = 'ri-megaphone-line'; }

        html += `
          <div class="event-card-item calendar-event-item p-3 widget-item-event" 
               data-day="${day.key}"
               data-type="event"
               onclick="openEventQuickDetail(${ev.id}, 'event', '${day.key}')">
            <div class="d-flex align-items-start justify-content-between gap-2">
              <div class="d-flex align-items-center gap-2 overflow-hidden flex-grow-1">
                <div class="avatar avatar-sm ${badgeColor} rounded-circle flex-shrink-0 d-flex align-items-center justify-content-center">
                  <i class="icon-base ri ${categoryIcon} fs-5"></i>
                </div>
                <div class="overflow-hidden">
                  <h6 class="mb-0 text-dark fw-semibold text-truncate" style="font-size: 0.92rem;">${safeTitle}</h6>
                  <div class="d-flex align-items-center gap-2 mt-1">
                    <small class="text-muted fs-tiny"><i class="icon-base ri ri-time-line me-1 text-primary"></i>${ev.time}</small>
                    ${ev.location ? `<small class="text-muted fs-tiny text-truncate"><i class="icon-base ri ri-map-pin-line me-1 text-danger"></i>${escapeWidgetHtml(ev.location)}</small>` : ''}
                  </div>
                </div>
              </div>
              <span class="badge ${badgeColor} fs-tiny flex-shrink-0">
                ${calCategory}
              </span>
            </div>
            ${ev.description ? `
              <p class="mb-0 text-muted fs-tiny mt-2 text-truncate pt-1 border-top" style="max-height: 2.8em;">
                ${escapeWidgetHtml(ev.description)}
              </p>
            ` : ''}
          </div>
        `;
      });

      html += `
          </div>
        </div>
      `;
    });

    contentState.innerHTML = html;
    applyWidgetFilter(activeWidgetFilter);
  }

  // Filter items in the drawer (All, Today, Tomorrow, Day +2, Birthdays)
  function filterWidgetDisplay(filter, btn) {
    activeWidgetFilter = filter || 'all';
    document.querySelectorAll('#widgetFilterPills .filter-pill-btn').forEach(b => b.classList.remove('active'));
    if (btn) btn.classList.add('active');

    applyWidgetFilter(activeWidgetFilter);
  }

  function applyWidgetFilter(filter) {
    const daySections = document.querySelectorAll('.day-section-container');
    const allCards = document.querySelectorAll('.event-card-item');

    if (filter === 'all') {
      daySections.forEach(s => s.style.display = 'block');
      allCards.forEach(c => c.style.display = 'block');
      return;
    }

    if (filter === 'birthdays') {
      daySections.forEach(s => {
        const bdays = s.querySelectorAll('.widget-item-birthday');
        s.style.display = bdays.length > 0 ? 'block' : 'none';
      });
      allCards.forEach(c => {
        c.style.display = c.getAttribute('data-type') === 'birthday' ? 'block' : 'none';
      });
      return;
    }

    // Specific day filter (today, tomorrow, day_after)
    daySections.forEach(s => {
      s.style.display = (s.getAttribute('data-day') === filter) ? 'block' : 'none';
    });
    allCards.forEach(c => c.style.display = 'block');
  }

  // Open Quick View Modal for Event or Birthday
  function openEventQuickDetail(id, type, dayKey) {
    if (!upcomingWidgetData || !upcomingWidgetData.days) return;

    let targetItem = null;
    let targetDayMeta = null;

    for (const d of upcomingWidgetData.days) {
      if (d.key === dayKey) {
        targetDayMeta = d;
        if (type === 'birthday') {
          targetItem = (d.birthdays || []).find(b => b.id == id);
        } else {
          targetItem = (d.events || []).find(e => e.id == id);
        }
        if (targetItem) break;
      }
    }

    if (!targetItem) return;

    const modalTitle = document.getElementById('detailModalTitle');
    const modalBody = document.getElementById('detailModalBody');
    const modalActions = document.getElementById('detailModalActions');

    if (type === 'birthday') {
      modalTitle.innerHTML = `<i class="icon-base ri ri-cake-2-line text-warning me-1"></i> Client Birthday Details`;
      
      const safeName = escapeWidgetHtml(targetItem.client_name || targetItem.title);
      const safeCode = escapeWidgetHtml(targetItem.client_code || 'N/A');
      const phone = targetItem.mobile || '';
      const formattedPhone = targetItem.formatted_phone || phone || 'Not provided';
      const ageText = targetItem.age ? `Turning ${targetItem.age} Years Old` : 'Birthday Celebration';
      const waUrl = targetItem.whatsapp_url || '';

      const headerText = targetItem.template_header || `Happy Birthday ${safeName}`;
      let bodyText = targetItem.template_body || targetItem.wish_message || '';
      const footerText = targetItem.template_footer || 'Warm regards,   Matsya Financial Services';

      // Clean up bodyText so it never duplicates the header, never shows raw {{1}}, and removes flattened buttons/footer
      bodyText = String(bodyText)
        .replace(/^Happy\s+Birthday(\s+\{\{[0-9]+\}\}|\s+[^ \n\r]+(\s+[^ \n\r]+)*)?\s*[\r\n]*/i, '')
        .replace(/\{\{1\}\}/g, safeName)
        .replace(/\s*\|\s*\[.*?\](\s*\|\s*\[.*?\])*\s*$/i, '')
        .replace(/\s*Warm\s+regards,?\s*Matsya\s+Financial\s+Services\s*$/i, '')
        .trim();

      modalBody.innerHTML = `
        <div class="text-center p-3 mb-3 rounded shadow-xs" style="background: linear-gradient(135deg, #fff9f0 0%, #fff1d6 100%); border: 1px solid #ffe2b0;">
          <div class="avatar avatar-md bg-warning text-white rounded-circle mx-auto mb-2 d-flex align-items-center justify-content-center shadow-xs">
            <i class="icon-base ri ri-cake-2-fill fs-3"></i>
          </div>
          <h5 class="text-dark fw-bold mb-1">${safeName}</h5>
          <span class="badge bg-warning text-dark fw-bold mb-2">🎉 ${ageText}</span>
          <div class="d-flex justify-content-center gap-2 mt-1">
            <span class="badge bg-primary fs-tiny font-monospace"><i class="icon-base ri ri-shield-user-line me-1"></i>Code: ${safeCode}</span>
            <span class="badge bg-secondary fs-tiny"><i class="icon-base ri ri-calendar-line me-1"></i>${targetDayMeta ? targetDayMeta.date_formatted : ''}</span>
          </div>
        </div>

        <div class="list-group list-group-flush border rounded mb-3">
          <div class="list-group-item d-flex justify-content-between align-items-center py-2 px-3">
            <span class="text-muted fs-tiny"><i class="icon-base ri ri-phone-line me-1 text-primary"></i>Mobile Phone</span>
            <code class="text-dark fw-bold fs-tiny">${formattedPhone}</code>
          </div>
          <div class="list-group-item d-flex justify-content-between align-items-center py-2 px-3">
            <span class="text-muted fs-tiny"><i class="icon-base ri ri-time-line me-1 text-primary"></i>Timing</span>
            <span class="text-dark fw-semibold fs-tiny">All Day Event</span>
          </div>
        </div>

        <div class="mb-3">
          <div class="d-flex align-items-center justify-content-between mb-2">
            <label class="form-label fw-bold fs-tiny mb-0 text-dark">
              <i class="icon-base ri ri-whatsapp-fill text-success me-1"></i> WhatsApp Birthday Template Message:
            </label>
            <span class="badge bg-label-success fs-tiny font-monospace" title="Gupshup ID: af979f4a-dd25-4c3a-9fee-528d6ded4774">
              <i class="icon-base ri ri-shield-check-line me-1"></i>birthday_wishing_1
            </span>
          </div>

          <!-- Interactive WhatsApp Template Card Preview -->
          <div class="rounded border p-3" style="background-color: #efeae2;">
            <div class="bg-white rounded p-3 shadow-xs" style="max-width: 100%; border-radius: 8px 8px 8px 2px;">
              <div class="fw-bold fs-tiny pb-2 mb-2 border-bottom text-dark">
                🎂 ${escapeWidgetHtml(headerText)}
              </div>
              <div class="fs-tiny text-dark mb-2" style="white-space: pre-line; line-height: 1.55;">
                ${escapeWidgetHtml(bodyText)}
              </div>
              <div class="fs-tiny text-muted fst-italic pt-1 border-top">
                ${escapeWidgetHtml(footerText)}
              </div>
            </div>

            <!-- WhatsApp Template Buttons Preview -->
            <div class="d-flex flex-wrap gap-1 mt-2">
              <span class="badge bg-white text-primary border shadow-xs py-1 px-2 fs-tiny">
                <i class="icon-base ri ri-reply-line me-1"></i> Quick Reply: REVIEW
              </span>
              <span class="badge bg-white text-primary border shadow-xs py-1 px-2 fs-tiny">
                <i class="icon-base ri ri-phone-line me-1"></i> Call Now: +918866044154
              </span>
            </div>
          </div>

          <div id="birthdayApiStatusAlert" class="mt-2" style="display: none;"></div>
        </div>
      `;

      modalActions.innerHTML = `
        ${phone ? `
          <a href="tel:${phone}" class="btn btn-sm btn-outline-primary d-inline-flex align-items-center" title="Call ${phone}">
            <i class="icon-base ri ri-phone-fill me-1"></i> Call
          </a>
        ` : ''}
        ${waUrl ? `
          <a href="${waUrl}" target="_blank" class="btn btn-sm btn-outline-success d-inline-flex align-items-center" title="Open in WhatsApp Web">
            <i class="icon-base ri ri-external-link-line me-1"></i> Web
          </a>
        ` : ''}
        ${phone ? `
          <button type="button" class="btn btn-sm btn-success fw-semibold shadow-xs d-inline-flex align-items-center" id="btnSendBirthdayWishApi" onclick="executeBirthdayWishApi('${phone}', '${safeName}', '${safeCode}', this)">
            <i class="icon-base ri ri-whatsapp-fill me-1"></i> Wish On WhatsApp (API)
          </button>
        ` : ''}
      `;

    } else {
      modalTitle.innerHTML = `<i class="icon-base ri ri-calendar-event-line text-primary me-1"></i> Calendar Event Details`;
      
      const safeTitle = escapeWidgetHtml(targetItem.title);
      const calCategory = targetItem.calendar || 'Business';

      modalBody.innerHTML = `
        <div class="p-3 mb-3 bg-light rounded border">
          <div class="d-flex align-items-center justify-content-between mb-2">
            <span class="badge bg-label-primary fs-tiny">${calCategory}</span>
            <small class="text-muted fs-tiny">${targetDayMeta ? targetDayMeta.date_formatted : ''}</small>
          </div>
          <h5 class="text-dark fw-bold mb-2">${safeTitle}</h5>
          <div class="d-flex align-items-center gap-1 text-muted fs-tiny">
            <i class="icon-base ri ri-time-line text-primary"></i>
            <span>${targetItem.time}</span>
          </div>
        </div>

        ${targetItem.location ? `
          <div class="mb-3">
            <label class="form-label fw-semibold fs-tiny mb-1 text-dark"><i class="icon-base ri ri-map-pin-line text-danger me-1"></i>Location:</label>
            <p class="mb-0 text-muted fs-tiny p-2 bg-light rounded border">${escapeWidgetHtml(targetItem.location)}</p>
          </div>
        ` : ''}

        ${targetItem.description ? `
          <div class="mb-3">
            <label class="form-label fw-semibold fs-tiny mb-1 text-dark"><i class="icon-base ri ri-file-text-line text-primary me-1"></i>Description & Notes:</label>
            <div class="p-2 bg-light rounded border text-muted fs-tiny" style="white-space: pre-line;">${escapeWidgetHtml(targetItem.description)}</div>
          </div>
        ` : ''}
      `;

      modalActions.innerHTML = `
        <a href="{{ route('app-calendar') }}" class="btn btn-sm btn-primary">
          <i class="icon-base ri ri-external-link-line me-1"></i> View in Calendar
        </a>
      `;
    }

    if (window.bootstrap && bootstrap.Modal) {
      const modal = bootstrap.Modal.getOrCreateInstance(document.getElementById('modalEventDetailQuickView'));
      modal.show();
    }
  }

  function escapeWidgetHtml(str) {
    return String(str || '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  /**
   * Send WhatsApp Birthday Wish via Gupshup Template API (birthday_wishing_1)
   */
  window.executeBirthdayWishApi = function (phone, clientName, clientCode, btnElement) {
    if (!phone) {
      alert('Mobile number not available for this client.');
      return;
    }

    const originalBtnHtml = btnElement ? btnElement.innerHTML : '';
    const originalBtnClass = btnElement ? btnElement.className : '';
    if (btnElement) {
      btnElement.disabled = true;
      btnElement.innerHTML = `<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span> Sending API...`;
    }

    const statusAlert = document.getElementById('birthdayApiStatusAlert');
    if (statusAlert) {
      statusAlert.style.display = 'block';
      statusAlert.className = 'alert alert-info py-2 px-3 fs-tiny mb-0 d-flex align-items-center';
      statusAlert.innerHTML = `<span class="spinner-border spinner-border-sm me-2"></span> Dispatching official WhatsApp template <strong>birthday_wishing_1</strong> via Gupshup API...`;
    }

    fetch("{{ route('app-calendar.send-birthday-wish') }}", {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': '{{ csrf_token() }}',
        'Accept': 'application/json'
      },
      body: JSON.stringify({
        phone: phone,
        client_name: clientName,
        client_code: clientCode
      })
    })
    .then(async response => {
      const data = await response.json();
      if (!response.ok || data.status === 'error') {
        throw new Error(data.message || 'Error sending WhatsApp template message');
      }
      return data;
    })
    .then(data => {
      if (btnElement) {
        btnElement.className = 'btn btn-sm btn-outline-success fw-semibold';
        btnElement.disabled = true;
        btnElement.innerHTML = `<i class="icon-base ri ri-check-double-line me-1"></i> Sent via API (${data.timestamp || 'Just now'})`;
      }
      if (statusAlert) {
        statusAlert.className = 'alert alert-success py-2 px-3 fs-tiny mb-0';
        statusAlert.innerHTML = `
          <div class="d-flex align-items-center mb-1">
            <i class="icon-base ri ri-checkbox-circle-fill text-success fs-5 me-2"></i>
            <strong>Birthday Wish Dispatched via WhatsApp API!</strong>
          </div>
          <div class="text-dark fs-tiny ps-4">
            Successfully delivered template <strong>birthday_wishing_1</strong> to <code>${data.recipient || phone}</code>.
          </div>
          <div class="text-muted fs-tiny font-monospace ps-4 mt-1">
            Message ID: ${data.message_id || 'Submitted'} | Log ID: #${data.log_id || 'Recorded'}
          </div>
        `;
      }
      if (window.toastr) {
        toastr.success(`Birthday wish sent to ${clientName} via WhatsApp API!`, 'Delivered');
      }
    })
    .catch(err => {
      if (btnElement) {
        btnElement.disabled = false;
        btnElement.className = originalBtnClass;
        btnElement.innerHTML = originalBtnHtml;
      }
      if (statusAlert) {
        statusAlert.className = 'alert alert-danger py-2 px-3 fs-tiny mb-0';
        statusAlert.innerHTML = `
          <div class="d-flex align-items-center mb-1">
            <i class="icon-base ri ri-error-warning-fill text-danger fs-5 me-2"></i>
            <strong>Failed to Send via WhatsApp API</strong>
          </div>
          <div class="text-danger fs-tiny ps-4 mb-2">
            ${escapeWidgetHtml(err.message)}
          </div>
          <div class="ps-4">
            <a href="https://wa.me/${phone.replace(/[^0-9]/g, '')}" target="_blank" class="btn btn-xs btn-outline-danger">
              <i class="icon-base ri ri-whatsapp-line me-1"></i> Send manually via WhatsApp Web
            </a>
          </div>
        `;
      } else {
        alert('Failed to send WhatsApp birthday wish: ' + err.message);
      }
    });
  };

  // Pre-load badge count silently in background on initial page load
  document.addEventListener('DOMContentLoaded', function () {
    setTimeout(() => {
      fetchUpcomingEventsWidget(false);
    }, 1200);
  });
</script>
