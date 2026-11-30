/*
 * overlay.js
 * Opens and closes the pop-up "overlays" (the dark full-screen layer with a white panel on top).
 *
 *   overlay0 = patient details opened from the search results
 *   overlay1 = patient details opened from the patient list
 *   overlay2 = patient details opened from the waiting list
 *   overlay3 = patient details opened from the notifications panel
 *   overlay4 = "Schedule Patients" pop-up on the waiting list (see php/scheduleModal.php)
 *
 * How closing works: each overlay has onclick="offN()" on the dark layer, and its white panel
 * has onclick="event.stopPropagation()". So a click on the dark area OUTSIDE the panel closes it,
 * and a click anywhere INSIDE the panel does nothing.
 */

// Shows an overlay by its number.
function showOverlay(n) {
    var el = document.getElementById("overlay" + n);
    if (el) {
        el.style.display = "block";
    }
}

// Hides an overlay by its number.
function hideOverlay(n) {
    var el = document.getElementById("overlay" + n);
    if (el) {
        el.style.display = "none";
    }
}

// Hides every overlay (used by Close buttons and after an appointment is completed).
function closeOverlays() {
    for (var n = 0; n <= 4; n++) {
        hideOverlay(n);
    }
}

// Short names used by the onclick attributes in the PHP and HTML files.
function on0()  { showOverlay(0); }
function off0() { hideOverlay(0); }
function on1()  { showOverlay(1); }
function off1() { hideOverlay(1); }
function on2()  { showOverlay(2); }
function off2() { hideOverlay(2); }
function on3()  { showOverlay(3); }
function off3() { hideOverlay(3); }
function on4()  { showOverlay(4); }
function off4() { hideOverlay(4); }

// Search page: shows the "search by ID" box and hides the "search by name" box (click again to hide).
function showByID() {
    if (document.getElementById("byID").style.display == "none") {
        document.getElementById("byID").style.display = "block";
        document.getElementById("byName").style.display = "none";
    } else {
        document.getElementById("byID").style.display = "none";
    }
}

// Search page: shows the "search by name" box and hides the "search by ID" box (click again to hide).
function showByName() {
    if (document.getElementById("byName").style.display == "none") {
        document.getElementById("byName").style.display = "block";
        document.getElementById("byID").style.display = "none";
    } else {
        document.getElementById("byName").style.display = "none";
    }
}
