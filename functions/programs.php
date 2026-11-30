<?php
// Load all programs from JSON
function loadPrograms(): array {
    $file = __DIR__ . '/../data/programs.json';
    if (!file_exists($file)) {
        file_put_contents($file, json_encode([], JSON_PRETTY_PRINT));
    }
    $json = file_get_contents($file);
    return json_decode($json, true) ?: [];
}

// Save programs array back to JSON
function savePrograms(array $programs): void {
    $file = __DIR__ . '/../data/programs.json';
    file_put_contents($file, json_encode($programs, JSON_PRETTY_PRINT));
}

// Add a new program
function addProgram(array $data) {
    // Server-side validation
    if (empty($data['name']) || !is_numeric($data['duration'])) {
        return 'Invalid program name or duration';
    }
    $programs = loadPrograms();
    $programs[] = [
        'id'       => uniqid(),
        'name'     => trim($data['name']),
        'coach'    => trim($data['coach']),
        'duration' => (int)$data['duration'],
        'skill'    => in_array($data['skill'], ['Beginner','Intermediate','Advanced'])
                        ? $data['skill'] : 'Beginner'
    ];
    savePrograms($programs);
    return true;
}

// Edit existing program
function editProgram(string $id, array $data) {
    $programs = loadPrograms();
    foreach ($programs as &$prog) {
        if ($prog['id'] === $id) {
            if (empty($data['name']) || !is_numeric($data['duration'])) {
                return 'Invalid update data';
            }
            $prog['name']     = trim($data['name']);
            $prog['coach']    = trim($data['coach']);
            $prog['duration'] = (int)$data['duration'];
            $prog['skill']    = in_array($data['skill'], ['Beginner','Intermediate','Advanced'])
                                ? $data['skill'] : $prog['skill'];
            savePrograms($programs);
            return true;
        }
    }
    return 'Program not found';
}

// Delete a program by ID
function deleteProgram(string $id) {
    $programs = loadPrograms();
    $filtered = array_filter($programs, fn($p) => $p['id'] !== $id);
    if (count($filtered) === count($programs)) {
        return 'Program not found';
    }
    savePrograms(array_values($filtered));
    return true;
}

// Retrieve a single program (for edit prefilling)
function getProgram(string $id) {
    foreach (loadPrograms() as $p) {
        if ($p['id'] === $id) return $p;
    }
    return null;
}
