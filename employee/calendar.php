<?php
$pageTitle = 'Monthly Calendar';
require_once __DIR__ . '/includes/header.php';
?>

<!-- FullCalendar CDN -->
<script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.8/index.global.min.js"></script>
<!-- Enhanced Calendar CSS -->
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/calendar-enhanced.css">

<div class="calendar-container card glass">
    <div class="calendar-header-pro">
        <div class="header-left">
            <h3>My Working Month</h3>
            <p class="muted" style="font-size: 0.85rem; margin-top: 4px;">Track your tasks, goals and leave schedules</p>
        </div>
        <div class="calendar-legend">
            <span class="legend-item"><i class="fas fa-circle" style="color: #3b82f6;"></i> Task</span>
            <span class="legend-item"><i class="fas fa-circle" style="color: #10b981;"></i> Done</span>
            <span class="legend-item"><i class="fas fa-circle" style="color: #ef4444;"></i> Absent</span>
        </div>


    </div>
    
    <div id="calendar" style="min-height: 750px;"></div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
  const calendarEl = document.getElementById('calendar');
  const calendar = new FullCalendar.Calendar(calendarEl, {
    initialView: 'dayGridMonth',
    headerToolbar: {
      left: 'prev,next today',
      center: 'title',
      right: 'dayGridMonth,dayGridWeek,listMonth'
    },
    events: window.BASE_URL + '/employee/calendar_data.php',
    dayMaxEvents: 3,
    eventDidMount: function(info) {
        // Add data-type for custom styling if we passed it in data.php
        if (info.event.extendedProps.type) {
            info.el.setAttribute('data-type', info.event.extendedProps.type);
        }
    },
    eventClick: function(info) {
      if (info.event.url && !info.event.extendedProps.type) {
        info.jsEvent.preventDefault();
        window.location.href = info.event.url;
        return false;
      }
      
      let msg = info.event.title + '\nDate: ' + info.event.start.toLocaleDateString();
      alert(msg);
    },
    height: 'auto',

    themeSystem: 'standard'
  });
  calendar.render();
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
