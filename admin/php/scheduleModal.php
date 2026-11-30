<?php
/*
 * scheduleModal.php
 * The "Schedule Patients" pop-up (overlay4). It is included inside the Waiting List panel of BOTH consoles with:
 *     <?php include 'php/scheduleModal.php'; ?>
 *
 * How it works:
 *   1. The "Schedule Patients" button calls openSchedule() which shows this pop-up.
 *   2. The admin picks a date, a start time, how many patients, and the minutes between patients.
 *   3. "Schedule" sends the form to scheduleAppointment.php (with jQuery AJAX) and gets a JSON summary back.
 *   4. The summary ("Jane Doe - Mon 30 Nov 2026 at 9:00 AM - Pfizer") is shown in the pop-up,
 *      and the waiting list, patient list and notifications panel are reloaded.
 *   5. Clicking the dark area outside the pop-up closes it. Clicking inside does not.
 */

// Works out the starting values of the form from the Settings panel and the waiting list.
function getScheduleDefaults() {
    require __DIR__ . '/connect.php'; // $conn = database connection
    date_default_timezone_set('America/Barbados');

    $defaults = array('count' => 1, 'days' => 1, 'waiting' => 0);

    // Saved settings: how many patients to select, and how many days ahead the first appointment is.
    if ($result = $conn->query("SELECT settingName, settingValue FROM settings")) {
        while ($s = $result->fetch_object()) {
            if ($s->settingName == 'selectFromWaiting')    { $defaults['count'] = max(1, (int)$s->settingValue); }
            if ($s->settingName == 'daysUntilAppointment') { $defaults['days']  = max(0, (int)$s->settingValue); }
        }
    }
    // How many patients are waiting right now.
    if ($result = $conn->query("SELECT COUNT(*) AS total FROM waiting")) {
        $defaults['waiting'] = (int)$result->fetch_assoc()['total'];
    }
    $conn->close();
    return $defaults;
}

$scheduleDefaults = getScheduleDefaults();
$defaultDate = date('Y-m-d', strtotime('+' . $scheduleDefaults['days'] . ' days')); // today + the "days until" setting
$today       = date('Y-m-d');
?>
<!-- The dark layer (click on it to close) -->
<div class="overlays" id="overlay4" onclick="off4()">
    <!-- The white panel (clicks inside it are stopped so they do NOT close the pop-up) -->
    <div id="panel" onclick="event.stopPropagation()"
         style="background:#fff;padding:25px 30px;border-radius:8px;width:92vw;max-width:600px;max-height:88vh;overflow:auto;">

        <h2 style="text-align:center;"><strong>Schedule Patients</strong></h2>
        <p id="scheduleWaitingInfo" style="text-align:center;">
            <?php echo (int)$scheduleDefaults['waiting']; ?> patient(s) are waiting. The system starts at the top of the
            waiting list (highest priority first) and gives each patient a suitable vaccine.
        </p>

        <!-- The form (hidden after scheduling to make room for the summary) -->
        <div id="scheduleFormArea">
            <div class="form-group">
                <label><strong>Appointment date</strong></label>
                <input type="date" id="scheduleDate" class="form-control" value="<?php echo $defaultDate; ?>" min="<?php echo $today; ?>">
            </div>
            <div class="form-group">
                <label><strong>Time of the first appointment</strong></label>
                <input type="time" id="scheduleTime" class="form-control" value="09:00">
            </div>
            <div class="form-group">
                <label><strong>Number of patients to schedule</strong></label>
                <input type="number" id="scheduleCount" class="form-control" min="1" max="500" value="<?php echo (int)$scheduleDefaults['count']; ?>">
            </div>
            <div class="form-group">
                <label><strong>Minutes between patients</strong></label>
                <input type="number" id="scheduleInterval" class="form-control" min="1" max="240" value="10">
            </div>
            <p id="scheduleError" style="color:#b71c1c;font-weight:bold;"></p>
            <div style="text-align:center;">
                <button type="button" id="scheduleSubmit" class="btn btn-black display-4" onclick="submitSchedule()">Schedule</button>
            </div>
        </div>

        <!-- The summary shown after scheduling -->
        <div id="scheduleResult" style="display:none;"></div>
    </div>
