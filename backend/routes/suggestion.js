const express = require('express');
const router = express.Router();

router.post('/suggestion', (req, res) => {

    const suggestions = {
        "Paracetamol": "Vitamin C",
        "Ibuprofen": "Paracetamol"
    };

    const { drugName } = req.body;

    const alternative = suggestions[drugName];

    if (alternative) {
        return res.json({
            alternative
        });
    }

    res.json({
        message: "Không có gợi ý"
    });
});

module.exports = router;