# TEST CASE WEBSITE CẢNH BÁO CHỐNG CHỈ ĐỊNH THUỐC

---

## TC01 - Kiểm tra nhập thuốc hợp lệ

### Input
- Thuốc: Aspirin
- Bệnh nền: Viêm loét dạ dày

### Expected Result
- Hệ thống hiển thị cảnh báo chống chỉ định.

---

## TC02 - Kiểm tra thuốc không chống chỉ định

### Input
- Thuốc: Paracetamol
- Bệnh nền: Cảm cúm

### Expected Result
- Hệ thống hiển thị:
"Không phát hiện chống chỉ định"

---

## TC03 - Kiểm tra bỏ trống tên thuốc

### Input
- Thuốc: để trống
- Bệnh nền: Tiểu đường

### Expected Result
- Hiển thị lỗi:
"Vui lòng nhập tên thuốc"

---

## TC04 - Kiểm tra bỏ trống bệnh nền

### Input
- Thuốc: Aspirin
- Bệnh nền: để trống

### Expected Result
- Hiển thị lỗi:
"Vui lòng nhập bệnh nền"

---

## TC05 - Kiểm tra tìm kiếm thuốc không tồn tại

### Input
- Thuốc: ABCXYZ
- Bệnh nền: Tim mạch

### Expected Result
- Hiển thị:
"Không tìm thấy thuốc"

---

## TC06 - Kiểm tra đăng nhập đúng

### Input
- Email đúng
- Password đúng

### Expected Result
- Đăng nhập thành công.

---

## TC07 - Kiểm tra đăng nhập sai mật khẩu

### Input
- Email đúng
- Password sai

### Expected Result
- Hiển thị:
"Sai tài khoản hoặc mật khẩu"

---

## TC08 - Kiểm tra lưu lịch sử tra cứu

### Input
- Người dùng tra cứu thuốc

### Expected Result
- Hệ thống lưu lịch sử thành công.