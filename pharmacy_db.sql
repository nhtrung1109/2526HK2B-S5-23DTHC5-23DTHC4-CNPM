-- =====================================================
-- SmartPharmacy - Hệ Thống Gợi Ý Thuốc Thông Minh
-- Database: pharmacy_db
-- Tạo ngày: 2026
-- =====================================================

CREATE DATABASE IF NOT EXISTS `pharmacy_db`
  DEFAULT CHARACTER SET utf8mb4
  DEFAULT COLLATE utf8mb4_unicode_ci;

USE `pharmacy_db`;

-- Tắt kiểm tra khóa ngoại để có thể DROP / CREATE bảng không bị lỗi ràng buộc
SET FOREIGN_KEY_CHECKS = 0;

-- =====================================================
-- XÓA BẢNG CŨ (Nếu có)
-- =====================================================
DROP TABLE IF EXISTS `order_items`;
DROP TABLE IF EXISTS `orders`;
DROP TABLE IF EXISTS `symptom_disease`;
DROP TABLE IF EXISTS `disease_medicine`;
DROP TABLE IF EXISTS `users`;
DROP TABLE IF EXISTS `symptoms`;
DROP TABLE IF EXISTS `diseases`;
DROP TABLE IF EXISTS `medicines`;

-- =====================================================
-- BẢNG: users (Người dùng)
-- =====================================================
CREATE TABLE `users` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `username` VARCHAR(100) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `email` VARCHAR(150) NOT NULL UNIQUE,
  `role` ENUM('admin','pharmacist','customer') NOT NULL DEFAULT 'customer',
  `full_name` VARCHAR(200) DEFAULT NULL,
  `phone` VARCHAR(20) DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- BẢNG: orders (Đơn hàng / Hóa đơn)
