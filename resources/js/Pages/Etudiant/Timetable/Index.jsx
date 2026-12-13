import ReadOnlyWeeklyTimetable from '@/Components/ReadOnlyWeeklyTimetable';

export default function StudentTimetableIndex(props) {
    return (
        <ReadOnlyWeeklyTimetable
            {...props}
            title="Mon emploi du temps"
            backRoute="etudiant.dashboard"
            timetableRoute="etudiant.timetable.index"
        />
    );
}
