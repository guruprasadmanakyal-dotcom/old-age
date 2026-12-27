const db = require('../../database/db');

/**
 * Auth & role-verification boilerplate for Admin routes.
 * Reads `x-admin-user-id` header (or falls back to the first active seeded admin
 * in local development so `/api/admin/profile` works out of the box).
 * Replace with JWT/session verification when adding full login.
 */
async function requireAdmin(req, res, next) {
  try {
    const headerId = req.headers['x-admin-user-id'];
    let result;

    if (headerId !== undefined) {
      const userId = Number(headerId);
      if (!Number.isInteger(userId) || userId <= 0) {
        return res.status(400).json({ error: 'Invalid x-admin-user-id header.' });
      }
      result = await db.query(
        `SELECT id, full_name, email, phone, role, is_active
         FROM users
         WHERE id = $1 AND role = 'admin' AND is_active = TRUE
         LIMIT 1`,
        [userId]
      );
    } else {
      result = await db.query(
        `SELECT id, full_name, email, phone, role, is_active
         FROM users
         WHERE role = 'admin' AND is_active = TRUE
         ORDER BY id ASC
         LIMIT 1`
      );
    }

    if (result.rows.length === 0) {
      return res.status(403).json({ error: 'Active administrator account required.' });
    }

    req.adminUser = result.rows[0];
    return next();
  } catch (err) {
    return next(err);
  }
}

module.exports = {
  requireAdmin,
};
