<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpsertCourseWeeklyScheduleRequest;
use App\Models\Course;
use App\Services\ApplyCourseWeeklySchedule;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class CourseWeeklyScheduleController extends Controller
{
    public function upsert(
        UpsertCourseWeeklyScheduleRequest $request,
        Course $course,
        ApplyCourseWeeklySchedule $applier,
    ): RedirectResponse {
        $this->authorize('update', $course);

        try {
            $result = $applier->handle($course, [
                'time_slots' => $request->validated('time_slots'),
                'days_of_week' => $request->validated('days_of_week'),
                'start_time' => $request->validated('start_time'),
                'end_time' => $request->validated('end_time'),
                'effective_from' => $request->validated('effective_from'),
                'effective_until' => $request->validated('effective_until'),
                'is_active' => $request->boolean('is_active'),
                'meet_link' => $request->validated('meet_link'),
            ], $request->user());

            $schedule = $result['schedule'];

            $message = $schedule->is_active
                ? sprintf(
                    'Weekly timetable saved. Generated %d upcoming class(es).',
                    $result['created'],
                )
                : sprintf(
                    'Weekly timetable paused. Cancelled %d upcoming generated class(es).',
                    $result['cancelled'],
                );

            $redirect = redirect()
                ->route('admin.courses.index')
                ->with('success', $message);

            if ($result['conflicts'] !== []) {
                $redirect->with(
                    'warning',
                    'Some dates were skipped due to conflicts: '.implode(' ', array_slice($result['conflicts'], 0, 3)),
                );
            }

            return $redirect;
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (\Throwable $exception) {
            Log::error('Failed to save course weekly schedule.', [
                'course_id' => $course->id,
                'exception' => $exception->getMessage(),
            ]);
            report($exception);

            throw ValidationException::withMessages([
                'days_of_week' => 'Could not save this timetable. Check days, times, and Meet link, then try again.',
            ]);
        }
    }
}
