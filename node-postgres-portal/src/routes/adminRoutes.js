const express = require('express');
const { requireAdmin } = require('../middleware/auth');
const {
  getAdminProfile,
  updateAdminProfile,
  getAdminDashboardStats,
} = require('../controllers/adminProfileController');

const router = express.Router();

router.use(requireAdmin);

router.get('/profile', getAdminProfile);
router.put('/profile', updateAdminProfile);
router.get('/dashboard', getAdminDashboardStats);

module.exports = router;
