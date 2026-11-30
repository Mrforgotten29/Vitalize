<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

// ───────────────────────────────────────────────────────────────
// 1) CONFIG: JSON Storage & Auto-Setup
// ───────────────────────────────────────────────────────────────
$dataDir = __DIR__ . '/data';
$files = [
    'programs'      => "$dataDir/programs.json",
    'gymnasts'      => "$dataDir/gymnasts.json",
    'enrollments'   => "$dataDir/enrollments.json",
    'attendance'    => "$dataDir/attendance.json",
    'notifications' => "$dataDir/notifications.json",
];

if (!is_dir($dataDir)) mkdir($dataDir, 0755, true);
foreach ($files as $f) {
    if (!file_exists($f)) file_put_contents($f, json_encode([], JSON_PRETTY_PRINT));
}

// ───────────────────────────────────────────────────────────────
// 2) JSON LOAD/SAVE w/ LOCK
// ───────────────────────────────────────────────────────────────
function loadJson(string $path): array {
    $raw = @file_get_contents($path);
    return $raw ? json_decode($raw, true) : [];
}
function saveJson(string $path, array $data): bool {
    $fp = fopen($path, 'c+');
    if (!$fp) return false;
    flock($fp, LOCK_EX);
    ftruncate($fp, 0);
    rewind($fp);
    fwrite($fp, json_encode($data, JSON_PRETTY_PRINT));
    flock($fp, LOCK_UN);
    fclose($fp);
    return true;
}

// ───────────────────────────────────────────────────────────────
// 3) ENTITY LOAD/SAVE WRAPPERS
// ───────────────────────────────────────────────────────────────
function loadPrograms()     { global $files; return loadJson($files['programs']); }
function savePrograms($d)   { global $files; return saveJson($files['programs'], $d); }
function loadGymnasts()     { global $files; return loadJson($files['gymnasts']); }
function saveGymnasts($d)   { global $files; return saveJson($files['gymnasts'], $d); }
function loadEnrollments()  { global $files; return loadJson($files['enrollments']); }
function saveEnrollments($d){ global $files; return saveJson($files['enrollments'], $d); }
function loadAttendance()   { global $files; return loadJson($files['attendance']); }
function saveAttendance($d) { global $files; return saveJson($files['attendance'], $d); }
function loadNotifications() { global $files; return loadJson($files['notifications']); }
function saveNotifications($d){ global $files; return saveJson($files['notifications'], $d); }

// ───────────────────────────────────────────────────────────────
// 4) VALIDATION HELPERS
// ───────────────────────────────────────────────────────────────
function validateProgram(array $d): array {
    $e = [];
    if (trim($d['name'] ?? '') === '')        
        $e[] = "Program name required.";
    if (trim($d['coach'] ?? '') === '')       
        $e[] = "Coach name required.";
    $c = $d['coachContact'] ?? '';
    if (!filter_var($c, FILTER_VALIDATE_EMAIL)
     && !preg_match('/^\+?\d{7,15}$/', $c))
        $e[] = "Coach contact must be valid email or phone.";
    if (!is_numeric($d['duration']) || $d['duration'] < 1)
        $e[] = "Duration must be a positive number.";
    if (!in_array($d['level'], ['beginner','intermediate','advanced'], true))
        $e[] = "Skill level must be Beginner/Intermediate/Advanced.";
    return $e;
}
function validateGymnast(array $d): array {
    $e=[];
    if (trim($d['firstName']??'')===''
     || trim($d['lastName']??'')==='') $e[]="First and last name required.";
    if (!is_numeric($d['age'])||$d['age']<3||$d['age']>100)
        $e[]="Age must be between 3 and 100.";
    if (!in_array($d['experienceLevel'],['beginner','intermediate','advanced'],true))
        $e[]="Experience level must be Beginner/Intermediate/Advanced.";
    return $e;
}

