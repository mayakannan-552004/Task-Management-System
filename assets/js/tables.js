/**
 * Data tables - search, filters, bulk delete, modals, export
 */
(function () {
  'use strict';

  function getSubmitUrl(form) {
    if (!form || !form.action) return '';
    var action = form.getAttribute('action') || form.action;
    if (action.indexOf('http') === 0) return action;
    if (action.indexOf('/') === 0) return window.location.origin + action;
    return window.location.origin + (window.BASE_URL || '') + action;
  }
  function submitForm(form, fd, onSuccess) {
    var url = getSubmitUrl(form);
    if (!url) { alert('Invalid form action'); return; }
    fetch(url, { method: 'POST', body: fd, credentials: 'same-origin' })
      .then(function (r) { return r.text(); })
      .then(function (text) {
        text = (text || '').trim();
        try {
          var data = JSON.parse(text);
          if (data.success) { if (onSuccess) onSuccess(); else location.reload(); }
          else alert(data.message || 'Error');
        } catch (e) {
          if (text.indexOf('<!') === 0) alert('Server error. Please refresh and login again.');
          else if (text.indexOf('{') === 0) alert('Invalid response');
          else alert(text ? ('Error: ' + text.substring(0, 80)) : 'Invalid response. Check if you are logged in.');
        }
      })
      .catch(function (err) { alert('Request failed: ' + (err.message || 'Network error')); });
  }

  // Employee Directory (Grid)
  const empGrid = document.getElementById('employeesGrid');
  const searchEmployees = document.getElementById('searchEmployees');
  if (empGrid && searchEmployees) {
    searchEmployees.addEventListener('input', function () {
      const q = this.value.toLowerCase();
      const cards = empGrid.querySelectorAll('.employee-card');
      cards.forEach(card => {
        const searchText = card.dataset.search || '';
        card.style.display = searchText.includes(q) ? '' : 'none';
      });

      // Handle empty state
      const visibleCards = empGrid.querySelectorAll('.employee-card[style=""]').length;
      const emptyState = empGrid.querySelector('.empty-state');
      if (emptyState) {
        emptyState.style.display = (visibleCards === 0 && q !== '') ? '' : 'none';
      }
    });

    // Single Delete from card
    empGrid.addEventListener('click', function (e) {
      if (e.target.closest('.delete-employee')) {
        const btn = e.target.closest('.delete-employee');
        const id = btn.dataset.id;
        if (!id) return;
        if (!confirm('Are you sure you want to delete this employee?')) return;

        const fd = new FormData();
        fd.append('ids[]', id);
        fetch((window.BASE_URL || '') + '/admin/employee_delete.php', { method: 'POST', body: fd })
          .then(r => r.json())
          .then(data => {
            if (data.success) location.reload();
            else alert(data.message || 'Error');
          });
      }
    });
  }

  // Task table
  const taskTable = document.getElementById('tasksTable');
  if (taskTable) {
    const search = document.getElementById('searchTasks');
    if (search) {
      search.addEventListener('input', filterTable(taskTable, search, [1, 2]));
    }
    const fStatus = document.getElementById('filterStatus');
    const fPriority = document.getElementById('filterPriority');
    if (fStatus) fStatus.addEventListener('change', function () { applyFilters(); });
    if (fPriority) fPriority.addEventListener('change', function () { applyFilters(); });
    function applyFilters() {
      const q = new URLSearchParams();
      if (fStatus && fStatus.value) q.set('status', fStatus.value);
      if (fPriority && fPriority.value) q.set('priority', fPriority.value);
      window.location = (window.BASE_URL || '') + '/admin/tasks.php?' + q.toString();
    }
    bulkSelect(taskTable, 'selectAllTasks', 'row-select', 'bulkDeleteTasks');
    bulkDelete('bulkDeleteTasks', 'row-select', (window.BASE_URL || '') + '/admin/task_delete.php', function () {
      location.reload();
    });
  }

  // Attendance month/year filter
  const attMonth = document.getElementById('attMonth');
  const attYear = document.getElementById('attYear');
  if (attMonth && attYear) {
    [attMonth, attYear].forEach(function (el) {
      if (el) el.addEventListener('change', function () {
        window.location = (window.BASE_URL || '') + '/admin/attendance.php?month=' + attMonth.value + '&year=' + attYear.value;
      });
    });
  }

  // Payroll month/year filter
  const payMonth = document.getElementById('payMonth');
  const payYear = document.getElementById('payYear');
  if (payMonth && payYear) {
    [payMonth, payYear].forEach(function (el) {
      if (el) el.addEventListener('change', function () {
        window.location = (window.BASE_URL || '') + '/admin/payroll.php?month=' + payMonth.value + '&year=' + payYear.value;
      });
    });
  }

  function filterTable(table, input, colIndices) {
    return function () {
      const q = (input.value || '').toLowerCase();
      const rows = table.querySelectorAll('tbody tr');
      rows.forEach(function (tr) {
        if (tr.querySelector('.empty-row')) return;
        const cells = tr.querySelectorAll('td');
        let match = false;
        colIndices.forEach(function (i) {
          if (cells[i] && cells[i].textContent.toLowerCase().indexOf(q) >= 0) match = true;
        });
        tr.style.display = match || !q ? '' : 'none';
      });
    };
  }

  function bulkSelect(table, selectAllId, rowClass, bulkBtnId) {
    if (!table) return;
    const selectAll = document.getElementById(selectAllId);
    const bulkBtn = document.getElementById(bulkBtnId);
    const rows = table.querySelectorAll('tbody .row-select');
    if (selectAll) {
      selectAll.addEventListener('change', function () {
        rows.forEach(function (cb) { cb.checked = selectAll.checked; });
        if (bulkBtn) bulkBtn.style.display = Array.from(rows).some(function (c) { return c.checked; }) ? '' : 'none';
      });
    }
    rows.forEach(function (cb) {
      cb.addEventListener('change', function () {
        const any = Array.from(rows).some(function (c) { return c.checked; });
        if (selectAll) selectAll.checked = any && Array.from(rows).every(function (c) { return c.checked; });
        if (bulkBtn) bulkBtn.style.display = any ? '' : 'none';
      });
    });
  }

  function bulkDelete(btnId, rowClass, url, onSuccess) {
    const btn = document.getElementById(btnId);
    if (!btn) return;
    btn.addEventListener('click', function () {
      const ids = Array.from(document.querySelectorAll('.' + rowClass + ':checked')).map(function (c) { return c.value; });
      if (ids.length === 0) return;
      if (!confirm('Delete ' + ids.length + ' selected item(s)?')) return;
      const fd = new FormData();
      ids.forEach(function (id) { fd.append('ids[]', id); });
      fetch(url, { method: 'POST', body: fd })
        .then(function (r) { return r.json(); })
        .then(function (data) {
          if (data.success) onSuccess();
          else alert(data.message || 'Error');
        });
    });
  }

  // Employee modal - add/edit
  const modalEmp = document.getElementById('modalEmployee');
  const formEmp = document.getElementById('formEmployee');
  if (formEmp) {
    formEmp.addEventListener('submit', function (e) {
      e.preventDefault();
      var fd = new FormData(formEmp);
      submitForm(formEmp, fd);
    });
  }
  document.querySelectorAll('.edit-employee').forEach(function (btn) {
    btn.addEventListener('click', function () {
      document.getElementById('modalEmployeeTitle').textContent = 'Edit Employee';
      document.getElementById('employeeId').value = this.dataset.id;
      document.getElementById('emp_full_name').value = this.dataset.name;
      document.getElementById('emp_employee_id').value = this.dataset.empid || '';
      document.getElementById('emp_email').value = this.dataset.email;
      document.getElementById('emp_department_id').value = this.dataset.department || '';
      document.getElementById('emp_position').value = this.dataset.position || '';
      document.getElementById('emp_password').required = false;
      document.getElementById('empPasswordGroup').querySelector('input').placeholder = 'Leave blank to keep current';
      modalEmp && modalEmp.classList.add('active');
    });
  });
  var addEmpBtn = document.getElementById('addEmployeeBtn');
  if (addEmpBtn) addEmpBtn.addEventListener('click', function () {
    document.getElementById('modalEmployeeTitle').textContent = 'Add Employee';
    var f = document.getElementById('formEmployee');
    if (f) f.reset();
    var eid = document.getElementById('employeeId');
    if (eid) eid.value = '';
    var pw = document.getElementById('emp_password');
    if (pw) { pw.required = true; pw.placeholder = ''; }
  });

  // Task modal
  const formTask = document.getElementById('formTask');
  if (formTask) {
    formTask.addEventListener('submit', function (e) {
      e.preventDefault();
      var fd = new FormData(formTask);
      submitForm(formTask, fd);
    });
  }
  document.querySelectorAll('.edit-task').forEach(function (btn) {
    btn.addEventListener('click', function () {
      document.getElementById('taskId').value = this.dataset.id || '';
      document.getElementById('task_title').value = this.dataset.title || '';
      document.getElementById('task_assigned_to').value = this.dataset.assigned || '';
      document.getElementById('task_priority').value = this.dataset.priority || 'medium';
      var statusEl = document.getElementById('task_status');
      if (statusEl) statusEl.value = this.dataset.status || 'pending';
      document.getElementById('task_deadline').value = this.dataset.deadline || '';
      var desc = document.getElementById('task_description');
      if (desc) desc.value = (this.dataset.description || '').replace(/&quot;/g, '"');
      document.getElementById('modalTask').classList.add('active');
    });
  });

  // Attendance modal
  const formAtt = document.getElementById('formAttendance');
  if (formAtt) {
    formAtt.addEventListener('submit', function (e) {
      e.preventDefault();
      var fd = new FormData(formAtt);
      submitForm(formAtt, fd);
    });
  }
  document.querySelectorAll('.edit-attendance').forEach(function (btn) {
    btn.addEventListener('click', function () {
      document.getElementById('attId').value = this.dataset.id || '';
      document.getElementById('att_date').value = this.dataset.date || '';
      document.getElementById('att_user_id').value = this.dataset.user || '';
      document.getElementById('att_status').value = this.dataset.status || 'present';
      document.getElementById('att_check_in').value = (this.dataset.checkin || '').substr(0, 5);
      document.getElementById('att_check_out').value = (this.dataset.checkout || '').substr(0, 5);
      document.getElementById('att_notes').value = this.dataset.notes || '';
      document.getElementById('modalAttendance').classList.add('active');
    });
  });
  var addAttBtn = document.getElementById('addAttendanceBtn');
  if (addAttBtn) addAttBtn.addEventListener('click', function () {
    document.getElementById('formAttendance').reset();
    document.getElementById('attId').value = '';
  });

  // Payroll modal - net salary auto
  const baseEl = document.getElementById('pay_base_salary');
  const bonusEl = document.getElementById('pay_bonus');
  const dedEl = document.getElementById('pay_deductions');
  const netEl = document.getElementById('pay_net_display');
  function updateNet() {
    if (!netEl) return;
    const base = parseFloat(baseEl && baseEl.value) || 0;
    const bonus = parseFloat(bonusEl && bonusEl.value) || 0;
    const ded = parseFloat(dedEl && dedEl.value) || 0;
    netEl.value = Math.max(0, base + bonus - ded).toFixed(2);
  }
  [baseEl, bonusEl, dedEl].forEach(function (el) {
    if (el) el.addEventListener('input', updateNet);
  });

  const formPayroll = document.getElementById('formPayroll');
  if (formPayroll) {
    formPayroll.addEventListener('submit', function (e) {
      e.preventDefault();
      var fd = new FormData(formPayroll);
      submitForm(formPayroll, fd);
    });
  }
  document.querySelectorAll('.edit-payroll').forEach(function (btn) {
    btn.addEventListener('click', function () {
      document.getElementById('payrollId').value = this.dataset.id || '';
      var uid = document.getElementById('pay_user_id');
      if (uid) { uid.value = this.dataset.user || ''; }
      document.getElementById('pay_month').value = this.dataset.month || '';
      document.getElementById('pay_year').value = this.dataset.year || '';
      document.getElementById('pay_base_salary').value = this.dataset.base || 0;
      document.getElementById('pay_bonus').value = this.dataset.bonus || 0;
      document.getElementById('pay_deductions').value = this.dataset.deductions || 0;
      var isPaid = this.dataset.status === 'paid';
      var chk = document.getElementById('pay_status_paid');
      if (chk) { chk.checked = isPaid; }
      updateNet();
      document.getElementById('modalPayroll').classList.add('active');
    });
  });
  var addPayBtn = document.getElementById('addPayrollBtn');
  if (addPayBtn) addPayBtn.addEventListener('click', function () {
    const form = document.getElementById('formPayroll');
    if (form) form.reset();
    const pid = document.getElementById('payrollId');
    if (pid) pid.value = '';
    const uid = document.getElementById('pay_user_id');
    if (uid) uid.disabled = false;
    updateNet();
  });

  // My tasks search
  const searchMyTasks = document.getElementById('searchMyTasks');
  const myTasksTable = document.getElementById('myTasksTable');
  if (searchMyTasks && myTasksTable) {
    searchMyTasks.addEventListener('input', filterTable(myTasksTable, searchMyTasks, [0]));
  }
})();
