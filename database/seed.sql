-- بيانات تجريبية — منتجات قريبة الانتهاء
-- مستخدم تاجر تجريبي (كلمة المرور: password)
INSERT IGNORE INTO users (name, email, password, role, status) VALUES
('أحمد التاجر', 'merchant@local.test', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'merchant', 'active'),
('سارة التاجرة', 'sarah@local.test',   '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'merchant', 'active');

-- فئات إضافية
INSERT IGNORE INTO categories (name, name_ar, name_en, icon, active) VALUES
('الألبان والبيض',  'الألبان والبيض',  'Dairy & Eggs',      '🥛', 1),
('المخبوزات',       'المخبوزات',       'Bakery',            '🍞', 1),
('العناية الشخصية', 'العناية الشخصية', 'Personal Care',     '🧴', 1),
('المنزل والمطبخ',  'المنزل والمطبخ',  'Home & Kitchen',    '🏠', 1);

-- منتجات تجريبية (merchant_id = 2 = أحمد التاجر)
INSERT INTO products (name, description, original_price, discount_price, category, expiry_date, quantity_available, merchant_id, approved, status) VALUES
('حليب طازج كامل الدسم 1 لتر',   'حليب طازج عالي الجودة من أجود المراعي', 8.00,  5.00,  'الألبان والبيض',       DATE_ADD(CURDATE(), INTERVAL 3 DAY),  50, 2, 1, 'active'),
('جبنة شيدر مقطعة 400 جرام',      'جبنة شيدر فاخرة مناسبة للعائلة',        22.00, 14.00, 'الألبان والبيض',       DATE_ADD(CURDATE(), INTERVAL 5 DAY),  30, 2, 1, 'active'),
('خبز حبوب كاملة 600 جرام',       'خبز صحي غني بالألياف والفيتامينات',     6.50,  4.00,  'المخبوزات',            DATE_ADD(CURDATE(), INTERVAL 2 DAY),  40, 2, 1, 'active'),
('كرواسان زبدة طازج 6 قطع',       'كرواسان فرنسي الأصل طازج يومياً',       12.00, 7.50,  'المخبوزات',            DATE_ADD(CURDATE(), INTERVAL 1 DAY),  20, 2, 1, 'active'),
('عصير برتقال طبيعي 1 لتر',       'عصير برتقال 100% طبيعي بدون سكر مضاف',  15.00, 9.00,  'الأغذية والمشروبات',   DATE_ADD(CURDATE(), INTERVAL 4 DAY),  60, 2, 1, 'active'),
('مياه معدنية 6 زجاجات 1.5 لتر',  'مياه معدنية نقية من أنقى المصادر',      18.00, 12.00, 'الأغذية والمشروبات',   DATE_ADD(CURDATE(), INTERVAL 30 DAY), 100,2, 1, 'active'),
('شامبو بالأرجان 400 مل',          'شامبو مغذي للشعر بزيت الأرجان المغربي', 35.00, 22.00, 'العناية الشخصية',      DATE_ADD(CURDATE(), INTERVAL 10 DAY), 25, 2, 1, 'active'),
('كريم مرطب للبشرة 150 مل',        'كريم طبيعي يرطب البشرة 24 ساعة',        28.00, 18.00, 'العناية الشخصية',      DATE_ADD(CURDATE(), INTERVAL 7 DAY),  35, 2, 1, 'active'),
('مناديل ورقية 3 طبقات 200 ورقة',  'مناديل ناعمة عالية الامتصاص',           9.00,  6.00,  'المنزل والمطبخ',       DATE_ADD(CURDATE(), INTERVAL 60 DAY), 80, 2, 1, 'active'),
('هاتف ذكي سامسونج A15',           'هاتف ذكي بشاشة 6.5 بكاميرا 50 ميجا',  850.00,650.00, 'الإلكترونيات',         DATE_ADD(CURDATE(), INTERVAL 90 DAY), 10, 2, 1, 'active');
