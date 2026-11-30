<?php
session_start();
require 'functions/programs.php';
require 'functions/attendance.php';
require 'functions/progress.php';

$task = $_REQUEST['task'] ?? '';

switch ($task) {
    case 'addProgram':
        $res = addProgram($_POST);
        $_SESSION['flash'] = is_string($res) ? $res : 'Program added successfully';
        break;

    case 'editProgram':
        $res = editProgram($_POST['id'], $_POST);
        $_SESSION['flash'] = is_string($res) ? $res : 'Program updated successfully';
        break;

    case 'deleteProgram':
        $res = deleteProgram($_GET['id']);
        $_SESSION['flash'] = is_string($res) ? $res : 'Program deleted';
        break;

    case 'trackAttendance':
        $res = trackAttendance($_POST['gymId'], $_POST['date']);
        $_SESSION['flash'] = is_string($res) ? $res : 'Attendance recorded';
        break;

    // add your existing cases for gymnast/enrolment here...
    
    default:
        $_SESSION['flash'] = 'Unknown action';
}

header('Location: index.php');
exit;
