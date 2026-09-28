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

        $events = $query->get()->map(function ($event) {
            return [
                'id' => (string) $event->id,
                'url' => $event->url ?: '',
                'title' => $event->title,
                'start' => $event->start ? $event->start->toIso8601String() : '',
                'end' => $event->end ? $event->end->toIso8601String() : ($event->start ? $event->start->toIso8601String() : ''),
                'allDay' => (bool) $event->all_day,
                'extendedProps' => [
                    'calendar' => $event->calendar ?: 'Business',
                    'location' => $event->location ?: '',
                    'description' => $event->description ?: '',
                    'guests' => $event->guests ?: [],
                ]
            ];
        });

        return response()->json($events);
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
        $event = CalendarEvent::where('user_id', Auth::id())->where('id', $id)->first();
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
        $event = CalendarEvent::where('user_id', Auth::id())->where('id', $id)->first();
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
        $event = CalendarEvent::where('user_id', Auth::id())->where('id', $id)->first();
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
}
