import ReadOnlyWeeklyTimetable from '@/Components/ReadOnlyWeeklyTimetable';

export default function ProfessorTimetableIndex(props) {
    return (
        <ReadOnlyWeeklyTimetable
            {...props}
            title="Mon emploi du temps"
            backRoute="professeur.dashboard"
            timetableRoute="professeur.timetable.index"
        />
    );
}
