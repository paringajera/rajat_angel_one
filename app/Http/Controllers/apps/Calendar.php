<?php

namespace App\Http\Controllers\apps;

use App\Http\Controllers\Controller;
use App\Models\CalendarEvent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class Calendar extends Controller
{
    /**
     * Display the Calendar app view
     */
    public function index()
    {
        return view('content.apps.app-calendar');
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
        ]);

        $user = Auth::user();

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
            'guests' => is_array($request->input('guests')) ? $request->input('guests') : ($request->input('guests') ? explode(',', $request->input('guests')) : []),
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Event added successfully.',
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
        ]);

        $event->update([
            'title' => $validated['title'],
            'start' => Carbon::parse($validated['start']),
            'end' => !empty($validated['end']) ? Carbon::parse($validated['end']) : Carbon::parse($validated['start']),
            'all_day' => filter_var($validated['allDay'] ?? false, FILTER_VALIDATE_BOOLEAN),
            'url' => $validated['url'] ?? null,
            'calendar' => ucfirst($validated['calendar'] ?? $event->calendar),
            'location' => $validated['location'] ?? null,
            'description' => $validated['description'] ?? null,
            'guests' => is_array($request->input('guests')) ? $request->input('guests') : ($request->input('guests') ? explode(',', $request->input('guests')) : []),
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Event updated successfully.',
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
        return 'ETC';
    }
}
