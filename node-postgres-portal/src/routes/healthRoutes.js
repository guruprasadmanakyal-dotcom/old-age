const express = require('express');
const db = require('../../database/db');

const router = express.Router();

router.get('/', async (req, res) => {
  try {
    const info = await db.testConnection();
    return res.json({
      status: 'ok',
      database: info.database_name,
      server_time: info.server_time,
    });
  } catch (err) {
    return res.status(503).json({
      status: 'error',
      message: 'PostgreSQL connection failed',
      detail: err.message,
    });
  }
});

module.exports = router;