// ───────────────────────────────────────────────────────────────
// 5) BUSINESS LOGIC FUNCTIONS
// ───────────────────────────────────────────────────────────────
function addProgram($d) {
    $p=loadPrograms();
    $p[]=[
      'id'=>uniqid(),
      'name'=>trim($d['name']),
      'description'=>trim($d['description']),
      'coach'=>trim($d['coach']),
      'coachContact'=>trim($d['coachContact']),
      'duration'=>(int)$d['duration'],
      'level'=>$d['level'],
    ];
    savePrograms($p);
}
function editProgram($id,$d) {
    $p=loadPrograms();
    foreach($p as &$x) if($x['id']===$id){
      $x['name']=trim($d['name']);
      $x['description']=trim($d['description']);
      $x['coach']=trim($d['coach']);
      $x['coachContact']=trim($d['coachContact']);
      $x['duration']=(int)$d['duration'];
      $x['level']=$d['level'];
    }
    savePrograms($p);
}
function deleteProgram($id) {
    savePrograms(array_filter(loadPrograms(),fn($x)=>$x['id']!==$id));
    saveEnrollments(array_filter(loadEnrollments(),fn($e)=>$e['programId']!==$id));
    saveAttendance(array_filter(loadAttendance(),fn($a)=>$a['programId']!==$id));
}
function addGymnast($d) {
    $g=loadGymnasts();
    $g[]=[
      'id'=>uniqid(),
      'firstName'=>trim($d['firstName']),
      'lastName'=>trim($d['lastName']),
      'age'=> (int)$d['age'],
      'experienceLevel'=>$d['experienceLevel'],
    ];
    saveGymnasts($g);
}
function editGymnast($id,$d) {
    $g=loadGymnasts();
    foreach($g as &$x) if($x['id']===$id){
      $x['firstName']=trim($d['firstName']);
      $x['lastName']=trim($d['lastName']);
      $x['age']=(int)$d['age'];
      $x['experienceLevel']=$d['experienceLevel'];
    }
    saveGymnasts($g);
}
function deleteGymnast($id) {
    saveGymnasts(array_filter(loadGymnasts(),fn($x)=>$x['id']!==$id));
    saveEnrollments(array_filter(loadEnrollments(),fn($e)=>$e['gymnastId']!==$id));
    saveAttendance(array_filter(loadAttendance(),fn($a)=>$a['gymnastId']!==$id));
}
function addEnrollment($gid,$pid) {
    $en=loadEnrollments();
    $dup=array_filter($en,fn($e)=>$e['gymnastId']===$gid && $e['programId']===$pid);
    if(!$dup){
      $en[]= ['id'=>uniqid(),'programId'=>$pid,'gymnastId'=>$gid,'date'=>date('Y-m-d')];
      saveEnrollments($en);
      $pr=array_values(array_filter(loadPrograms(),fn($x)=>$x['id']===$pid))[0];
      $gy=array_values(array_filter(loadGymnasts(),fn($x)=>$x['id']===$gid))[0];
      $msg="New enrollment: {$gy['firstName']} {$gy['lastName']} in {$pr['name']}";
      @mail($pr['coachContact'],'Vitalize Enrollment',$msg);
      $n=loadNotifications();
      $n[]= ['id'=>uniqid(),'message'=>$msg,'date'=>date('c')];
      saveNotifications($n);
    }
}
function saveAttendanceFor($pid,$dt,$presentIds,$notes) {
    $att=array_filter(loadAttendance(),
      fn($a)=>!($a['programId']===$pid&&$a['date']===$dt)
    );
    foreach(loadEnrollments() as $e){
      if($e['programId']!==$pid) continue;
      $att[]= [
        'id'=>uniqid(),
        'programId'=>$pid,
        'gymnastId'=>$e['gymnastId'],
        'date'=>$dt,
        'present'=>in_array($e['id'],$presentIds),
        'notes'=>trim($notes)
      ];
    }
    saveAttendance($att);
}

// ───────────────────────────────────────────────────────────────
// 6) REQUEST HANDLER
// ───────────────────────────────────────────────────────────────
$errors=[];
if($_SERVER['REQUEST_METHOD']==='POST'){
  $act=$_POST['action']??'';
  switch($act){
    case 'addProgram':
      if(!$e=validateProgram($_POST)){
        addProgram($_POST);
        $_SESSION['flash']='Program created.';
      } else $errors=$e;
      break;
    case 'editProgram':
      if(!$e=validateProgram($_POST)){
        editProgram($_POST['id'],$_POST);
        $_SESSION['flash']='Program updated.';
      } else $errors=$e;
      break;
    case 'deleteProgram':
      deleteProgram($_POST['id']);
      $_SESSION['flash']='Program deleted.';
      break;
    case 'addGymnast':
      if(!$e=validateGymnast($_POST)){
        addGymnast($_POST);
        $_SESSION['flash']='Gymnast added.';
      } else $errors=$e;
      break;
    case 'editGymnast':
      if(!$e=validateGymnast($_POST)){
        editGymnast($_POST['id'],$_POST);
        $_SESSION['flash']='Gymnast updated.';
      } else $errors=$e;
      break;
    case 'deleteGymnast':
      deleteGymnast($_POST['id']);
      $_SESSION['flash']='Gymnast deleted.';
      break;
    case 'addEnrollment':
      addEnrollment($_POST['enroll_gymnast'],$_POST['enroll_program']);
      $_SESSION['flash']='Gymnast enrolled.';
      break;
    case 'saveAttendance':
      saveAttendanceFor(
        $_POST['att_program'],
        $_POST['att_date'],
        $_POST['present']??[],
        $_POST['progressNotes']??''
      );
      $_SESSION['flash']='Attendance saved.';
      break;
    case 'clearNotifications':
      saveNotifications([]);
      $_SESSION['flash']='Notifications cleared.';
      break;
  }
  if($errors){
    $_SESSION['errors']=$errors;
    $_SESSION['old']=$_POST;
  }
  header("Location: ".$_SERVER['PHP_SELF']);
  exit;
}

