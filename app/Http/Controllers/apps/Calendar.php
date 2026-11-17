<?php

namespace App\Http\Controllers\apps;

use App\Http\Controllers\Controller;
use App\Models\CalendarEvent;
use App\Models\Angel\AngelClient;
use App\Models\Crm\CrmClient;
use App\Models\Crm\WhatsAppTemplate;
use App\Models\Crm\CrmWhatsAppLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class Calendar extends Controller
{
    /**
     * Display the Calendar app view
     */
    public function index()
    {
        $user = Auth::user();

        // 1. Team members (staff/users)
        $teamMembers = \App\Models\User::all(['id', 'name', 'email', 'role'])->map(function ($u) {
            return [
                'value' => $u->name,
                'text' => $u->name . ($u->role ? " ({$u->role})" : ''),
                'type' => 'user',
                'avatar' => null,
            ];
        })->toArray();

        // 2. User's Own CRM Clients (if RM, their own clients; otherwise all CRM clients)
        $crmQuery = CrmClient::query();
        if ($user && $user->role !== 'Super Admin' && CrmClient::where('rm_id', $user->id)->exists()) {
            $crmQuery->where('rm_id', $user->id);
        }
        $crmClients = $crmQuery->orderBy('name')->get(['id', 'client_code', 'name', 'mobile']);

        // 3. Franchise / Angel Clients (Active)
        $angelClients = AngelClient::where('status', 'Active')
            ->orderBy('client_name')
            ->get(['client_code', 'client_name', 'mobile']);

        $clientList = [];
        foreach ($crmClients as $c) {
            $label = $c->name;
            if ($c->client_code) $label .= " ({$c->client_code})";
            if ($c->mobile) $label .= " - {$c->mobile}";
            $clientList[] = [
                'value' => $c->name . ($c->client_code ? " ({$c->client_code})" : ''),
                'text' => $label,
                'name' => $c->name,
                'code' => $c->client_code,
                'phone' => $c->mobile,
                'source' => 'crm',
                'type' => 'client',
            ];
        }

        foreach ($angelClients as $a) {
            $label = $a->client_name;
            if ($a->client_code) $label .= " ({$a->client_code})";
            if ($a->mobile) $label .= " - {$a->mobile}";
            $clientList[] = [
                'value' => $a->client_name . ($a->client_code ? " ({$a->client_code})" : ''),
                'text' => $label,
                'name' => $a->client_name,
                'code' => $a->client_code,
                'phone' => $a->mobile,
                'source' => 'angel',
                'type' => 'client',
            ];
        }

        return view('content.apps.app-calendar', compact('teamMembers', 'clientList'));
    }

    /**
     * Fetch calendar events as JSON for FullCalendar
     */
    /**
     * Fetch calendar events as JSON for FullCalendar
     */
    public function getEvents(Request $request)
    {
        $user = Auth::user();
        if (!$user) {
            return response()->json([]);
        }

        // Seed initial sample events if user has no events yet
        if (CalendarEvent::where('user_id', $user->id)->count() === 0) {
            $this->seedInitialEvents($user->id);
        }

        $query = CalendarEvent::where('user_id', $user->id);

        if ($request->has('calendars') && !empty($request->input('calendars'))) {
            $rawCals = explode(',', $request->input('calendars'));
            if (!in_array('all', $rawCals)) {
                $cals = array_map(function ($c) {
                    $c = strtolower(trim($c));
                    return $c === 'etc' ? 'ETC' : ucfirst($c);
                }, $rawCals);
                $query->whereIn('calendar', $cals);
            }
        }

        $viewStartYear = Carbon::now()->year - 1;
        $viewEndYear = Carbon::now()->year + 3;

        if ($request->has('start') && !empty($request->input('start'))) {
            try {
                $viewStartYear = Carbon::parse($request->input('start'))->year;
            } catch (\Exception $e) {}
        }
        if ($request->has('end') && !empty($request->input('end'))) {
            try {
                $viewEndYear = Carbon::parse($request->input('end'))->year;
            } catch (\Exception $e) {}
        }

        $eventsList = [];

        foreach ($query->get() as $event) {
            if (!$event->start) continue;

            $evtStartYear = $event->start->year;

            // If event start year is outside current view window or is a yearly/birthday event, project to view years
            if ($evtStartYear < $viewStartYear || $event->all_day || str_contains(strtolower($event->title), 'birthday')) {
                for ($y = $viewStartYear; $y <= $viewEndYear; $y++) {
                    $month = $event->start->month;
                    $day = min($event->start->day, Carbon::create($y, $month, 1)->daysInMonth);
                    $pStart = Carbon::create($y, $month, $day, $event->start->hour, $event->start->minute, $event->start->second);

                    $durationDays = 0;
                    if ($event->end && $event->end->greaterThanOrEqualTo($event->start)) {
                        $durationDays = max(1, $event->start->diffInDays($event->end));
                    }
                    $pEnd = $pStart->copy()->addDays($durationDays);

                    $eventsList[] = [
                        'id' => $event->id . '_' . $y,
                        'url' => $event->url ?: '',
                        'title' => $event->title,
                        'start' => $pStart->toIso8601String(),
                        'end' => $pEnd->toIso8601String(),
                        'allDay' => (bool) $event->all_day,
                        'extendedProps' => [
                            'calendar' => $event->calendar ?: 'Business',
                            'location' => $event->location ?: '',
                            'description' => $event->description ?: '',
                            'guests' => $event->guests ?: [],
                        ]
                    ];
                }
            } else {
                $eventsList[] = [
                    'id' => (string) $event->id,
                    'url' => $event->url ?: '',
                    'title' => $event->title,
                    'start' => $event->start->toIso8601String(),
                    'end' => $event->end ? $event->end->toIso8601String() : $event->start->toIso8601String(),
                    'allDay' => (bool) $event->all_day,
                    'extendedProps' => [
                        'calendar' => $event->calendar ?: 'Business',
                        'location' => $event->location ?: '',
                        'description' => $event->description ?: '',
                        'guests' => $event->guests ?: [],
                    ]
                ];
            }
        }

        return response()->json($eventsList);
    }

    /**
     * Create a new event
     */
    public function storeEvent(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'start' => 'required|string',
            'end' => 'nullable|string',
            'calendar' => 'nullable|string',
            'allDay' => 'nullable',
            'url' => 'nullable|string',
            'location' => 'nullable|string',
            'description' => 'nullable|string',
            'guests' => 'nullable',
            'next_followup' => 'nullable|string',
            'followup_date' => 'nullable|string',
        ]);

        $user = Auth::user();
        $guests = is_array($request->input('guests')) ? $request->input('guests') : ($request->input('guests') ? explode(',', $request->input('guests')) : []);

        $event = CalendarEvent::create([
            'user_id' => $user->id,
            'title' => $validated['title'],
            'start' => Carbon::parse($validated['start']),
            'end' => !empty($validated['end']) ? Carbon::parse($validated['end']) : Carbon::parse($validated['start']),
            'all_day' => filter_var($validated['allDay'] ?? false, FILTER_VALIDATE_BOOLEAN),
            'url' => $validated['url'] ?? null,
            'calendar' => ucfirst($validated['calendar'] ?? 'Business'),
            'location' => $validated['location'] ?? null,
            'description' => $validated['description'] ?? null,
            'guests' => $guests,
        ]);

        $followupCreated = false;
        if ($request->input('next_followup') === 'yes' && !empty($request->input('followup_date'))) {
            try {
                $fStart = Carbon::parse($request->input('followup_date'));
                $fEnd = $fStart->copy()->addHour();

                CalendarEvent::create([
                    'user_id' => $user->id,
                    'title' => 'Follow-up: ' . $validated['title'],
                    'start' => $fStart,
                    'end' => $fEnd,
                    'all_day' => filter_var($validated['allDay'] ?? false, FILTER_VALIDATE_BOOLEAN),
                    'url' => $validated['url'] ?? null,
                    'calendar' => ucfirst($validated['calendar'] ?? 'Marketing'),
                    'location' => $validated['location'] ?? null,
                    'description' => 'Follow-up for: ' . $validated['title'] . (!empty($validated['description']) ? ("\n\nNotes: " . $validated['description']) : ''),
                    'guests' => $guests,
                ]);

                // Update CRM Client next_followup_date if applicable
                if (!empty($guests)) {
                    foreach ($guests as $g) {
                        $client = CrmClient::where('name', $g)
                            ->orWhere('client_code', $g)
                            ->orWhereRaw('? LIKE CONCAT("%", client_code, "%")', [$g])
                            ->first();
                        if ($client) {
                            $client->update(['next_followup_date' => $fStart->toDateString()]);
                        }
                    }
                }
                $followupCreated = true;
            } catch (\Exception $e) {
                Log::warning('Error creating follow-up event: ' . $e->getMessage());
            }
        }

        return response()->json([
            'status' => 'success',
            'message' => $followupCreated ? 'Event and follow-up scheduled successfully in calendar.' : 'Event added successfully.',
            'event' => [
                'id' => (string) $event->id,
                'url' => $event->url ?: '',
                'title' => $event->title,
                'start' => $event->start->toIso8601String(),
                'end' => $event->end ? $event->end->toIso8601String() : $event->start->toIso8601String(),
                'allDay' => (bool) $event->all_day,
                'extendedProps' => [
                    'calendar' => $event->calendar,
                    'location' => $event->location ?: '',
                    'description' => $event->description ?: '',
                    'guests' => $event->guests ?: [],
                ]
            ]
        ], 201);
    }

    /**
     * Update an existing event
     */
    public function updateEvent(Request $request, $id)
    {
        $realId = explode('_', $id)[0];
        $event = CalendarEvent::where('user_id', Auth::id())->where('id', $realId)->first();
        if (!$event) {
            return response()->json(['status' => 'error', 'message' => 'Event not found.'], 404);
        }

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'start' => 'required|string',
            'end' => 'nullable|string',
            'calendar' => 'nullable|string',
            'allDay' => 'nullable',
            'url' => 'nullable|string',
            'location' => 'nullable|string',
            'description' => 'nullable|string',
            'guests' => 'nullable',
            'next_followup' => 'nullable|string',
            'followup_date' => 'nullable|string',
        ]);

        $guests = is_array($request->input('guests')) ? $request->input('guests') : ($request->input('guests') ? explode(',', $request->input('guests')) : []);

        $event->update([
            'title' => $validated['title'],
            'start' => Carbon::parse($validated['start']),
            'end' => !empty($validated['end']) ? Carbon::parse($validated['end']) : Carbon::parse($validated['start']),
            'all_day' => filter_var($validated['allDay'] ?? false, FILTER_VALIDATE_BOOLEAN),
            'url' => $validated['url'] ?? null,
            'calendar' => ucfirst($validated['calendar'] ?? $event->calendar),
            'location' => $validated['location'] ?? null,
            'description' => $validated['description'] ?? null,
            'guests' => $guests,
        ]);

        $followupCreated = false;
        if ($request->input('next_followup') === 'yes' && !empty($request->input('followup_date'))) {
            try {
                $fStart = Carbon::parse($request->input('followup_date'));
                $fEnd = $fStart->copy()->addHour();

                CalendarEvent::create([
                    'user_id' => Auth::id(),
                    'title' => 'Follow-up: ' . $validated['title'],
                    'start' => $fStart,
                    'end' => $fEnd,
                    'all_day' => filter_var($validated['allDay'] ?? false, FILTER_VALIDATE_BOOLEAN),
                    'url' => $validated['url'] ?? null,
                    'calendar' => ucfirst($validated['calendar'] ?? 'Marketing'),
                    'location' => $validated['location'] ?? null,
                    'description' => 'Follow-up for: ' . $validated['title'] . (!empty($validated['description']) ? ("\n\nNotes: " . $validated['description']) : ''),
                    'guests' => $guests,
                ]);

                if (!empty($guests)) {
                    foreach ($guests as $g) {
                        $client = CrmClient::where('name', $g)
                            ->orWhere('client_code', $g)
                            ->orWhereRaw('? LIKE CONCAT("%", client_code, "%")', [$g])
                            ->first();
                        if ($client) {
                            $client->update(['next_followup_date' => $fStart->toDateString()]);
                        }
                    }
                }
                $followupCreated = true;
            } catch (\Exception $e) {
                Log::warning('Error creating follow-up event during update: ' . $e->getMessage());
            }
        }

        return response()->json([
            'status' => 'success',
            'message' => $followupCreated ? 'Event updated and next follow-up added to calendar.' : 'Event updated successfully.',
            'event' => [
                'id' => (string) $event->id,
                'url' => $event->url ?: '',
                'title' => $event->title,
                'start' => $event->start->toIso8601String(),
                'end' => $event->end ? $event->end->toIso8601String() : $event->start->toIso8601String(),
                'allDay' => (bool) $event->all_day,
                'extendedProps' => [
                    'calendar' => $event->calendar,
                    'location' => $event->location ?: '',
                    'description' => $event->description ?: '',
                    'guests' => $event->guests ?: [],
                ]
            ]
        ]);
    }

    /**
     * Handle drag-and-drop or resize of an event
     */
    public function dragEvent(Request $request, $id)
    {
        $realId = explode('_', $id)[0];
        $event = CalendarEvent::where('user_id', Auth::id())->where('id', $realId)->first();
        if (!$event) {
            return response()->json(['status' => 'error', 'message' => 'Event not found.'], 404);
        }

        $validated = $request->validate([
            'start' => 'required|string',
            'end' => 'nullable|string',
            'allDay' => 'nullable',
        ]);

        $event->update([
            'start' => Carbon::parse($validated['start']),
            'end' => !empty($validated['end']) ? Carbon::parse($validated['end']) : Carbon::parse($validated['start']),
            'all_day' => filter_var($validated['allDay'] ?? false, FILTER_VALIDATE_BOOLEAN),
        ]);

        return response()->json(['status' => 'success', 'message' => 'Event date updated.']);
    }

    /**
     * Delete an event
     */
    public function destroyEvent($id)
    {
        $realId = explode('_', $id)[0];
        $event = CalendarEvent::where('user_id', Auth::id())->where('id', $realId)->first();
        if (!$event) {
            return response()->json(['status' => 'error', 'message' => 'Event not found.'], 404);
        }

        $event->delete();

        return response()->json(['status' => 'success', 'message' => 'Event deleted successfully.']);
    }

    /**
     * Seed initial demo events for a new user
     */
    protected function seedInitialEvents($userId)
    {
        $now = Carbon::now();

        $samples = [
            [
                'title' => 'Design Review',
                'start' => $now->copy()->setTime(9, 30),
                'end' => $now->copy()->setTime(10, 30),
                'all_day' => false,
                'calendar' => 'Business',
                'description' => 'Review upcoming UI designs and client dashboard mockups.',
                'location' => 'Conference Room A',
            ],
            [
                'title' => 'Meeting With Client',
                'start' => $now->copy()->addDays(2)->setTime(14, 0),
                'end' => $now->copy()->addDays(2)->setTime(15, 0),
                'all_day' => true,
                'calendar' => 'Business',
                'description' => 'Discuss portfolio rebalancing and quarterly performance.',
                'location' => 'Zoom Meeting',
            ],
            [
                'title' => 'Family Trip',
                'start' => $now->copy()->addDays(5)->setTime(0, 0),
                'end' => $now->copy()->addDays(7)->setTime(23, 59),
                'all_day' => true,
                'calendar' => 'Holiday',
                'description' => 'Weekend vacation trip.',
            ],
            [
                'title' => "Doctor's Appointment",
                'start' => $now->copy()->addDays(2)->setTime(10, 0),
                'end' => $now->copy()->addDays(2)->setTime(11, 0),
                'all_day' => false,
                'calendar' => 'Personal',
            ],
            [
                'title' => 'Dinner',
                'start' => $now->copy()->addDays(1)->setTime(20, 0),
                'end' => $now->copy()->addDays(1)->setTime(22, 0),
                'all_day' => false,
                'calendar' => 'Family',
                'location' => 'City Bistro Restaurant',
            ],
            [
                'title' => 'Monthly Meeting',
                'start' => $now->copy()->addDays(10)->setTime(11, 0),
                'end' => $now->copy()->addDays(10)->setTime(12, 30),
                'all_day' => true,
                'calendar' => 'Business',
                'description' => 'All hands team sync and monthly sales targets review.',
            ],
        ];

        foreach ($samples as $sample) {
            CalendarEvent::create(array_merge(['user_id' => $userId], $sample));
        }
    }

    /**
     * Import events from a Google Calendar .ics file
     */
    public function importIcs(Request $request)
    {
        $request->validate([
            'ics_file' => 'required|file|max:10240', // max 10MB
        ]);

        $user = Auth::user();
        if (!$user) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized.'], 401);
        }

        $file = $request->file('ics_file');
        $content = file_get_contents($file->getRealPath());

        if (empty($content)) {
            return response()->json(['status' => 'error', 'message' => 'The uploaded file is empty.'], 422);
        }

        $events = $this->parseIcsContent($content);

        if (empty($events)) {
            return response()->json(['status' => 'error', 'message' => 'No valid calendar events found in the .ics file.'], 422);
        }

        $importedCount = 0;
        $duplicateCount = 0;

        foreach ($events as $evt) {
            $title = trim($evt['title']);
            $start = $evt['start'];
            $end = $evt['end'];
            $allDay = $evt['all_day'];
            $calendar = $evt['calendar'];
            $description = $evt['description'];
            $location = $evt['location'];
            $url = $evt['url'];

            if (empty($title) || empty($start)) {
                continue;
            }

            try {
                $startDateObj = Carbon::parse($start);
                $endDateObj = !empty($end) ? Carbon::parse($end) : $startDateObj->copy();
            } catch (\Exception $e) {
                continue;
            }

            // Check for duplicate entry: same user, title (case-insensitive), start date/time
            $exists = CalendarEvent::where('user_id', $user->id)
                ->whereRaw('LOWER(title) = ?', [mb_strtolower($title)])
                ->where('start', $startDateObj->toDateTimeString())
                ->exists();

            if ($exists) {
                $duplicateCount++;
                continue;
            }

            CalendarEvent::create([
                'user_id' => $user->id,
                'title' => $title,
                'start' => $startDateObj,
                'end' => $endDateObj,
                'all_day' => $allDay,
                'calendar' => $calendar,
                'description' => $description,
                'location' => $location,
                'url' => $url,
            ]);

            $importedCount++;
        }

        return response()->json([
            'status' => 'success',
            'message' => "Imported {$importedCount} event(s) successfully. Skipped {$duplicateCount} duplicate event(s).",
            'imported_count' => $importedCount,
            'duplicate_count' => $duplicateCount,
        ]);
    }

    /**
     * Parse iCalendar (.ics) string content into event array
     */
    protected function parseIcsContent(string $content): array
    {
        // Unfold folded lines (RFC 5545 section 3.1)
        $unfolded = preg_replace("/\r?\n[ \t]/", "", $content);
        $lines = preg_split("/\r?\n/", $unfolded);

        $parsedEvents = [];
        $currentEvent = null;
        $inVevent = false;

        foreach ($lines as $line) {
            $line = trim($line);
            if (empty($line)) continue;

            if (strtoupper($line) === 'BEGIN:VEVENT') {
                $inVevent = true;
                $currentEvent = [
                    'title' => '',
                    'start' => '',
                    'end' => '',
                    'all_day' => false,
                    'calendar' => 'Business',
                    'description' => null,
                    'location' => null,
                    'url' => null,
                ];
                continue;
            }

            if (strtoupper($line) === 'END:VEVENT') {
                if ($inVevent && $currentEvent && !empty($currentEvent['start'])) {
                    $parsedEvents[] = $currentEvent;
                }
                $inVevent = false;
                $currentEvent = null;
                continue;
            }

            if (!$inVevent || !$currentEvent) {
                continue;
            }

            // Split line into property name/params and value
            $colonPos = strpos($line, ':');
            if ($colonPos === false) continue;

            $prop = substr($line, 0, $colonPos);
            $val = substr($line, $colonPos + 1);
            $val = $this->unescapeIcsText($val);

            // Property name before parameters (e.g. DTSTART;VALUE=DATE)
            $propParts = explode(';', $prop);
            $mainProp = strtoupper(trim($propParts[0]));
            $params = array_slice($propParts, 1);

            switch ($mainProp) {
                case 'SUMMARY':
                    $currentEvent['title'] = $val;
                    if (str_contains(strtolower($val), 'birthday')) {
                        $currentEvent['calendar'] = 'Personal';
                    }
                    break;
                case 'CLASS':
                    if (strtoupper($val) === 'PRIVATE') {
                        $currentEvent['calendar'] = 'Personal';
                    }
                    break;
                case 'DESCRIPTION':
                    $currentEvent['description'] = $val;
                    break;
                case 'LOCATION':
                    $currentEvent['location'] = $val;
                    break;
                case 'URL':
                    $currentEvent['url'] = $val;
                    break;
                case 'CATEGORIES':
                    $currentEvent['calendar'] = $this->mapIcsCategoryToLabel($val);
                    break;
                case 'DTSTART':
                    $isAllDay = false;
                    foreach ($params as $param) {
                        if (str_contains(strtoupper($param), 'VALUE=DATE')) {
                            $isAllDay = true;
                        }
                    }
                    if (preg_match('/^\d{8}$/', trim($val))) {
                        $isAllDay = true;
                    }
                    $currentEvent['all_day'] = $isAllDay;
                    $currentEvent['start'] = $this->parseIcsDateTime($val);
                    break;
                case 'DTEND':
                    $currentEvent['end'] = $this->parseIcsDateTime($val);
                    break;
            }
        }

        return $parsedEvents;
    }

    /**
     * Parse ICS datetime string into standard YYYY-MM-DD HH:MM:SS format
     */
    protected function parseIcsDateTime(string $val): string
    {
        $val = trim($val);
        // Format YYYYMMDD (e.g. 20260928)
        if (preg_match('/^(\d{4})(\d{2})(\d{2})$/', $val, $m)) {
            return "{$m[1]}-{$m[2]}-{$m[3]} 00:00:00";
        }
        // Format YYYYMMDDTHHMMSS or YYYYMMDDTHHMMSSZ (e.g. 20260928T143000Z)
        if (preg_match('/^(\d{4})(\d{2})(\d{2})T(\d{2})(\d{2})(\d{2})/', $val, $m)) {
            return "{$m[1]}-{$m[2]}-{$m[3]} {$m[4]}:{$m[5]}:{$m[6]}";
        }
        try {
            return Carbon::parse($val)->toDateTimeString();
        } catch (\Exception $e) {
            return $val;
        }
    }

    /**
     * Unescape ICS text formatting
     */
    protected function unescapeIcsText(string $text): string
    {
        $text = str_replace(['\\\\', '\\,', '\\;', '\\n', '\\N'], ['\\', ',', ';', "\n", "\n"], $text);
        return trim($text);
    }

    /**
     * Map ICS categories string to calendar label (Business, Personal, Family, Holiday, ETC)
     */
    protected function mapIcsCategoryToLabel(string $cat): string
    {
        $catLower = strtolower($cat);
        if (str_contains($catLower, 'personal') || str_contains($catLower, 'private')) return 'Personal';
        if (str_contains($catLower, 'family')) return 'Family';
        if (str_contains($catLower, 'holiday') || str_contains($catLower, 'vacation')) return 'Holiday';
        if (str_contains($catLower, 'work') || str_contains($catLower, 'business')) return 'Business';
        if (str_contains($catLower, 'marketing')) return 'Marketing';
        return 'ETC';
    }

    /**
     * Get upcoming events and birthdays for Today and +2 Next Days (Total 3-Day Window)
     */
    public function getUpcomingSummary(Request $request)
    {
        $user = Auth::user();
        $userId = $user ? $user->id : 2;

        $tz = 'Asia/Kolkata';
        $today = Carbon::today($tz);
        $tomorrow = Carbon::tomorrow($tz);
        $dayAfter = Carbon::today($tz)->addDays(2);

        $targetDays = [
            'today' => [
                'key' => 'today',
                'date' => $today,
                'label' => 'Today',
                'day_name' => $today->format('l'),
                'date_formatted' => $today->format('D, d M Y'),
                'date_short' => $today->format('d M'),
                'is_today' => true,
            ],
            'tomorrow' => [
                'key' => 'tomorrow',
                'date' => $tomorrow,
                'label' => 'Tomorrow',
                'day_name' => $tomorrow->format('l'),
                'date_formatted' => $tomorrow->format('D, d M Y'),
                'date_short' => $tomorrow->format('d M'),
                'is_today' => false,
            ],
            'day_after' => [
                'key' => 'day_after',
                'date' => $dayAfter,
                'label' => 'In 2 Days',
                'day_name' => $dayAfter->format('l'),
                'date_formatted' => $dayAfter->format('D, d M Y'),
                'date_short' => $dayAfter->format('d M'),
                'is_today' => false,
            ],
        ];

        // Fetch candidate calendar events (user + company admin + unassigned)
        $allEvents = CalendarEvent::where(function ($q) use ($userId) {
            $q->where('user_id', $userId)
              ->orWhere('user_id', 2)
              ->orWhereNull('user_id');
        })->get();

        $daysOutput = [];
        $totalBirthdaysCount = 0;
        $totalEventsCount = 0;

        foreach ($targetDays as $dayKey => $dayMeta) {
            $currentDate = $dayMeta['date'];
            $targetMonth = $currentDate->month;
            $targetDay = $currentDate->day;

            $dayBirthdays = [];
            $dayEvents = [];
            $seenBirthdayKeys = [];

            // 1. Process Calendar Events
            foreach ($allEvents as $event) {
                if (!$event->start) continue;

                $titleLower = strtolower($event->title ?? '');
                $isBirthday = str_contains($titleLower, 'birthday');

                if ($isBirthday) {
                    // Birthdays recur every year on month & day
                    if ($event->start->month == $targetMonth && $event->start->day == $targetDay) {
                        $clientCode = null;
                        $clientName = trim(preg_replace('/(\'s\s+birthday|\s+birthday)/i', '', $event->title));

                        if (preg_match('/^([A-Z0-9]+)\s+(.+)$/i', $clientName, $matches)) {
                            $clientCode = strtoupper($matches[1]);
                            $clientName = trim($matches[2]);
                        }

                        $dedupKey = strtolower(($clientCode ?: '') . '_' . $clientName);
                        if (isset($seenBirthdayKeys[$dedupKey])) continue;
                        $seenBirthdayKeys[$dedupKey] = true;

                        // Lookup client phone & details
                        $mobile = null;
                        $angelClient = null;
                        if ($clientCode) {
                            $angelClient = AngelClient::where('client_code', $clientCode)->first();
                        }
                        if (!$angelClient && !empty($clientName)) {
                            $angelClient = AngelClient::where('client_name', 'like', $clientName . '%')->first();
                        }
                        if ($angelClient) {
                            $mobile = $angelClient->mobile;
                            if (empty($clientCode)) $clientCode = $angelClient->client_code;
                        }

                        // Also check CRM Client (by code, then by name)
                        if (!$mobile && $clientCode) {
                            $crmClient = CrmClient::where('client_code', $clientCode)->first();
                            if ($crmClient) $mobile = $crmClient->mobile;
                        }
                        if (!$mobile && !empty($clientName)) {
                            $crmClient = CrmClient::where('name', 'like', $clientName . '%')->first();
                            if ($crmClient) {
                                $mobile = $crmClient->mobile;
                                if (empty($clientCode)) $clientCode = $crmClient->client_code;
                            }
                        }
                        // Last resort: also try angelClient by partial name if mobile still empty but angelClient found without mobile
                        if (!$mobile && $angelClient && !empty($angelClient->mobile)) {
                            $mobile = $angelClient->mobile;
                        }

                        $age = null;
                        if ($event->start->year < $currentDate->year && $event->start->year > 1920) {
                            $age = $currentDate->year - $event->start->year;
                        }

                        $cleanMobile = $mobile ? preg_replace('/[^0-9]/', '', $mobile) : null;
                        if ($cleanMobile && strlen($cleanMobile) == 10) {
                            $formattedPhone = '+91 ' . substr($cleanMobile, 0, 5) . ' ' . substr($cleanMobile, 5);
                            $waNumber = '91' . $cleanMobile;
                        } elseif ($cleanMobile && strlen($cleanMobile) == 12 && str_starts_with($cleanMobile, '91')) {
                            $formattedPhone = '+91 ' . substr($cleanMobile, 2, 5) . ' ' . substr($cleanMobile, 7);
                            $waNumber = $cleanMobile;
                        } else {
                            $formattedPhone = $mobile ? ('+' . $mobile) : null;
                            $waNumber = $cleanMobile;
                        }

                        $tplData = self::getBirthdayTemplateData($clientName);
                        $wishMessage = $tplData['full_message'];

                        $dayBirthdays[] = [
                            'id' => $event->id,
                            'title' => $event->title,
                            'client_name' => $clientName,
                            'client_code' => $clientCode,
                            'age' => $age,
                            'mobile' => $cleanMobile ?: $mobile,
                            'raw_mobile' => $mobile,
                            'formatted_phone' => $formattedPhone,
                            'whatsapp_url' => $waNumber ? ('https://wa.me/' . $waNumber . '?text=' . urlencode($wishMessage)) : null,
                            'wish_message' => $wishMessage,
                            'template_id' => $tplData['template_id'],
                            'template_name' => $tplData['template_name'],
                            'template_header' => $tplData['header'],
                            'template_body' => $tplData['body'],
                            'template_footer' => $tplData['footer'],
                            'template_buttons' => $tplData['buttons'],
                            'time' => 'All Day',
                            'calendar' => $event->calendar ?: 'Business',
                            'description' => $event->description ?: '',
                            'location' => $event->location ?: '',
                            'type' => 'birthday'
                        ];
                    }
                } else {
                    // Regular Calendar Event
                    $isMatch = false;

                    // Exact date match
                    if ($event->start->toDateString() === $currentDate->toDateString()) {
                        $isMatch = true;
                    } elseif ($event->end && $currentDate->startOfDay()->lte($event->end) && $currentDate->endOfDay()->gte($event->start)) {
                        $isMatch = true;
                    } elseif (($event->all_day || $event->calendar === 'Holiday' || $event->start->year < $currentDate->year) && ($event->start->month == $targetMonth && $event->start->day == $targetDay)) {
                        $isMatch = true;
                    }

                    if ($isMatch) {
                        $timeStr = 'All Day';
                        if (!$event->all_day && $event->start) {
                            $timeStr = $event->start->format('h:i A');
                            if ($event->end) {
                                $timeStr .= ' - ' . $event->end->format('h:i A');
                            }
                        }

                        $dayEvents[] = [
                            'id' => $event->id,
                            'title' => $event->title,
                            'time' => $timeStr,
                            'all_day' => (bool)$event->all_day,
                            'calendar' => $event->calendar ?: 'Business',
                            'location' => $event->location ?: '',
                            'description' => $event->description ?: '',
                            'guests' => $event->guests ?: [],
                            'url' => $event->url ?: '',
                            'type' => 'event'
                        ];
                    }
                }
            }

            // 2. Additional Birthdays from crm_clients table
            try {
                $crmClients = CrmClient::whereNotNull('dob')
                    ->whereRaw('MONTH(dob) = ? AND DAY(dob) = ?', [$targetMonth, $targetDay])
                    ->get();

                foreach ($crmClients as $c) {
                    $dedupKey = strtolower(($c->client_code ?: '') . '_' . $c->name);
                    if (isset($seenBirthdayKeys[$dedupKey])) continue;
                    $seenBirthdayKeys[$dedupKey] = true;

                    $cAge = null;
                    if ($c->dob) {
                        $cAge = Carbon::parse($c->dob)->age;
                    }

                    $cCleanMobile = $c->mobile ? preg_replace('/[^0-9]/', '', $c->mobile) : null;
                    $cFormattedPhone = $c->mobile ? '+91 ' . substr($cCleanMobile, -10) : null;
                    $cWaNumber = $cCleanMobile ? ('91' . substr($cCleanMobile, -10)) : null;

                    $cTplData = self::getBirthdayTemplateData($c->name);
                    $cWish = $cTplData['full_message'];

                    $dayBirthdays[] = [
                        'id' => 'crm_client_' . $c->id,
                        'title' => ($c->client_code ? $c->client_code . ' ' : '') . $c->name . "'s birthday",
                        'client_name' => $c->name,
                        'client_code' => $c->client_code,
                        'age' => $cAge,
                        'mobile' => $cCleanMobile ?: $c->mobile,
                        'raw_mobile' => $c->mobile,
                        'formatted_phone' => $cFormattedPhone,
                        'whatsapp_url' => $cWaNumber ? ('https://wa.me/' . $cWaNumber . '?text=' . urlencode($cWish)) : null,
                        'wish_message' => $cWish,
                        'template_id' => $cTplData['template_id'],
                        'template_name' => $cTplData['template_name'],
                        'template_header' => $cTplData['header'],
                        'template_body' => $cTplData['body'],
                        'template_footer' => $cTplData['footer'],
                        'template_buttons' => $cTplData['buttons'],
                        'time' => 'All Day',
                        'calendar' => 'CRM Client',
                        'description' => 'Client ID: ' . $c->id,
                        'location' => $c->city ?: '',
                        'type' => 'birthday'
                    ];
                }
            } catch (\Exception $e) {}

            $totalBirthdaysCount += count($dayBirthdays);
            $totalEventsCount += count($dayEvents);

            $daysOutput[] = [
                'key' => $dayMeta['key'],
                'label' => $dayMeta['label'],
                'day_name' => $dayMeta['day_name'],
                'date_formatted' => $dayMeta['date_formatted'],
                'date_short' => $dayMeta['date_short'],
                'is_today' => $dayMeta['is_today'],
                'total_count' => count($dayBirthdays) + count($dayEvents),
                'birthdays_count' => count($dayBirthdays),
                'events_count' => count($dayEvents),
                'birthdays' => $dayBirthdays,
                'events' => $dayEvents,
            ];
        }

        return response()->json([
            'status' => 'success',
            'today_date' => $today->format('Y-m-d'),
            'summary_counts' => [
                'total' => $totalBirthdaysCount + $totalEventsCount,
                'birthdays' => $totalBirthdaysCount,
                'events' => $totalEventsCount,
                'today' => $daysOutput[0]['total_count'] ?? 0,
                'tomorrow' => $daysOutput[1]['total_count'] ?? 0,
                'day_after' => $daysOutput[2]['total_count'] ?? 0,
            ],
            'days' => $daysOutput
        ]);
    }

    /**
     * Retrieve WhatsApp birthday template metadata for a client
     */
    public static function getBirthdayTemplateData(string $clientName): array
    {
        $template = WhatsAppTemplate::where('gupshup_template_id', 'af979f4a-dd25-4c3a-9fee-528d6ded4774')
            ->orWhere('template_name', 'birthday_wishing_1')
            ->first();

        $headerText = "Happy Birthday {$clientName}";
        $body = $template ? $template->body : "Wishing you a wonderful year ahead filled with happiness, good health, success, and prosperity. 💐\n\n🎁 A Special Birthday Reminder for Your Financial Future!\n\nAs you celebrate another year, let’s make sure your investments are moving in the right direction.\n\n📊 At Matsya Financial Services, we’d love to help you review your portfolio, assess your progress towards financial goals, and identify areas that may need attention.\n\n✅ Review your existing investments\n✅ Check alignment with your financial goals\n✅ Plan your next steps with greater clarity\n\n📲 Reply “*REVIEW*” to schedule your personal portfolio review with us.\n\nlet’s make this year count—not just for you, but for your financial future too! 🤝";

        // Sanitize body: strip any duplicated header, unreplaced {{1}}, trailing flattened buttons, or trailing footer
        $body = preg_replace('/^Happy\s+Birthday(\s+\{\{[0-9]+\}\}|\s+' . preg_quote($clientName, '/') . ')?\s*\n*/i', '', $body);
        $body = str_replace('{{1}}', $clientName, $body);
        $body = preg_replace('/\s*\|\s*\[.*?\](\s*\|\s*\[.*?\])*\s*$/i', '', $body);
        $body = preg_replace('/\s*Warm\s+regards,?\s*Matsya\s+Financial\s+Services\s*$/i', '', $body);
        $body = trim($body);

        $footer = $template ? ($template->footer ?: "Warm regards,   Matsya Financial Services") : "Warm regards,   Matsya Financial Services";

        // Formatted plain text version for WhatsApp Web URL fallback
        $fullText = "*{$headerText}* 🎂🎉\n\n{$body}\n\n{$footer}\n📞 +91 8866044154";

        return [
            'template_id' => 'af979f4a-dd25-4c3a-9fee-528d6ded4774',
            'template_name' => 'birthday_wishing_1',
            'header' => $headerText,
            'body' => $body,
            'footer' => $footer,
            'buttons' => [
                ['type' => 'QUICK_REPLY', 'text' => 'REVIEW'],
                ['type' => 'PHONE_NUMBER', 'text' => 'Call Now', 'phone_number' => '+918866044154']
            ],
            'full_message' => $fullText,
        ];
    }

    /**
     * Send Birthday Wish via Gupshup WhatsApp Template API
     * Using template birthday_wishing_1 (ID: af979f4a-dd25-4c3a-9fee-528d6ded4774)
     */
    public function sendBirthdayWish(Request $request)
    {
        $request->validate([
            'phone' => 'required|string',
            'client_name' => 'required|string',
        ]);

        $clientName = trim($request->client_name);
        $rawPhone = preg_replace('/[^0-9]/', '', $request->phone);
        if (strlen($rawPhone) === 10) {
            $rawPhone = '91' . $rawPhone;
        }

        $templateId = 'af979f4a-dd25-4c3a-9fee-528d6ded4774';
        $templateName = 'birthday_wishing_1';

        $apiKey = config('services.gupshup.api_key', 'sk_2481c74218e347b8ac4a2a48552574f3');
        $sourcePhone = config('services.gupshup.source_phone', '919328282633');
        $appName = config('services.gupshup.app_name', 'matsyaService');

        // Formulate template JSON with client_name as {{1}}
        $templateObj = [
            'id' => $templateId,
            'params' => [$clientName]
        ];
        $templateJson = json_encode($templateObj);

        $tplData = self::getBirthdayTemplateData($clientName);
        $fullDisplayText = $tplData['full_message'];

        $postParams = [
            'channel' => 'whatsapp',
            'source' => $sourcePhone,
            'destination' => $rawPhone,
            'src.name' => $appName,
            'template' => $templateJson,
        ];

        $requestPayload = [
            'direction' => 'birthday_wish',
            'channel' => 'whatsapp',
            'source' => $sourcePhone,
            'destination' => $rawPhone,
            'src.name' => $appName,
            'template' => $templateObj,
            'template_name' => $templateName,
            'client_name' => $clientName,
            'client_code' => $request->client_code,
            'message' => [
                'type' => 'template',
                'text' => $fullDisplayText,
            ],
            'client_ip' => $request->ip(),
            'timestamp' => now()->toIso8601String()
        ];

        try {
            $response = Http::withHeaders([
                'Cache-Control' => 'no-cache',
                'apikey' => $apiKey,
            ])->asForm()->post('https://api.gupshup.io/wa/api/v1/template/msg', $postParams);

            $responseData = $response->json() ?? ['status' => 'submitted', 'raw_body' => $response->body()];

            // Log to crm_whatsapp_logs
            $logRecord = null;
            try {
                $logRecord = CrmWhatsAppLog::create([
                    'mobile_number' => $rawPhone,
                    'request' => $requestPayload,
                    'responce_send' => $responseData,
                    'whatsapp_msg_template_id' => $templateId,
                    'is_read' => 1,
                    'read_at' => now(),
                ]);
            } catch (\Exception $logEx) {
                Log::warning('Birthday WhatsApp Log error: ' . $logEx->getMessage());
            }

            if ($response->successful() && !isset($responseData['error']) && ($responseData['status'] ?? '') !== 'error') {
                $messageId = $responseData['messageId'] ?? ($responseData['response']['id'] ?? ('GUP_BD_' . time()));
                return response()->json([
                    'status' => 'success',
                    'message' => "Birthday wish sent successfully to {$clientName} (+{$rawPhone}) via WhatsApp API!",
                    'message_id' => $messageId,
                    'log_id' => $logRecord ? $logRecord->id : null,
                    'template' => $templateName,
                    'template_id' => $templateId,
                    'recipient' => "+{$rawPhone}",
                    'client_name' => $clientName,
                    'timestamp' => now()->format('h:i A'),
                    'response' => $responseData,
                ]);
            } else {
                $err = $responseData['message'] ?? ($responseData['reason'] ?? ($responseData['error']['message'] ?? 'Gateway returned an error'));
                return response()->json([
                    'status' => 'error',
                    'message' => "Gupshup API Gateway Error: {$err}",
                    'response' => $responseData,
                    'fallback_whatsapp_url' => 'https://wa.me/' . $rawPhone . '?text=' . urlencode($fullDisplayText)
                ], 422);
            }
        } catch (\Exception $e) {
            Log::error('Send Birthday Wish API Exception: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => "Server error sending birthday wish: " . $e->getMessage(),
                'fallback_whatsapp_url' => 'https://wa.me/' . $rawPhone . '?text=' . urlencode($fullDisplayText)
            ], 500);
        }
    }
}
