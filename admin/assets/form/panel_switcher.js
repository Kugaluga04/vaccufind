/*
 * panel_switcher.js
 * Controls which "panel" (page section) is visible on the admin and super admin consoles.
 * Only one panel is shown at a time. Clicking the same menu button again goes back to the default panel.
 * This one file is used by BOTH admin_console.php and super_admin_console.php.
 * Panels that do not exist on a page (for example "create" on the normal admin page) are skipped.
 */

// The id of every panel a console can show. ADD NEW PANEL IDS HERE when you create a new panel.
var ALL_PANELS = [
    'search', 'patient', 'wait', 'notification',
    'essential', 'medical', 'vac', 'vaccineList', 'settings',
    'medicalWorkerList', 'essentialWorkerList',
    'create', 'createSuper'
];

// Hides every panel.
function hideEverything() {
    for (var i = 0; i < ALL_PANELS.length; i++) {
        var el = document.getElementById(ALL_PANELS[i]);
        if (el) {
            el.style.display = 'none';
        }
    }
}

// Shows the panel with this id and hides the rest.
// If that panel is already showing, hide it and show the default panel instead.
function togglePanel(id) {
    var panel = document.getElementById(id);
    if (!panel) {
        return; // this page does not have that panel
    }
    var wasOpen = (panel.style.display === 'block');
    hideEverything();
    document.getElementById('default').style.display = wasOpen ? 'block' : 'none';
    panel.style.display = wasOpen ? 'none' : 'block';
}

// Runs when the page loads: hides all panels and the two search boxes.
function forms() {
    hideEverything();
    document.getElementById('byID').style.display = 'none';
    document.getElementById('byName').style.display = 'none';
}

// If the address ends in ?panel=create (set by the PHP handlers after a form is sent),
// open that panel straight away so the user sees the form and its message.
function openPanelFromUrl() {
    var match = window.location.search.match(/[?&]panel=([A-Za-z]+)/);
    if (!match || !document.getElementById(match[1])) {
        return;
    }
    hideEverything();
    document.getElementById('default').style.display = 'none';
    document.getElementById(match[1]).style.display = 'block';
    // Remove ?panel=... from the address bar so a refresh does not repeat the message.
    if (window.history && window.history.replaceState) {
        window.history.replaceState({}, document.title, window.location.pathname);
    }
}

// One small function per menu button (the buttons call these from onclick="...").
function searchList()          { togglePanel('search'); }
function patientList()         { togglePanel('patient'); }
function waitList()            { togglePanel('wait'); }
function notificationTable()   { togglePanel('notification'); }
function essentialForm()       { togglePanel('essential'); }
function medicalForm()         { togglePanel('medical'); }
function vacForm()             { togglePanel('vac'); }
function vaccineList()         { togglePanel('vaccineList'); }
function settingsPanel()       { togglePanel('settings'); }
function medicalWorkerList()   { togglePanel('medicalWorkerList'); }
function essentialWorkerList() { togglePanel('essentialWorkerList'); }
function createForm()          { togglePanel('create'); }
function createSuperForm()     { togglePanel('createSuper'); }
