async function checkHealth() {
  const badge = document.getElementById('dbStatusBadge');
  try {
    const res = await fetch('/health');
    const data = await res.json();
    if (res.ok && data.status === 'ok') {
      badge.className = 'badge badge-ok';
      badge.textContent = `PostgreSQL Connected (${data.database})`;
    } else {
      badge.className = 'badge badge-err';
      badge.textContent = 'PostgreSQL Disconnected';
    }
  } catch {
    badge.className = 'badge badge-err';
    badge.textContent = 'Server Unreachable';
  }
}

function showAlert(message, isError = false) {
  const el = document.getElementById('profileAlert');
  el.style.display = 'block';
  el.className = `alert ${isError ? 'badge-err' : 'badge-ok'}`;
  el.textContent = message;
}

async function loadAdminProfile() {
  try {
    const res = await fetch('/api/admin/profile');
    const data = await res.json();
    if (!res.ok) {
      showAlert(data.error || 'Failed to load admin profile.', true);
      return;
    }
    const p = data.profile;
    document.getElementById('full_name').value = p.full_name || '';
    document.getElementById('email').value = p.email || '';
    document.getElementById('designation').value = p.designation || '';
    document.getElementById('department').value = p.department || '';
    document.getElementById('assigned_region').value = p.assigned_region || '';
    document.getElementById('access_level').value = p.access_level || 'coordinator';
    document.getElementById('phone').value = p.phone || '';
    document.getElementById('office_phone').value = p.office_phone || '';
    document.getElementById('bio').value = p.bio || '';
  } catch (err) {
    showAlert('Unable to reach /api/admin/profile.', true);
  }
}

async function loadDashboard() {
  try {
    const res = await fetch('/api/admin/dashboard');
    const data = await res.json();
    if (!res.ok) return;

    const s = data.stats;
    document.getElementById('statVolunteers').textContent = s.volunteers;
    document.getElementById('statHomes').textContent = s.homes;
    document.getElementById('statPendingHomes').textContent = s.pending_homes;
    document.getElementById('statVisits').textContent = s.visits;
    document.getElementById('statPendingVisits').textContent = s.pending_visits;
    document.getElementById('statLogs').textContent = s.activity_logs;

    const tbody = document.getElementById('recentVisitsBody');
    if (!data.recent_visits.length) {
      tbody.innerHTML = '<tr><td colspan="5">No visit schedules yet.</td></tr>';
      return;
    }
    tbody.innerHTML = data.recent_visits
      .map(
        (v) => `
        <tr>
          <td>${escapeHtml(v.volunteer_name)}</td>
          <td>${escapeHtml(v.home_name)}</td>
          <td>${escapeHtml(String(v.scheduled_date).slice(0, 10))}</td>
          <td>${escapeHtml(v.activity_type)}</td>
          <td><span class="badge badge-ok">${escapeHtml(v.status)}</span></td>
        </tr>`
      )
      .join('');
  } catch {
    // Handled by DB health badge
  }
}

function escapeHtml(str) {
  return String(str)
    .replaceAll('&', '&amp;')
    .replaceAll('<', '&lt;')
    .replaceAll('>', '&gt;')
    .replaceAll('"', '&quot;')
    .replaceAll("'", '&#39;');
}

document.getElementById('adminProfileForm').addEventListener('submit', async (e) => {
  e.preventDefault();
  const payload = {
    full_name: document.getElementById('full_name').value,
    phone: document.getElementById('phone').value,
    designation: document.getElementById('designation').value,
    department: document.getElementById('department').value,
    assigned_region: document.getElementById('assigned_region').value,
    access_level: document.getElementById('access_level').value,
    office_phone: document.getElementById('office_phone').value,
    bio: document.getElementById('bio').value,
  };

  try {
    const res = await fetch('/api/admin/profile', {
      method: 'PUT',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(payload),
    });
    const data = await res.json();
    if (!res.ok) {
      showAlert(data.error || 'Could not update profile.', true);
      return;
    }
    showAlert(data.message || 'Admin profile saved.');
  } catch {
    showAlert('Network error while saving admin profile.', true);
  }
});

checkHealth();
loadAdminProfile();
loadDashboard();
