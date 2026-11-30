<?php
// Basic progress calculation example
function calculateProgress(string $gymId): float {
    $attendance = getAttendanceByGym($gymId);
    $count       = count($attendance);
    $totalSessions = 20;             // adjust as needed
    $pct = $totalSessions > 0 
         ? ($count / $totalSessions) * 100 
         : 0;
    return round($pct, 1);
}
