const express = require("express");
const router = express.Router();

router.post("/orders", (req, res) => {

    const order = req.body;

    res.json({
        message: "Đặt hàng thành công",
        data: order
    });

});

module.exports = router;