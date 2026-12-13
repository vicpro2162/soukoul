<?php

namespace App\Support;

use App\Models\TeachingSession;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class WeeklyTimetablePresenter
{
    private const DAY_LABELS = [
        1 => 'Lundi',
        2 => 'Mardi',
        3 => 'Mercredi',
        4 => 'Jeudi',
        5 => 'Vendredi',
        6 => 'Samedi',
    ];

    public static function orderedQuery(): Builder
    {
        return TeachingSession::query()
            ->with([
                'schoolClass.formation:id,name',
                'teachingAssignment.subject:id,name',
                'teachingAssignment.professor:id,name',
                'room:id,building,code',
            ])
            ->orderBy('day_of_week')
            ->orderBy('start_time');
    }

    /**
     * @param  Collection<int, TeachingSession>  $sessions
     * @return list<array{
     *     id: int,
     *     dayOfWeek: int,
     *     dayLabel: string,
     *     startTime: string,
     *     endTime: string,
     *     sessionType: string,
     *     classLabel: string,
     *     subjectName: string,
     *     professorName: string,
     *     roomLabel: string
     * }>
     */
    public static function present(Collection $sessions): array
    {
        return $sessions->map(fn (TeachingSession $session): array => [
            'id' => $session->id,
            'dayOfWeek' => $session->day_of_week,
            'dayLabel' => self::DAY_LABELS[$session->day_of_week],
            'startTime' => substr($session->start_time, 0, 5),
            'endTime' => substr($session->end_time, 0, 5),
            'sessionType' => $session->session_type,
            'classLabel' => $session->schoolClass->formation->name.' — '.$session->schoolClass->level,
            'subjectName' => $session->teachingAssignment->subject->name,
            'professorName' => $session->teachingAssignment->professor->name,
            'roomLabel' => $session->room->building.' — '.$session->room->code,
        ])->all();
    }
}
