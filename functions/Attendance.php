<?php
// Load attendance records
function loadAttendance(): array {
    $file = __DIR__ . '/../data/attendance.json';
    if (!file_exists($file)) {
        file_put_contents($file, json_encode([], JSON_PRETTY_PRINT));
    }
    $json = file_get_contents($file);
    return json_decode($json, true) ?: [];
}

// Mark attendance for a session
function trackAttendance(string $gymId, string $sessionDate) {
    if (empty($gymId) || empty($sessionDate)) {
        return 'Gymnast ID and date are required';
    }
    $records = loadAttendance();
    $records[] = ['id' => uniqid(), 'gymId' => $gymId, 'date' => $sessionDate];
    file_put_contents(__DIR__ . '/../data/attendance.json', json_encode($records, JSON_PRETTY_PRINT));
    return true;
}

// Fetch attendance for one gymnast
function getAttendanceByGym(string $gymId): array {
    return array_filter(loadAttendance(), fn($r) => $r['gymId'] === $gymId);
}
