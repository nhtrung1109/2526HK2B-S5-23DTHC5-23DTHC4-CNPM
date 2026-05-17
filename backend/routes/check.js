const express = require('express');
const router = express.Router();

const contraindications = [
    {
        drug: "Paracetamol",
        disease: "Gan",
        warning: "Không dùng cho bệnh nhân suy gan"
    },
    {
        drug: "Ibuprofen",
        disease: "Dạ dày",
        warning: "Có thể gây xuất huyết dạ dày"
    }
];

router.post('/check', (req, res) => {
    const { drugName, diseaseName } = req.body;

    const result = contraindications.find(
        item =>
            item.drug.toLowerCase() === drugName.toLowerCase() &&
            item.disease.toLowerCase() === diseaseName.toLowerCase()
    );

    if (result) {
        return res.json({
            status: "warning",
            message: result.warning
        });
    }

    res.json({
        status: "safe",
        message: "Thuốc an toàn"
    });
});

module.exports = router;