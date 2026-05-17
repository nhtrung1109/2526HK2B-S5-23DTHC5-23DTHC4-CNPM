const express = require('express');
const app = express();

app.use(express.json());

const checkRoute = require('./routes/check');

app.use('/api', checkRoute);

app.listen(3000, () => {
    console.log('Server running');
});