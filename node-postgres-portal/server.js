require('dotenv').config();
const path = require('path');
const express = require('express');
const cors = require('cors');

const healthRoutes = require('./src/routes/healthRoutes');
const adminRoutes = require('./src/routes/adminRoutes');

const app = express();
const PORT = Number(process.env.PORT || 3000);

app.use(cors());
app.use(express.json());
app.use(express.static(path.join(__dirname, 'public')));

app.use('/health', healthRoutes);
app.use('/api/admin', adminRoutes);

app.use((err, req, res, next) => {
  console.error('Server error:', err);
  res.status(500).json({ error: 'Internal server error', detail: err.message });
});

app.listen(PORT, () => {
  console.log(`Old Age Home Portal server listening on http://localhost:${PORT}`);
});
