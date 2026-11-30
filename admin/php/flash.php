<?php
/*
 * flash.php
 * "Flash messages": a message saved in the session that is shown ONCE on the next page load, then deleted.
 * We use it to tell the user whether a form worked or failed, and to refill the form with what they typed.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Saves a message for the next page load.
//   $name    = which form the message belongs to (e.g. 'create' or 'createSuper')
//   $type    = 'success' or 'error'
//   $message = the sentence to show the user
//   $old     = values to put back in the form fields (never include passwords)
function flashSet($name, $type, $message, $old = array()) {
    $_SESSION['flash'][$name] = array('type' => $type, 'message' => $message, 'old' => $old);
}

// Reads the saved message for a form and deletes it, so it only shows once.
// Returns an array (type, message, old) or null when there is nothing to show.
function flashGet($name) {
    if (isset($_SESSION['flash'][$name])) {
        $data = $_SESSION['flash'][$name];
        unset($_SESSION['flash'][$name]);
        return $data;
    }
    return null;
}

// Prints a coloured banner (green for success, red for error) when a flash message exists.
function flashBanner($flash) {
    if (!$flash) {
        return; // nothing to show
    }
    $isSuccess = ($flash['type'] === 'success');
    $colour    = $isSuccess ? '#1b5e20' : '#b71c1c';   // dark green / dark red text
    $back      = $isSuccess ? '#e8f5e9' : '#ffebee';   // light green / light red background
    $icon      = $isSuccess ? '&#10004;' : '&#10008;'; // tick / cross
    echo '<div role="alert" style="width:100%;margin:0 15px 20px;padding:14px 18px;border-radius:6px;'
       . 'border:2px solid ' . $colour . ';background:' . $back . ';color:' . $colour . ';font-weight:bold;">'
       . $icon . ' ' . htmlspecialchars($flash['message']) . '</div>';
}

// Safe way to refill a form field from the flash data.
function flashOld($flash, $key) {
    return ($flash && isset($flash['old'][$key])) ? htmlspecialchars($flash['old'][$key]) : '';
}