// ───────────────────────────────────────────────────────────────
// 7) ON GET: LOAD DATA & PREP ROSTER MODE
// ───────────────────────────────────────────────────────────────
$flash         = $_SESSION['flash']   ?? '';
$errors        = $_SESSION['errors']  ?? [];
$old           = $_SESSION['old']     ?? [];
unset($_SESSION['flash'], $_SESSION['errors'], $_SESSION['old']);

$programs      = loadPrograms();
$gymnasts      = loadGymnasts();
$enrollments   = loadEnrollments();
$attendance    = loadAttendance();
$notifications = loadNotifications(); // Load notifications
$notificationCount = is_array($notifications) ? count($notifications) : 0; // Ensure it's an array and count

// Determine if we’re in “Load Roster” mode
$showRoster = isset($_GET['loadRoster'], $_GET['att_program'], $_GET['att_date']);
$rosterList = [];
if ($showRoster) {
    foreach ($enrollments as $e) {
        if ($e['programId'] === $_GET['att_program']) {
            $rosterList[] = $e;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Vitalize Gymnastics Management System</title>

  <!-- Preconnect & load Roboto from Google Fonts -->
  <link rel="preconnect" href="https://fonts.googleapis.com"/>
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin/>
  <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap" rel="stylesheet"/>
  <!-- Load Pacifico for cursive -->
  <link href="https://fonts.googleapis.com/css2?family=Pacifico&display=swap" rel="stylesheet"/>

  <!-- RemixIcon for your bell, etc. -->
  <link href="https://cdnjs.cloudflare.com/ajax/libs/remixicon/4.6.0/remixicon.min.css" rel="stylesheet"/>

  <!-- Tailwind CSS -->
  <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">

  <style>
    body {
      font-family: 'Roboto', sans-serif;
    }
    .header {
      background: linear-gradient(to right, #3B82F6, #10B981);
      color: white;
    }
    .card {
      background: white;
      border-radius: 10px;
      box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
    }
    .btn-primary {
      background-color: #3B82F6;
      color: white;
    }
    .btn-secondary {
      background-color: #10B981;
      color: white;
    }
    /* Custom cursive font utility */
    .font-cursive {
      font-family: 'Pacifico', cursive;
    }
  </style>
</head>
<body class="bg-gray-50 min-h-screen">
  <!-- Header & Notifications -->
  <header class="header p-6">
    <div class="max-w-7xl mx-auto flex items-center justify-between">
      <div>
        <h1 class="text-3xl font-cursive italic">Vitalize</h1>
        <span class="text-lg">Gymnastics Management System</span>
      </div>
    <div class="relative group">
      <button id="notifBtn" class="text-white text-2xl focus:outline-none relative">
        <i class="ri-notification-line"></i>
        <?php if ($notificationCount > 0): ?>
          <span class="absolute -top-1 -right-1 bg-red-500 text-white rounded-full text-xs px-1">
            <?= $notificationCount ?>
          </span>
        <?php endif; ?>
      </button>

      <div id="notifDropdown" class="absolute right-0 mt-2 w-64 bg-white border rounded shadow-lg hidden z-10">
        <div class="p-2 text-sm text-gray-700">
          <?php if (empty($notifications)): ?>
            <div class="text-gray-400">No notifications</div>
          <?php else: ?>
            <?php foreach ($notifications as $n): ?>
              <div class="mb-2 border-b pb-1">
                <div><?= htmlspecialchars($n['message']) ?></div>
                <div class="text-xs text-gray-500"><?= date('M d, Y H:i', strtotime($n['date'])) ?></div>
              </div>
            <?php endforeach; ?>
          <?php endif; ?>
          <form method="POST" class="text-center mt-2">
            <input type="hidden" name="action" value="clearNotifications"/>
            <button type="submit" class="text-blue-600 text-xs hover:underline">Clear all</button>
          </form>
        </div>
      </div>
    </div>
  </div>
</header>

  <main class="max-w-7xl mx-auto px-6 py-8 space-y-12">
    <!-- Program Management -->
    <section>
      <div class="flex items-center justify-between mb-6">
        <div>
          <h2 class="text-3xl font-bold inline-block pb-1"> <u>Program Management</u></h2>
          <p class="text-gray-600 mt-2"><u>Create and manage training programs</u></p>
        </div>
        <button id="openAddProgram" class="btn-primary px-6 py-2 rounded flex items-center space-x-2">
          <i class="ri-add-line"></i><span>Add Program</span>
        </button>
      </div>
      <hr class="border-b-2 border-blue-500 mb-4"> 

      <!-- Add Program Modal -->
      <div id="addProgramModal" class="fixed inset-0 bg-black bg-opacity-50 hidden flex items-center justify-center">
        <div class="card w-full max-w-md p-6 max-h-[90vh] overflow-y-auto">
          <div class="flex justify-between items-center mb-4">
            <h3 class="text-xl font-semibold"><u>Add Program</u></h3>
            <button onclick="toggle('addProgramModal')" class="text-gray-400 hover:text-gray-600">
              <i class="ri-close-line"></i>
            </button>
          </div>
          <form method="POST" class="space-y-4">
            <input type="hidden" name="action" value="addProgram">
            <div>
              <label class="block mb-1"><u>Program name</u></label>
              <input type="text" name="name" required class="w-full border p-2 rounded">
            </div>
            <div>
              <label class="block mb-1"><u>Description</u></label>
              <textarea name="description" class="w-full border p-2 rounded"></textarea>
            </div>
            <div>
              <label class="block mb-1"><u>Coach</u></label>
              <input type="text" name="coach" required class="w-full border p-2 rounded" placeholder="Enter coach name">
            </div>
            <div>
              <label class="block mb-1"><u>Coach Contact</u></label>
              <input type="text" name="coachContact" required class="w-full border p-2 rounded" placeholder="Enter coach contact (email or phone)">
            </div>
            <div>
                         <label class="block mb-1"><u>Duration (weeks)</u></label>
              <input type="number" name="duration" required min="1" class="w-full border p-2 rounded">
            </div>
            <div>
              <label class="block mb-1"><u>Skill Level</u></label>
              <div class="flex space-x-4">
                <label><input type="radio" name="level" value="beginner" required> Beginner</label>
                <label><input type="radio" name="level" value="intermediate"> Intermediate</label>
                <label><input type="radio" name="level" value="advanced"> Advanced</label>
              </div>
            </div>
            <div class="flex justify-end space-x-2">
              <button type="button" onclick="toggle('addProgramModal')" class="px-4 py-2 border rounded">Cancel</button>
              <button type="submit" class="btn-primary px-4 py-2 rounded">Save</button>
            </div>
          </form>
        </div>
      </div>

      <!-- Edit Program Modal -->
      <div id="editProgramModal" class="fixed inset-0 bg-black bg-opacity-50 hidden flex items-center justify-center">
        <div class="card w-full max-w-md p-6 max-h-[90vh] overflow-y-auto">
          <div class="flex justify-between items-center mb-4">
            <h3 class="text-xl font-semibold"><u>Edit Program</u></h3>
            <button onclick="toggle('editProgramModal')" class="text-gray-400 hover:text-gray-600">
              <i class="ri-close-line"></i>
            </button>
          </div>
          <form method="POST" class="space-y-4">
            <input type="hidden" name="action" value="editProgram">
            <input type="hidden" id="edit-program-id" name="id">
            <div>
              <label class="block mb-1"><u>Program name</u></label>
              <input type="text" id="edit-name" name="name" required class="w-full border p-2 rounded">
            </div>
            <div>
              <label class="block mb-1"><u>Description</u></label>
              <textarea id="edit-description" name="description" class="w-full border p-2 rounded"></textarea>
            </div>
            <div>
              <label class="block mb-1"><u>Coach</u></label>
              <input type="text" id="edit-coach" name="coach" required class="w-full border p-2 rounded">
            </div>
            <div>
              <label class="block mb-1"><u>Coach Contact</u></label>
              <input type="text" id="edit-coachContact" name="coachContact" required class="w-full border p-2 rounded">
            </div>
            <div>
              <label class="block mb-1"><u>Duration (weeks)</u></label>
              <input type="number" id="edit-duration" name="duration" required min="1" class="w-full border p-2 rounded">
            </div>
            <div>
              <label class="block mb-1"><u>Skill Level</u></label>
              <div class="flex space-x-4">
                <label><input type="radio" id="edit-beginner" name="level" value="beginner" required> Beginner</label>
                <label><input type="radio" id="edit-intermediate" name="level" value="intermediate"> Intermediate</label>
                <label><input type="radio" id="edit-advanced" name="level" value="advanced"> Advanced</label>
              </div>
            </div>
            <div class="flex justify-end space-x-2">
              <button type="button" onclick="toggle('editProgramModal')" class="px-4 py-2 border rounded">Cancel</button>
              <button type="submit" class="btn-primary px-4 py-2 rounded">Save Changes</button>
            </div>
          </form>
        </div>
      </div>

      <!-- Search & Filters -->
      <section class="card p-6 mb-6">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
          <input id="searchPrograms" type="text" placeholder="Search programs..." class="px-4 py-2 border rounded-lg">
          <select id="filterSkillLevel" class="px-4 py-2 border rounded-lg">
            <option value="">All Levels</option>
            <option value="beginner">Beginner</option>
            <option value="intermediate">Intermediate</option>
            <option value="advanced">Advanced</option>
          </select>
          <select id="filterDuration" class="px-4 py-2 border rounded-lg">
            <option value="">All Durations</option>
            <option value="4">4 weeks</option>
            <option value="8">8 weeks</option>
            <option value="12">12 weeks</option>
            <option value="16">16 weeks</option>
          </select>
          <input id="filterCoach" type="text" placeholder="Filter by coach…" class="px-4 py-2 border rounded-lg">
        </div>
      </section>

      <!-- Active Programs -->
      <section class="card p-6">
        <h3 class="text-xl font-bold mb-4 pb-2 border-b-4 border-blue-500"><u>Active Programs</u></h3>
        <div class="overflow-x-auto">
          <table class="min-w-full table-auto">
            <thead class="bg-gray-100">
              <tr>
                <th class="px-4 py-2 text-left text-gray-700 font-medium uppercase tracking-wide">Name</th>
                <th class="px-4 py-2 text-left text-gray-700 font-medium uppercase tracking-wide">Coach</th>
                <th class="px-4 py-2 text-left text-gray-700 font-medium uppercase tracking-wide">Duration</th>
                <th class="px-4 py-2 text-left text-gray-700 font-medium uppercase tracking-wide">Level</th>
                <th class="px-4 py-2 text-left text-gray-700 font-medium uppercase tracking-wide">Enrolled</th>
                <th class="px-4 py-2 text-left text-gray-700 font-medium uppercase tracking-wide">Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($programs as $p): ?>
                <tr class="border-b border-gray-100 hover:bg-gray-50">
                  <td class="px-4 py-3"><?= htmlspecialchars($p['name']) ?></td>
                  <td class="px-4 py-3 flex items-center space-x-3">
                    <?php
                      $parts    = explode(' ', $p['coach']);
                      $initials = '';
                      foreach ($parts as $w) {
                        $initials .= strtoupper($w[0] ?? '');
                      }
                    ?>
                    <div class="w-8 h-8 flex items-center justify-center rounded-full bg-blue-500 text-white text-sm font-semibold">
                      <?= $initials ?>
                    </div>
                    <div>
                      <div class="font-semibold"><?= htmlspecialchars($p['coach']) ?></div>
                      <div class="text-sm text-gray-500"><?= htmlspecialchars($p['coachContact']) ?></div>
                    </div>
                  </td>
                  <td class="px-4 py-3"><?= $p['duration'] ?> week<?= $p['duration'] > 1 ? 's' : '' ?></td>
                  <td class="px-4 py-3">
                    <?php
                      $levelColors = [
                        'beginner'     => 'bg-green-100 text-green-800',
                        'intermediate' => 'bg-yellow-100 text-yellow-800',
                        'advanced'     => 'bg-red-100 text-red-800',
                      ];
                      $lvl     = strtolower($p['level']);
                      $classes = $levelColors[$lvl] ?? 'bg-gray-100 text-gray-800';
                    ?>
                    <span class="px-2 py-1 rounded-full text-sm font-medium <?= $classes ?>">
                      <?= ucfirst($lvl) ?>
                    </span>
                  </td>
                  <td class="px-4 py-3"><?= count(array_filter($enrollments, fn($e) => $e['programId'] === $p['id'])) ?></td>
                  <td class="px-4 py-3 space-x-3">
                    <button onclick='openEditProgram(<?= htmlspecialchars(json_encode($p), ENT_QUOTES) ?>)' class="text-blue-600 hover:text-blue-800" title="Edit Program">
                      <i class="ri-edit-line"></i>
                    </button>
                    <button onclick="if(confirm('Delete this program?')) document.getElementById('del-<?= $p['id'] ?>').submit();" class="text-red-600 hover:text-red-800" title="Delete Program">
                      <i class="ri-delete-bin-line"></i>
                    </button>
                    <form id="del-<?= $p['id'] ?>" method="POST" class="hidden">
                      <input type="hidden" name="action" value="deleteProgram">
                      <input type="hidden" name="id" value="<?= $p['id'] ?>">
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </section>

      <!-- Gymnast Management -->
      <section class="grid md:grid-cols-2 gap-6">
        <!-- Add Gymnast -->
        <div class="card p-6">
          <h3 class="text-xl font-semibold mb-4 pb-2 border-b-4 border-blue-500"><u>Add Gymnast</u></h3>
          <form method="POST" class="space-y-4">
            <input type="hidden" name="action" value="addGymnast">
            <input type="text" name="firstName" placeholder="First Name" required class="w-full border p-2 rounded" value="<?= htmlspecialchars($old['firstName']??'') ?>">
            <input type="text" name="lastName" placeholder="Last Name" required class="w-full border p-2 rounded" value="<?= htmlspecialchars($old['lastName']??'') ?>">
            <input type="number" name="age" placeholder="Age" required min="3" max="100" class="w-full border p-2 rounded" value="<?= htmlspecialchars($old['age']??'') ?>">
            <div>
              <label class="block mb-1"><u>Experience Level</u></label>
              <select name="experienceLevel" required class="w-full border p-2 rounded">
                <option value=""><u>Select Level</u></option>
                <option value="beginner"   <?= -(isset($old['experienceLevel'])&&$old['experienceLevel']==='beginner')?'selected':'' ?>>Beginner</option>
                <option value="intermediate"<?= (isset($old['experienceLevel'])&&$old['experienceLevel']==='intermediate')?'selected':'' ?>>Intermediate</option>
                <option value="advanced"   <?= (isset($old['experienceLevel'])&&$old['experienceLevel']==='advanced')?'selected':'' ?>>Advanced</option>
              </select>
            </div>
            <button class="btn-secondary px-4 py-2 rounded">Add Gymnast</button>
          </form>
        </div>

        <!-- Gymnast List -->
        <div class="card p-6 overflow-x-auto">
          <h3 class="text-xl font-semibold mb-4 pb-2 border-b-4 border-blue-500"><u>Gymnast List</u></h3>
          <table class="table-auto w-full">
            <thead class="bg-gray-50">
              <tr>
                <th class="px-4 py-2 text-left"><u>Name</u></th>
                <th class="px-4 py-2 text-left"><u>Age</u></th>
                <th class="px-4 py-2 text-left"><u>Level</u></th>
                <th class="px-4 py-2 text-left"><u>Actions</u></th>
              </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
            <?php foreach ($gymnasts as $i => $g): ?>
              <?php
                $initials      = strtoupper(substr($g['firstName'],0,1) . substr($g['lastName'],0,1));
                $avatarClasses = ['bg-red-500','bg-yellow-500','bg-green-500','bg-blue-500','bg-purple-500','bg-pink-500'];
                $bgClass       = $avatarClasses[$i % count($avatarClasses)];

                $levelColors = [
                  'beginner'     => 'bg-green-100 text-green-800',
                  'intermediate' => 'bg-yellow-100 text-yellow-800',
                  'advanced'     => 'bg-red-100 text-red-800',
                ];
                $lvl     = strtolower($g['experienceLevel']);
                $classes = $levelColors[$lvl] ?? 'bg-gray-100 text-gray-800';
              ?>
              <tr>
                <td class="px-4 py-2 flex items-center space-x-3">
                  <div class="w-8 h-8 flex items-center justify-center rounded-full <?= $bgClass ?> text-white text-sm font-semibold">
                    <?= $initials ?>
                  </div>
                  <div><?= htmlspecialchars($g['firstName'] . ' ' . $g['lastName']) ?></div>
                </td>
                <td class="px-4 py-2"><?= htmlspecialchars($g['age']) ?></td>
                <td class="px-4 py-2">
                  <span class="px-2 py-1 rounded-full text-sm font-medium <?= $classes ?>">
                    <?= ucfirst($lvl) ?>
                  </span>
                </td>
                <td class="px-4 py-3 space-x-3">
                  <button onclick='openEditGymnast(<?= htmlspecialchars(json_encode($g), ENT_QUOTES) ?>)' class="text-blue-600 hover:text-blue-800" title="Edit Gymnast">
                    <i class="ri-edit-line"></i>
                  </button>
                  <button onclick="if(confirm('Delete this gymnast?')) document.getElementById('del-<?= $g['id'] ?>').submit();" class="text-red-600 hover:text-red-800" title="Delete Gymnast">
                    <i class="ri-delete-bin-line"></i>
                  </button>
                  <form id="del-<?= $g['id'] ?>" method="POST" class="hidden">
                    <input type="hidden" name="action" value="deleteGymnast">
                    <input type="hidden" name="id" value="<?= $g['id'] ?>">
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
        </div>
		
		<!-- Edit Gymnast Modal -->
		<div id="editGymnastModal" class="fixed inset-0 bg-black bg-opacity-50 hidden flex items-center justify-center">
    <div class="card w-full max-w-md p-6 max-h-[90vh] overflow-y-auto">
        <div class="flex justify-between items-center mb-4">
            <h3 class="text-xl font-semibold"><u>Edit Gymnast</u></h3>
            <button onclick="toggle('editGymnastModal')" class="text-gray-400 hover:text-gray-600">
                <i class="ri-close-line"></i>
            </button>
        </div>
        <form method="POST" class="space-y-4">
            <input type="hidden" name="action" value="editGymnast">
            <input type="hidden" id="edit-gym-id" name="id">
            <div>
                <label class="block mb-1"><u>First Name</u></label>
                <input type="text" id="edit-firstName" name="firstName" required class="w-full border p-2 rounded">
            </div>
            <div>
                <label class="block mb-1"><u>Last Name</u></label>
                <input type="text" id="edit-lastName" name="lastName" required class="w-full border p-2 rounded">
            </div>
            <div>
                <label class="block mb-1"><u>Age</u></label>
                <input type="number" id="edit-age" name="age" required min="3" max="100" class="w-full border p-2 rounded">
            </div>
            <div>
                <label class="block mb-1"><u>Experience Level</u></label>
                <select id="edit-experienceLevel" name="experienceLevel" required class="w-full border p-2 rounded">
                    <option value="beginner">Beginner</option>
                    <option value="intermediate">Intermediate</option>
                    <option value="advanced">Advanced</option>
                </select>
            </div>
            <div class="flex justify-end space-x-2">
                <button type="button" onclick="toggle('editGymnastModal')" class="px-4 py-2 border rounded">Cancel</button>
                <button type="submit" class="btn-primary px-4 py-2 rounded">Save Changes</button>
            </div>
        </form>
    </div>
	</div>
	</section>

      <!-- Enrollment -->
      <section class="card p-6">
        <h3 class="text-xl font-semibold mb-4 pb-2 border-b-4 border-blue-500"><u>Enroll Gymnast</u></h3>
        <form method="POST" class="space-y-4">
          <input type="hidden" name="action" value="addEnrollment">
          <select name="enroll_gymnast" required class="w-full border p-2 rounded">
            <option value=""><u>Select Gymnast</u></option>
            <?php foreach ($gymnasts as $g): ?>
              <option value="<?= $g['id'] ?>"><?= htmlspecialchars($g['firstName'].' '.$g['lastName']) ?></option>
            <?php endforeach; ?>
          </select>
          <select name="enroll_program" required class="w-full border p-2 rounded">
            <option value=""><u>Select Program</u></option>
            <?php foreach ($programs as $p): ?>
              <option value="<?= $p['id'] ?>"><?= htmlspecialchars($p['name']) ?></option>
            <?php endforeach; ?>
          </select>
          <button class="btn-secondary px-4 py-2 rounded">Enroll</button>
        </form>
      </section>

      <!-- Attendance Tracking -->
      <section class="card p-6">
        <h3 class="text-xl font-semibold mb-4 pb-2 border-b-4 border-blue-500"><u> Attendance Tracking </u></h3>

        <!-- Load Roster -->
        <form method="GET" class="grid md:grid-cols-3 gap-4 mb-6">
          <input type="hidden" name="loadRoster" value="1">
          <input type="date" name="att_date" required class="border p-2 rounded" value="<?= htmlspecialchars($_GET['att_date']??date('Y-m-d')) ?>">
          <select name="att_program" required class="border p-2 rounded">
            <option value=""><u>Select Program</u></option>
            <?php foreach ($programs as $p): ?>
              <option value="<?= $p['id'] ?>" <?= (isset($_GET['att_program'])&&$_GET['att_program']===$p['id'])?'selected':'' ?>>
                <?= htmlspecialchars($p['name']) ?>
              </option>
            <?php endforeach; ?>
          </select>
          <button class="btn-primary px-4 py-2 rounded">Load Roster</button>
        </form>

        <!-- Roster UI -->
        <?php if ($showRoster): ?>
          <form method="POST" class="space-y-4">
            <input type="hidden" name="action" value="saveAttendance">
            <input type="hidden" name="att_program" value="<?= htmlspecialchars($_GET['att_program']) ?>">
            <input type="hidden" name="att_date" value="<?= htmlspecialchars($_GET['att_date']) ?>">

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
              <?php foreach ($rosterList as $e):
                $g = array_values(array_filter($gymnasts, fn($x) => $x['id'] === $e['gymnastId']))[0];
              ?>
                <label class="flex items-center space-x-2">
                  <input type="checkbox" name="present[]" value="<?= $e['id'] ?>">
                  <span><?= htmlspecialchars($g['firstName'] . ' ' . $g['lastName']) ?></span>
                </label>
              <?php endforeach; ?>
            </div>

            <div>
              <label class="block mb-1"><u>Progress Notes</u></label>
                            <textarea name="progressNotes" class="w-full border p-2 rounded h-24"></textarea>
            </div>

            <button class="btn-secondary px-4 py-2 rounded">Save Attendance</button>
          </form>
        <?php endif; ?>
      </section>

      <!-- Progress Tracking -->
      <section class="card p-6">
        <h3 class="text-xl font-semibold mb-4 pb-2 border-b-4 border-blue-500"><u>Progress Tracking</u></h3>
        <div class="overflow-x-auto">
          <table class="table-auto w-full">
            <thead class="bg-gray-50">
              <tr>
                <th class="px-4 py-2 text-left"><u>Gymnast</u></th>
                <th class="px-4 py-2 text-left"><u>Program</u></th>
                <th class="px-4 py-2 text-left"><u>Progress</u></th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($enrollments)): ?>
                <tr>
                  <td colspan="3" class="px-4 py-2 text-center text-gray-600"><u>No progress data yet.</u></td>
                </tr>
              <?php endif; ?>

              <?php
              $avatarBgMap = [
                'beginner'     => 'bg-green-500',
                'intermediate' => 'bg-yellow-500',
                'advanced'     => 'bg-red-500',
              ];
              foreach ($enrollments as $e):
                $g    = array_values(array_filter($gymnasts, fn($x) => $x['id'] === $e['gymnastId']))[0];
                $pgrm = array_values(array_filter($programs, fn($x) => $x['id'] === $e['programId']))[0];
                $attCount = count(array_filter($attendance,
                    fn($a) => $a['programId'] === $pgrm['id'] 
                        && $a['gymnastId'] === $g['id'] 
                        && $a['present']
                ));
                $pct = $pgrm['duration']
                     ? min(100, round($attCount / $pgrm['duration'] * 100))
                     : 0;

                $initials = strtoupper(
                  substr($g['firstName'], 0, 1) .
                  substr($g['lastName'],  0, 1)
                );
                $avatarBg = $avatarBgMap[strtolower($g['experienceLevel'])] 
                          ?? 'bg-gray-500';
              ?>
                <tr class="border-t">
                  <td class="px-4 py-2 flex items-center space-x-3">
                    <div class="w-8 h-8 flex items-center justify-center rounded-full <?= $avatarBg ?> text-white text-sm font-semibold">
                      <?= $initials ?>
                    </div>
                    <div><?= htmlspecialchars($g['firstName'] . ' ' . $g['lastName']) ?></div>
                  </td>
                  <td class="px-4 py-2"><?= htmlspecialchars($pgrm['name']) ?></td>
                  <td class="px-4 py-2">
                    <div class="bg-gray-200 rounded-full h-4 overflow-hidden">
                      <div class="bg-blue-600 h-full" style="width: <?= $pct ?>%"></div>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </section>
    </main>

    <!-- SCRIPTS -->
    <script>
      function toggle(id) {
        document.getElementById(id).classList.toggle('hidden');
      }

      // Notification dropdown toggle
      document.getElementById('notifBtn').addEventListener('click', function() {
        toggle('notifDropdown');
      });

      document.getElementById('openAddProgram')
        .addEventListener('click', () => toggle('addProgramModal'));

      function openEditProgram(prog) {
        document.getElementById('edit-program-id').value       = prog.id;
        document.getElementById('edit-name').value             = prog.name;
        document.getElementById('edit-description').value      = prog.description;
        document.getElementById('edit-coach').value            = prog.coach;
        document.getElementById('edit-coachContact').value     = prog.coachContact;
        document.getElementById('edit-duration').value         = prog.duration;
        ['beginner', 'intermediate', 'advanced'].forEach(lvl => {
          document.querySelector(`#edit-${lvl}`).checked = prog.level === lvl;
        });
        toggle('editProgramModal');
      }

      function openEditGymnast(g) {
        document.getElementById('edit-gym-id').value             = g.id;
        document.getElementById('edit-firstName').value          = g.firstName;
        document.getElementById('edit-lastName').value           = g.lastName;
        document.getElementById('edit-age').value                = g.age;
        document.getElementById('edit-experienceLevel').value    = g.experienceLevel;
        toggle('editGymnastModal');
      }

      // Real-time program filtering
      ['searchPrograms', 'filterSkillLevel', 'filterDuration', 'filterCoach']
        .forEach(id => document.getElementById(id).addEventListener('input', filterPrograms));

      function filterPrograms() {
        const term  = document.getElementById('searchPrograms').value.toLowerCase();
        const lvl   = document.getElementById('filterSkillLevel').value;
        const dur   = document.getElementById('filterDuration').value;
        const coach = document.getElementById('filterCoach').value.toLowerCase();

        document.querySelectorAll('#programsTableBody tr').forEach(row => {
          const matchesName  = row.dataset.name.includes(term);
          const matchesLvl   = !lvl || row.dataset.level === lvl;
          const matchesDur   = !dur || row.dataset.duration === dur;
          const matchesCoach = row.dataset.coach.includes(coach);
          row.style.display = (matchesName && matchesLvl && matchesDur && matchesCoach) ? '' : 'none';
        });
      }
    </script>
</body>
</html>
