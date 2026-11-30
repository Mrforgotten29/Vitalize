<?php
// Generic JSON loader & saver
function loadJSON(string $path): array {
    if (!file_exists($path)) file_put_contents($path, json_encode([], JSON_PRETTY_PRINT));
    return json_decode(file_get_contents($path), true) ?: [];
}
function saveJSON(string $path, array $data): void {
    file_put_contents($path, json_encode($data, JSON_PRETTY_PRINT));
}

// Programs
function loadPrograms(): array {
    return loadJSON(__DIR__ . '/../data/programs.json');
}
function savePrograms(array $prog): void {
    saveJSON(__DIR__ . '/../data/programs.json', $prog);
}

// Gymnasts
function loadGymnasts(): array {
    return loadJSON(__DIR__ . '/../data/gymnasts.json');
}
function saveGymnasts(array $gyms): void {
    saveJSON(__DIR__ . '/../data/gymnasts.json', $gyms);
}

// Enrollments
function loadEnrollments(): array {
    return loadJSON(__DIR__ . '/../data/enrollments.json');
}
function saveEnrollments(array $en): void {
    saveJSON(__DIR__ . '/../data/enrollments.json', $en);
}

// Attendance
function loadAttendance(): array {
    return loadJSON(__DIR__ . '/../data/attendance.json');
}
function saveAttendance(array $att): void {
    saveJSON(__DIR__ . '/../data/attendance.json', $att);
}

// Progress (optional store)
function loadProgress(): array {
    return loadJSON(__DIR__ . '/../data/progress.json');
}
function saveProgress(array $prg): void {
    saveJSON(__DIR__ . '/../data/progress.json', $prg);
}

// Calculate attendance‐based progress for a gymnast in a program
function calculateProgress(string $gymId, string $progId, int $duration): int {
    $att = loadAttendance();
    $present = array_filter($att, fn($a)=>
        $a['gymnastId']=== $gymId &&
        $a['programId']=== $progId &&
        $a['present']=== true
    );
    $pct = $duration>0 ? round(count($present) / $duration * 100) : 0;
    return min(100, $pct);
}
