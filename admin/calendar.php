<?php
$pageTitle = 'Organization Calendar';
require_once __DIR__ . '/includes/header.php';
?>

<!-- FullCalendar CDN -->
<script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.8/index.global.min.js"></script>
<!-- Enhanced Calendar CSS -->
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/calendar-enhanced.css">

<div class="calendar-container card glass">
    <div class="calendar-header-pro">
        <div class="header-left">
            <h3>Team Schedule</h3>
            <p class="muted" style="font-size: 0.85rem; margin-top: 4px;">Monitor all tasks and approved employee leaves</p>
        </div>
        <div class="calendar-legend">
            <span class="legend-item"><i class="fas fa-circle" style="color: #3b82f6;"></i> Task</span>
            <span class="legend-item"><i class="fas fa-circle" style="color: #10b981;"></i> Done</span>
            <span class="legend-item"><i class="fas fa-circle" style="color: #ef4444;"></i> Absent</span>
        </div>

    </div>
    
    <div id="calendar" style="min-height: 800px;"></div>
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
    events: window.BASE_URL + '/admin/calendar_data.php',
    dayMaxEvents: 4,
    eventDidMount: function(info) {
        if (info.event.extendedProps.type) {
            info.el.setAttribute('data-type', info.event.extendedProps.type);
        }
    },
    eventClick: function(info) {
      if (info.event.url) {
        info.jsEvent.preventDefault();
        window.location.href = info.event.url;
        return false;
      }
      
      const p = info.event.extendedProps;
      if (p.type === 'leave') {
        alert('🏖️ LEAVE: ' + p.emp + '\nDate: ' + info.event.start.toLocaleDateString());
      }
    },
    height: 'auto',
    themeSystem: 'standard'
  });
  calendar.render();
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