-- =====================================================
CREATE TABLE `orders` (
  `id`               INT AUTO_INCREMENT PRIMARY KEY,
  `invoice_code`     VARCHAR(20) NOT NULL UNIQUE,
  `pharmacist_id`    INT NOT NULL,
  `customer_name`    VARCHAR(200) DEFAULT 'Khách lẻ',
  `customer_phone`   VARCHAR(20) DEFAULT NULL,
  `symptoms_note`    TEXT DEFAULT NULL,
  `disease_note`     TEXT DEFAULT NULL,
  `total_amount`     DECIMAL(15,2) NOT NULL DEFAULT 0,
  `discount_amount`  DECIMAL(15,2) NOT NULL DEFAULT 0,
  `final_amount`     DECIMAL(15,2) NOT NULL DEFAULT 0,
  `payment_method`   ENUM('cash','transfer') DEFAULT 'cash',
  `status`           ENUM('pending','completed','cancelled') DEFAULT 'completed',
  `note`             TEXT DEFAULT NULL,
  `created_at`       TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`pharmacist_id`) REFERENCES `users`(`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- BẢNG: order_items (Chi tiết đơn hàng)
-- =====================================================
CREATE TABLE `order_items` (
  `id`           INT AUTO_INCREMENT PRIMARY KEY,
  `order_id`     INT NOT NULL,
  `medicine_id`  INT NOT NULL,
  `medicine_name` VARCHAR(200) NOT NULL,
  `unit_price`   DECIMAL(12,2) NOT NULL,
  `quantity`     INT NOT NULL DEFAULT 1,
  `subtotal`     DECIMAL(15,2) NOT NULL,
  FOREIGN KEY (`order_id`) REFERENCES `orders`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`medicine_id`) REFERENCES `medicines`(`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- BẢNG: symptoms (Triệu chứng)
-- =====================================================
CREATE TABLE `symptoms` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(200) NOT NULL UNIQUE,
  `description` TEXT DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- BẢNG: diseases (Bệnh lý)
-- =====================================================
CREATE TABLE `diseases` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(200) NOT NULL UNIQUE,
  `description` TEXT DEFAULT NULL,
  `severity` ENUM('nhẹ','trung bình','nặng') DEFAULT 'nhẹ',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- BẢNG: medicines (Thuốc)
-- =====================================================
CREATE TABLE `medicines` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(200) NOT NULL,
  `active_ingredient` VARCHAR(300) NOT NULL,
  `dosage` VARCHAR(200) DEFAULT NULL,
  `usage_instruction` TEXT DEFAULT NULL,
  `side_effects` TEXT DEFAULT NULL,
  `price` DECIMAL(12,2) NOT NULL DEFAULT 0,
  `stock_quantity` INT NOT NULL DEFAULT 0,
  `manufacturer` VARCHAR(200) DEFAULT NULL,
  `category` VARCHAR(100) DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- BẢNG: symptom_disease (Quan hệ triệu chứng - bệnh)
-- =====================================================
CREATE TABLE `symptom_disease` (
  `symptom_id` INT NOT NULL,
  `disease_id` INT NOT NULL,
  PRIMARY KEY (`symptom_id`, `disease_id`),
  FOREIGN KEY (`symptom_id`) REFERENCES `symptoms`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`disease_id`) REFERENCES `diseases`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- BẢNG: disease_medicine (Quan hệ bệnh - thuốc)
-- =====================================================
CREATE TABLE `disease_medicine` (
  `disease_id` INT NOT NULL,
  `medicine_id` INT NOT NULL,
  PRIMARY KEY (`disease_id`, `medicine_id`),
  FOREIGN KEY (`disease_id`) REFERENCES `diseases`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`medicine_id`) REFERENCES `medicines`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- DỮ LIỆU MẪU: users
-- Mật khẩu mặc định: password123 (đã hash bằng PHP password_hash)
-- =====================================================
INSERT INTO `users` (`username`, `password`, `email`, `role`, `full_name`, `phone`) VALUES
('admin',     '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin@smartpharmacy.vn',      'admin',      'Quản Trị Viên',   '0901234567'),
('pharmacist','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'pharmacist@smartpharmacy.vn', 'pharmacist', 'Nguyễn Thị Lan',  '0912345678'),
('customer',  '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'customer@gmail.com',          'customer',   'Trần Văn Minh',   '0923456789');

-- =====================================================
-- DỮ LIỆU MẪU: symptoms (30 triệu chứng phổ biến)
-- =====================================================
INSERT INTO `symptoms` (`name`, `description`) VALUES
('Sốt cao',                    'Nhiệt độ cơ thể trên 38.5°C'),
('Ho khan',                    'Ho không có đờm, thường do kích ứng họng'),
('Ho có đờm',                  'Ho kèm theo chất nhầy hoặc đờm'),
('Đau họng',                   'Cảm giác đau, rát hoặc khó nuốt ở họng'),
('Chảy nước mũi',              'Dịch chảy ra từ mũi, mũi bị nghẹt'),
('Nghẹt mũi',                  'Tắc nghẽn đường thở qua mũi'),
('Đau đầu',                    'Đau ở vùng đầu, trán, hoặc thái dương'),
('Mệt mỏi',                    'Cảm giác kiệt sức, thiếu năng lượng'),
('Đau cơ',                     'Đau nhức toàn thân hoặc từng cơ bắp'),
('Ớn lạnh',                    'Cảm giác lạnh run, da gà'),
('Buồn nôn',                   'Cảm giác muốn nôn, khó chịu ở dạ dày'),
('Nôn mửa',                    'Tống xuất nội dung dạ dày qua đường miệng'),
('Tiêu chảy',                  'Đi ngoài phân lỏng nhiều lần trong ngày'),
('Đau bụng',                   'Đau quặn hoặc đau âm ỉ ở vùng bụng'),
('Khó thở',                    'Cảm giác tức ngực, thở khó khăn'),
('Đau ngực',                   'Cảm giác đau, tức, hoặc thắt ở ngực'),
('Chóng mặt',                  'Cảm giác quay cuồng, mất thăng bằng'),
('Phát ban',                   'Nổi mẩn đỏ hoặc ban trên da'),
('Ngứa da',                    'Cảm giác ngứa ngáy khó chịu trên da'),
('Sưng họng',                  'Amidan hoặc họng bị sưng to'),
('Khàn giọng',                 'Giọng nói bị khàn hoặc mất tiếng'),
('Đau tai',                    'Đau ở một hoặc cả hai tai'),
('Chảy nước mắt',              'Mắt chảy nước nhiều, đỏ mắt'),
('Đau khớp',                   'Đau ở các khớp tay, chân, đầu gối'),
('Đổ mồ hôi ban đêm',         'Ra mồ hôi nhiều khi ngủ'),
('Mất khẩu vị',               'Không muốn ăn, chán ăn'),
('Táo bón',                    'Khó đi ngoài, phân cứng'),
('Đầy hơi',                    'Bụng căng tức, ợ hơi nhiều'),
('Đau lưng',                   'Đau vùng lưng dưới hoặc toàn lưng'),
('Khó ngủ',                    'Mất ngủ hoặc ngủ không sâu giấc');

-- =====================================================
-- DỮ LIỆU MẪU: diseases (15 bệnh lý phổ biến)
-- =====================================================
INSERT INTO `diseases` (`name`, `description`, `severity`) VALUES
('Cảm lạnh thông thường',       'Nhiễm virus đường hô hấp trên, thường do rhinovirus gây ra. Bệnh tự khỏi sau 7-10 ngày.',           'nhẹ'),
('Cúm (Influenza)',             'Bệnh nhiễm trùng virus cúm với triệu chứng nặng hơn cảm lạnh, cần theo dõi biến chứng.',           'trung bình'),
('Viêm họng cấp',               'Viêm nhiễm ở vùng họng và amidan, có thể do virus hoặc vi khuẩn liên cầu gây ra.',                'trung bình'),
('Viêm xoang',                  'Viêm niêm mạc các xoang cạnh mũi, thường sau cảm lạnh hoặc dị ứng.',                              'trung bình'),
('Viêm phế quản cấp',           'Viêm đường thở chính dẫn đến phổi, thường do virus, đôi khi do vi khuẩn.',                        'trung bình'),
('Tiêu chảy cấp',               'Rối loạn tiêu hóa cấp tính do nhiễm khuẩn, virus hoặc ngộ độc thực phẩm.',                        'trung bình'),
('Rối loạn tiêu hóa',           'Các vấn đề về tiêu hóa như đầy hơi, khó tiêu, táo bón, khó chịu dạ dày.',                        'nhẹ'),
('Dị ứng theo mùa',             'Phản ứng dị ứng với phấn hoa, bụi, hoặc các tác nhân môi trường theo mùa.',                       'nhẹ'),
('Mày đay (Nổi mề đay)',        'Phản ứng dị ứng của da biểu hiện bằng nốt sẩn, mảng đỏ, ngứa ngáy.',                              'nhẹ'),
('Đau nửa đầu (Migraine)',      'Đau đầu dữ dội, thường một bên, kèm theo buồn nôn và nhạy cảm với ánh sáng.',                     'trung bình'),
('Viêm tai giữa cấp',           'Viêm nhiễm ở tai giữa, phổ biến ở trẻ em, gây đau tai và giảm thính lực.',                        'trung bình'),
('Đau lưng cấp',                'Đau vùng thắt lưng do căng cơ, chấn thương, hoặc thoát vị đĩa đệm.',                              'trung bình'),
('Mất ngủ',                     'Khó đi vào giấc ngủ hoặc duy trì giấc ngủ, ảnh hưởng đến chất lượng cuộc sống.',                  'nhẹ'),
('Viêm kết mạc (Đau mắt đỏ)',   'Viêm màng kết mạc mắt do virus hoặc vi khuẩn, gây đỏ mắt và chảy nước mắt.',                     'nhẹ'),
('Sốt xuất huyết (Dengue)',     'Bệnh do virus Dengue truyền qua muỗi Aedes, cần theo dõi và điều trị kịp thời.',                   'nặng');

-- =====================================================
-- QUAN HỆ: symptom_disease
-- =====================================================
-- Cảm lạnh thông thường (id=1)
INSERT INTO `symptom_disease` VALUES (1,1),(3,1),(4,1),(5,1),(6,1),(7,1),(8,1),(10,1);
-- Cúm Influenza (id=2)
INSERT INTO `symptom_disease` VALUES (1,2),(2,2),(7,2),(8,2),(9,2),(10,2),(11,2),(25,2),(26,2);
-- Viêm họng cấp (id=3)
INSERT INTO `symptom_disease` VALUES (1,3),(4,3),(8,3),(20,3),(21,3),(26,3);
-- Viêm xoang (id=4)
INSERT INTO `symptom_disease` VALUES (5,4),(6,4),(7,4),(8,4),(22,4);
-- Viêm phế quản cấp (id=5)
INSERT INTO `symptom_disease` VALUES (2,5),(3,5),(8,5),(15,5),(16,5);
-- Tiêu chảy cấp (id=6)
INSERT INTO `symptom_disease` VALUES (11,6),(12,6),(13,6),(14,6),(8,6),(26,6);
-- Rối loạn tiêu hóa (id=7)
INSERT INTO `symptom_disease` VALUES (11,7),(14,7),(27,7),(28,7),(26,7);
-- Dị ứng theo mùa (id=8)
INSERT INTO `symptom_disease` VALUES (5,8),(6,8),(2,8),(18,8),(19,8),(23,8);
-- Mày đay (id=9)
INSERT INTO `symptom_disease` VALUES (18,9),(19,9),(8,9);
-- Đau nửa đầu Migraine (id=10)
INSERT INTO `symptom_disease` VALUES (7,10),(11,10),(17,10),(8,10);
-- Viêm tai giữa cấp (id=11)
INSERT INTO `symptom_disease` VALUES (1,11),(22,11),(8,11),(7,11);
-- Đau lưng cấp (id=12)
INSERT INTO `symptom_disease` VALUES (29,12),(9,12),(8,12);
-- Mất ngủ (id=13)
INSERT INTO `symptom_disease` VALUES (30,13),(7,13),(8,13);
-- Viêm kết mạc (id=14)
INSERT INTO `symptom_disease` VALUES (23,14),(19,14),(8,14);
-- Sốt xuất huyết (id=15)
INSERT INTO `symptom_disease` VALUES (1,15),(7,15),(9,15),(8,15),(14,15),(17,15),(24,15),(18,15);

-- =====================================================
-- DỮ LIỆU MẪU: medicines (30 loại thuốc)
-- =====================================================
INSERT INTO `medicines` (`name`,`active_ingredient`,`dosage`,`usage_instruction`,`side_effects`,`price`,`stock_quantity`,`manufacturer`,`category`) VALUES
('Paracetamol 500mg Stada',      'Paracetamol 500mg',                        '1-2 viên/lần, 3-4 lần/ngày',    'Uống sau ăn, cách nhau ít nhất 4-6 giờ. Không vượt quá 8 viên/ngày.',          'Hiếm gặp: phát ban, buồn nôn khi quá liều.',               2500,  500, 'Stada VN',         'Hạ sốt - Giảm đau'),
('Efferalgan 500mg (Sủi bọt)',   'Paracetamol 500mg',                        '1 viên sủi/lần, 3-4 lần/ngày',  'Hòa tan trong cốc nước (200ml), uống ngay sau khi viên tan hoàn toàn.',          'Hiếm gặp: phát ban da, buồn nôn.',                          5000,  200, 'UPSA Pháp',        'Hạ sốt - Giảm đau'),
('Ibuprofen 400mg Khánh Hội',    'Ibuprofen 400mg',                          '1 viên/lần, 3 lần/ngày',         'Uống sau bữa ăn hoặc cùng với thức ăn. Không dùng khi đói.',                    'Đau dạ dày, buồn nôn, khó chịu tiêu hóa.',                 4000,  300, 'Khánh Hội',        'Hạ sốt - Giảm đau - Chống viêm'),
('Amoxicillin 500mg Pymepharco', 'Amoxicillin 500mg',                        '1 viên/lần, 3 lần/ngày x 7 ngày','Uống đều đặn cách 8 giờ, không bỏ liều. Uống hết kháng sinh theo chỉ định.',   'Tiêu chảy, buồn nôn, phát ban. Hiếm: dị ứng nặng.',        8000,  150, 'Pymepharco',       'Kháng sinh'),
('Azithromycin 250mg Stella',    'Azithromycin 250mg',                       '2 viên/ngày 1 (ngày 1), 1 viên/ngày 2-5', 'Uống xa bữa ăn (1 giờ trước hoặc 2 giờ sau ăn). Uống cùng giờ mỗi ngày.', 'Buồn nôn, đau bụng, tiêu chảy, đau đầu.',                  15000, 100, 'Stella',           'Kháng sinh'),
('Clarithromycin 250mg',         'Clarithromycin 250mg',                     '1 viên/lần, 2 lần/ngày x 7 ngày','Có thể uống cùng hoặc không cùng thức ăn. Không nghiền viên.',                  'Rối loạn tiêu hóa, nhức đầu, thay đổi vị giác.',           12000,  80, 'Bidiphar',         'Kháng sinh'),
('Strepsils Thảo Mộc',           'Amylmetacresol, 2,4-dichlorobenzyl alcohol','Ngậm 1 viên, 2-3 giờ/lần',      'Ngậm tan chậm trong miệng. Không nuốt nguyên viên. Không dùng quá 8 viên/ngày.','Hiếm gặp: nhạy cảm với thành phần.',                        5000,  400, 'Reckitt (UK)',     'Đau họng'),
('Tyrozets Đau Họng',            'Tyrothricin, Benzocaine',                  'Ngậm 1 viên, 3-4 giờ/lần',      'Ngậm viên trong miệng, để tan hoàn toàn. Không ăn/uống trong 30 phút.',         'Có thể gây tê nhẹ miệng, hiếm gặp dị ứng.',                6000,  250, 'CHEFARO (NL)',     'Đau họng'),
('Xylomethazoline 0.1% Naphazolin','Xylometazoline HCl 0.1%',               'Nhỏ 2-3 giọt/lần, 2-3 lần/ngày','Xì mũi sạch trước khi nhỏ. Nghiêng đầu nhẹ sang bên. Không dùng quá 5-7 ngày.','Khô rát mũi nếu dùng quá liều hoặc kéo dài.',              15000, 200, 'OPV',              'Nghẹt mũi'),
('Loratadine 10mg OPV',          'Loratadine 10mg',                          '1 viên/ngày (uống sáng)',        'Uống cùng hoặc không cùng thức ăn. Uống vào buổi sáng để tránh buồn ngủ.',     'Hiếm: nhức đầu, buồn ngủ nhẹ, khô miệng.',                  3000, 350, 'OPV',              'Kháng histamine - Dị ứng'),
('Cetirizine 10mg Stada',        'Cetirizine HCl 10mg',                      '1 viên/ngày (uống tối)',         'Uống vào buổi tối trước khi ngủ (có thể gây buồn ngủ).',                        'Buồn ngủ, khô miệng, mệt mỏi.',                              3500, 300, 'Stada VN',         'Kháng histamine - Dị ứng'),
('Fexofenadine 120mg Telfast',   'Fexofenadine HCl 120mg',                  '1 viên/ngày',                    'Uống cùng nước lọc, tránh uống cùng nước bưởi ép.',                             'Nhức đầu, buồn nôn, chóng mặt (hiếm gặp).',                25000, 150, 'Sanofi',           'Kháng histamine - Dị ứng'),
('Vitamin C 500mg Upsa',         'Ascorbic Acid 500mg',                      '1 viên sủi/ngày',                'Hòa tan trong 200ml nước mát, uống ngay. Bổ sung vitamin C hàng ngày.',          'Hiếm: buồn nôn, tiêu chảy khi dùng liều cao.',               4000, 500, 'UPSA Pháp',        'Vitamin - Bổ sung'),
('Smecta (Bột tiêu chảy)',       'Diosmectite 3g',                           '1 gói/lần, 3 lần/ngày',          'Pha với 50ml nước hoặc thức ăn lỏng. Uống trước bữa ăn 30 phút.',               'Hiếm gặp: táo bón nhẹ.',                                    12000, 200, 'Beaufour Ipsen',   'Tiêu hóa - Tiêu chảy'),
('Oresol (Bù điện giải)',        'NaCl, KCl, Na Citrate, Glucose',           '1 gói/200ml nước/lần',           'Pha với 200ml nước đun sôi để nguội. Uống từng ngụm nhỏ thường xuyên.',         'Không có tác dụng phụ đáng kể khi dùng đúng liều.',           2000, 600, 'Dopharma',         'Bù điện giải'),
('Domperidone 10mg',             'Domperidone 10mg',                         '1 viên/lần, 3 lần/ngày trước ăn','Uống 15-30 phút trước bữa ăn. Không dùng quá 1 tuần không có chỉ định.',        'Đau đầu, khô miệng, hiếm: bất thường nhịp tim.',             5000, 180, 'Janssen',          'Tiêu hóa - Chống nôn'),
('Men vi sinh Lactobacillus Probio','Lactobacillus acidophilus, Bifidobacterium','1-2 gói/ngày',               'Uống sau bữa ăn. Có thể pha với nước ấm không quá 40°C.',                        'Không có tác dụng phụ đáng kể.',                            15000, 250, 'Imexpharm',        'Tiêu hóa - Men vi sinh'),
('Phosphalugel Gel',             'Aluminium phosphate gel 20%',              '1-2 gói/lần, 3 lần/ngày sau ăn','Uống trực tiếp hoặc pha loãng. Uống sau bữa ăn 1-2 giờ và khi đau.',           'Táo bón, buồn nôn (hiếm gặp).',                             12000, 160, 'Sanofi',           'Tiêu hóa - Dạ dày'),
('Naproxen 250mg',               'Naproxen 250mg',                           '1 viên/lần, 2-3 lần/ngày',       'Uống sau bữa ăn với nhiều nước. Không dùng kéo dài không có chỉ định.',          'Đau dạ dày, buồn nôn, phù nề (dùng lâu).',                  6000, 120, 'Rohto',            'Giảm đau - Chống viêm'),
('Topical Diclofenac Gel 1%',    'Diclofenac sodium 1%',                     'Thoa 3-4 lần/ngày lên vùng đau', 'Thoa một lớp mỏng lên vùng đau, massage nhẹ nhàng. Rửa tay sau khi thoa.',      'Kích ứng da tại chỗ (hiếm gặp).',                           35000, 100, 'Novartis',         'Giảm đau tại chỗ'),
('Melatonin 5mg',                'Melatonin 5mg',                            '1 viên 30-60 phút trước ngủ',    'Uống 30-60 phút trước khi ngủ. Không lái xe sau khi dùng.',                     'Buồn ngủ ban ngày, chóng mặt, đau đầu (ít gặp).',          25000,  80, 'Sanofi',           'Hỗ trợ giấc ngủ'),
('Rotunda (Bình vôi) 30mg',      'Rotundin sulfate 30mg',                    '1-2 viên trước khi ngủ',         'Uống 30 phút trước khi ngủ. Không dùng cho người lái xe, vận hành máy.',          'Buồn ngủ ban ngày.',                                          3000, 300, 'Traphaco',         'Hỗ trợ giấc ngủ'),
('Natri Clorid 0.9% Nhỏ mắt',   'NaCl 0.9%',                                'Nhỏ 1-2 giọt/lần, 3-4 lần/ngày','Rửa tay trước khi nhỏ. Nghiêng đầu ra sau, kéo nhẹ mí dưới, nhỏ thuốc.',      'Không có tác dụng phụ đáng kể.',                              8000, 350, 'Pharmedic',        'Mắt - Tai - Mũi'),
('Tobramycin Eye Drops 0.3%',    'Tobramycin 0.3%',                          'Nhỏ 1-2 giọt/lần, 4 lần/ngày',  'Nhỏ vào túi kết mạc mắt bị nhiễm. Không để đầu lọ chạm vào mắt.',             'Kích ứng mắt thoáng qua sau nhỏ.',                          20000, 100, 'Alcon',            'Kháng sinh mắt'),
('Natri Clorid 0.9% Rửa mũi',   'NaCl 0.9%',                                '1-2 bơm/lần/mũi, 3-4 lần/ngày', 'Xịt vào mũi, sau đó xì nhẹ để thông thoáng. An toàn cho cả trẻ em.',           'Không có tác dụng phụ.',                                      25000, 400, 'Genteal',          'Mắt - Tai - Mũi'),
('Oseltamivir 75mg (Tamiflu)',   'Oseltamivir phosphate 75mg',               '1 viên/lần, 2 lần/ngày x 5 ngày','Bắt đầu trong 48h đầu xuất hiện triệu chứng. Uống cùng thức ăn để giảm buồn nôn.','Buồn nôn, nôn (thường nhẹ và tự giảm).',                  180000,  50, 'Roche/Thụy Sĩ',   'Kháng virus - Cúm'),
('Mucopect Ambroxol 30mg',       'Ambroxol HCl 30mg',                        '1 viên/lần, 3 lần/ngày',         'Uống sau bữa ăn với nhiều nước. Uống nhiều nước trong ngày để loãng đờm.',      'Buồn nôn, tiêu chảy, phát ban (hiếm).',                      5000, 220, 'Boehringer',       'Ho - Loãng đờm'),
('Bromhexine 8mg',               'Bromhexine HCl 8mg',                       '1 viên/lần, 3 lần/ngày',         'Uống sau bữa ăn. Không dùng phối hợp với thuốc ho trung ương cùng lúc.',        'Buồn nôn, rối loạn tiêu hóa (hiếm).',                        4000, 180, 'DHG Pharma',       'Ho - Loãng đờm'),
('Codein Phosphate 30mg',        'Codeine phosphate 30mg',                   '1 viên/lần, 4-6 giờ/lần',        'Uống với nước. Cần đơn thuốc. Không lái xe. Không uống rượu.',                  'Táo bón, buồn ngủ, buồn nôn. Nguy cơ phụ thuộc khi dùng lâu.', 8000, 60, 'DHG Pharma',  'Ho - Ức chế trung ương'),
('Dexamethasone 0.5mg',          'Dexamethasone 0.5mg',                      'Theo chỉ định bác sĩ',           'Chỉ dùng theo đơn bác sĩ. Không tự ý ngừng thuốc đột ngột.',                   'Tăng đường huyết, loãng xương (dùng lâu), phù.',            3500,  90, 'Roussel-Vietnam',  'Corticosteroid');

-- =====================================================
-- QUAN HỆ: disease_medicine
-- =====================================================
-- Cảm lạnh (id=1): Paracetamol, Efferalgan, Xylomethazoline, Strepsils, Vitamin C, NaCl Rửa mũi
INSERT INTO `disease_medicine` VALUES (1,1),(1,2),(1,9),(1,7),(1,13),(1,25);

-- Cúm Influenza (id=2): Paracetamol, Ibuprofen, Oseltamivir, Vitamin C, Mucopect
INSERT INTO `disease_medicine` VALUES (2,1),(2,3),(2,26),(2,13),(2,27);

-- Viêm họng cấp (id=3): Amoxicillin, Strepsils, Tyrozets, Azithromycin, Ibuprofen
INSERT INTO `disease_medicine` VALUES (3,4),(3,7),(3,8),(3,5),(3,3);

-- Viêm xoang (id=4): Amoxicillin, Xylomethazoline, NaCl Rửa mũi, Ibuprofen, Azithromycin
INSERT INTO `disease_medicine` VALUES (4,4),(4,9),(4,25),(4,3),(4,5);

-- Viêm phế quản cấp (id=5): Amoxicillin, Mucopect, Bromhexine, Codein, Ibuprofen
INSERT INTO `disease_medicine` VALUES (5,4),(5,27),(5,28),(5,29),(5,3);

-- Tiêu chảy cấp (id=6): Smecta, Oresol, Men vi sinh, Domperidone
INSERT INTO `disease_medicine` VALUES (6,14),(6,15),(6,17),(6,16);

-- Rối loạn tiêu hóa (id=7): Men vi sinh, Phosphalugel, Domperidone, Oresol
INSERT INTO `disease_medicine` VALUES (7,17),(7,18),(7,16),(7,15);

-- Dị ứng theo mùa (id=8): Loratadine, Cetirizine, Fexofenadine, NaCl Nhỏ mắt, NaCl Rửa mũi
INSERT INTO `disease_medicine` VALUES (8,10),(8,11),(8,12),(8,23),(8,25);

-- Mày đay (id=9): Loratadine, Cetirizine, Fexofenadine, Dexamethasone
INSERT INTO `disease_medicine` VALUES (9,10),(9,11),(9,12),(9,30);

-- Đau nửa đầu Migraine (id=10): Paracetamol, Ibuprofen, Naproxen
INSERT INTO `disease_medicine` VALUES (10,1),(10,3),(10,19);

-- Viêm tai giữa cấp (id=11): Amoxicillin, Paracetamol, Azithromycin
INSERT INTO `disease_medicine` VALUES (11,4),(11,1),(11,5);

-- Đau lưng cấp (id=12): Ibuprofen, Naproxen, Diclofenac Gel, Paracetamol
INSERT INTO `disease_medicine` VALUES (12,3),(12,19),(12,20),(12,1);

-- Mất ngủ (id=13): Melatonin, Rotunda, Vitamin C
INSERT INTO `disease_medicine` VALUES (13,21),(13,22),(13,13);

-- Viêm kết mạc (id=14): Tobramycin Eye Drops, NaCl Nhỏ mắt
INSERT INTO `disease_medicine` VALUES (14,24),(14,23);

-- Sốt xuất huyết (id=15): Paracetamol, Oresol, Vitamin C (Không dùng Ibuprofen/Aspirin!)
INSERT INTO `disease_medicine` VALUES (15,1),(15,15),(15,13);

-- Mở lại kiểm tra khóa ngoại để bảo vệ ràng buộc toàn vẹn dữ liệu
SET FOREIGN_KEY_CHECKS = 1;