</div>

<script>
    // Opens the pop-up with an empty message and the form visible.
    function openSchedule() {
        document.getElementById('scheduleError').innerHTML = '';
        document.getElementById('scheduleResult').style.display = 'none';
        document.getElementById('scheduleFormArea').style.display = 'block';
        on4(); // shows overlay4 (defined in overlay.js)
    }

    // Writes text into the page safely (so names with < or & cannot break the layout).
    function scheduleEscape(text) {
        var div = document.createElement('div');
        div.appendChild(document.createTextNode(text));
        return div.innerHTML;
    }

    // Reloads the tables that change when patients are scheduled.
    // Each list exists under two ids: super admin page ("S..." ids) and normal admin page (no S).
    function refreshAdminTables() {
        $.post('php/waitingListTable.php', function (html) { $('#SwaitingTableData, #waitingTableData').html(html); });
        $.post('php/patientInfoTable.php', function (html) { $('#SpatientInfoTableData, #patientInfoTableData').html(html); });
        $.post('php/notifyHandler.php',    function (html) { $('#Snotifications, #notifications').html(html); });
    }

    // Sends the form to scheduleAppointment.php and shows the answer.
    function submitSchedule() {
        var date = $('#scheduleDate').val();
        var time = $('#scheduleTime').val();
        var count = $('#scheduleCount').val();
        var interval = $('#scheduleInterval').val();

        // Quick checks before sending (the server checks again).
        if (!date || !time || !count || !interval) {
            $('#scheduleError').text('Please fill in every box.');
            return;
        }
        $('#scheduleError').text('');
        $('#scheduleSubmit').prop('disabled', true).text('Scheduling...');

        $.ajax({
            type: 'POST',
            url: 'php/scheduleAppointment.php',
            dataType: 'json',
            data: { appointmentDate: date, appointmentTime: time, count: count, interval: interval },
            success: function (data) {
                if (!data.success) {
                    // The server said no (for example: past date, empty waiting list).
                    $('#scheduleError').text(data.message);
                    if (data.skipped && data.skipped.length) {
                        $('#scheduleError').append('<br>' + data.skipped.length + ' patient(s) had no suitable vaccine.');
                    }
                    return;
                }
                // Build the summary: one line per scheduled patient.
                var html = '<h4 style="color:#1b5e20;text-align:center;">&#10004; ' + scheduleEscape(data.message) + '</h4><ul>';
                for (var i = 0; i < data.scheduled.length; i++) {
                    var s = data.scheduled[i];
                    html += '<li>[#' + s.patientID + '] ' + scheduleEscape(s.name) + ' is scheduled for ' +
                            scheduleEscape(s.date) + ' at ' + scheduleEscape(s.time) + ' (' + scheduleEscape(s.vaccine) + ')</li>';
                }
                html += '</ul>';
                // Patients that could not be scheduled are listed too, so nothing is hidden from the admin.
                if (data.skipped.length) {
                    html += '<p style="color:#b71c1c;"><strong>Not scheduled (still waiting):</strong></p><ul>';
                    for (var j = 0; j < data.skipped.length; j++) {
                        html += '<li>[#' + data.skipped[j].patientID + '] ' + scheduleEscape(data.skipped[j].name) +
                                ' - ' + scheduleEscape(data.skipped[j].reason) + '</li>';
                    }
                    html += '</ul>';
                }
                html += '<p style="text-align:center;">The Notifications Panel has been updated. Click outside this box to close it.</p>';
                $('#scheduleResult').html(html).show();
                $('#scheduleFormArea').hide();
                refreshAdminTables();
            },
            error: function () {
                $('#scheduleError').text('Something went wrong while contacting the server. Please try again.');
            },
            complete: function () {
                $('#scheduleSubmit').prop('disabled', false).text('Schedule');
            }
        });
    }
</script>
