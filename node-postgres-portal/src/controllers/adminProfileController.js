const db = require('../../database/db');

const VALID_ACCESS_LEVELS = new Set(['super_admin', 'coordinator']);

async function getAdminProfile(req, res, next) {
  try {
    const userId = req.adminUser.id;
    const result = await db.query(
      `SELECT u.id AS user_id, u.full_name, u.email, u.phone, u.role, u.is_active, u.created_at,
              ap.designation, ap.department, ap.assigned_region, ap.access_level,
              ap.office_phone, ap.bio, ap.last_login_at, ap.updated_at
       FROM users u
       LEFT JOIN admin_profiles ap ON ap.user_id = u.id
       WHERE u.id = $1 AND u.role = 'admin'
       LIMIT 1`,
      [userId]
    );

    if (result.rows.length === 0) {
      return res.status(404).json({ error: 'Admin profile not found.' });
    }

    return res.json({ profile: result.rows[0] });
  } catch (err) {
    return next(err);
  }
}

async function updateAdminProfile(req, res, next) {
  const client = await db.pool.connect();
  try {
    const userId = req.adminUser.id;
    const {
      full_name,
      phone,
      designation,
      department,
      assigned_region,
      access_level,
      office_phone,
      bio,
    } = req.body || {};

    if (!full_name || typeof full_name !== 'string' || !full_name.trim()) {
      return res.status(400).json({ error: 'full_name is required.' });
    }
    if (!designation || typeof designation !== 'string' || !designation.trim()) {
      return res.status(400).json({ error: 'designation is required.' });
    }

    const level = access_level || 'coordinator';
    if (!VALID_ACCESS_LEVELS.has(level)) {
      return res.status(400).json({ error: 'access_level must be super_admin or coordinator.' });
    }

    await client.query('BEGIN');

    await client.query(
      `UPDATE users
       SET full_name = $1,
           phone = COALESCE(NULLIF($2, ''), phone)
       WHERE id = $3 AND role = 'admin'`,
      [full_name.trim(), typeof phone === 'string' ? phone.trim() : '', userId]
    );

    await client.query(
      `INSERT INTO admin_profiles
         (user_id, designation, department, assigned_region, access_level, office_phone, bio, updated_at)
       VALUES ($1, $2, $3, $4, $5, $6, $7, NOW())
       ON CONFLICT (user_id) DO UPDATE SET
         designation = EXCLUDED.designation,
         department = EXCLUDED.department,
         assigned_region = EXCLUDED.assigned_region,
         access_level = EXCLUDED.access_level,
         office_phone = EXCLUDED.office_phone,
         bio = EXCLUDED.bio,
         updated_at = NOW()`,
      [
        userId,
        designation.trim(),
        (department || 'Operations').trim(),
        (assigned_region || 'All Regions').trim(),
        level,
        (office_phone || '').trim(),
        (bio || '').trim(),
      ]
    );

    const updated = await client.query(
      `SELECT u.id AS user_id, u.full_name, u.email, u.phone, u.role, u.is_active, u.created_at,
              ap.designation, ap.department, ap.assigned_region, ap.access_level,
              ap.office_phone, ap.bio, ap.last_login_at, ap.updated_at
       FROM users u
       JOIN admin_profiles ap ON ap.user_id = u.id
       WHERE u.id = $1`,
      [userId]
    );

    await client.query('COMMIT');
    return res.json({ message: 'Admin profile updated.', profile: updated.rows[0] });
  } catch (err) {
    await client.query('ROLLBACK').catch(() => {});
    return next(err);
  } finally {
    client.release();
  }
}

async function getAdminDashboardStats(req, res, next) {
  try {
    const [countsResult, recentVisitsResult] = await Promise.all([
      db.query(`
        SELECT
          (SELECT COUNT(*)::int FROM users WHERE role = 'volunteer') AS volunteers,
          (SELECT COUNT(*)::int FROM old_age_homes) AS homes,
          (SELECT COUNT(*)::int FROM old_age_homes WHERE verification_status = 'pending') AS pending_homes,
          (SELECT COUNT(*)::int FROM visit_schedules) AS visits,
          (SELECT COUNT(*)::int FROM visit_schedules WHERE status = 'pending') AS pending_visits,
          (SELECT COUNT(*)::int FROM activity_logs) AS activity_logs
      `),
      db.query(`
        SELECT vs.id, vs.scheduled_date, vs.time_slot, vs.activity_type, vs.status,
               u.full_name AS volunteer_name, h.home_name
        FROM visit_schedules vs
        JOIN users u ON u.id = vs.volunteer_id
        JOIN old_age_homes h ON h.id = vs.home_id
        ORDER BY vs.scheduled_date DESC, vs.id DESC
        LIMIT 5
      `),
    ]);

    return res.json({
      stats: countsResult.rows[0],
      recent_visits: recentVisitsResult.rows,
    });
  } catch (err) {
    return next(err);
  }
}

module.exports = {
  getAdminProfile,
  updateAdminProfile,
  getAdminDashboardStats,
};
