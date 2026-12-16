-- Data contoh: 10 restoran fiktif di sekitar ITS Surabaya (Keputih, Gebang, Klampis, Kejawan Putih)
-- beserta 3 menu tiap restoran. Nama dan menu hanya untuk demo; koordinat perkiraan, bisa digeser lewat
-- halaman Edit Restoran (peta).
-- Syarat: tabel sudah dibuat (Foodiehub.sql) dan sudah ada minimal 1 akun admin (database/buat_admin.php).
-- Pemilik semua restoran = admin pertama. Aman dijalankan ulang (tidak membuat data ganda).
USE foodiehub;

SET @owner = (SELECT id FROM users WHERE role = 'admin' ORDER BY id LIMIT 1);

-- Warung Bu Tini Keputih
INSERT INTO restaurants (user_id, category_id, name, address, description, latitude, longitude)
SELECT @owner, (SELECT id FROM categories WHERE name = 'Indonesia'), 'Warung Bu Tini Keputih', 'Jl. Keputih Tegal Timur No. 12, Keputih, Sukolilo, Surabaya', 'Warung nasi rumahan favorit mahasiswa ITS. Porsi besar, harga bersahabat.', -7.2937, 112.8012
FROM DUAL
WHERE @owner IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM restaurants WHERE name = 'Warung Bu Tini Keputih');

INSERT INTO menus (restaurant_id, name, description, price_idr)
SELECT r.id, 'Nasi Rawon Daging', 'Rawon khas Jawa Timur dengan telur asin dan tauge pendek', 18000 FROM restaurants r
WHERE r.name = 'Warung Bu Tini Keputih'
  AND NOT EXISTS (SELECT 1 FROM menus m WHERE m.restaurant_id = r.id AND m.name = 'Nasi Rawon Daging');

INSERT INTO menus (restaurant_id, name, description, price_idr)
SELECT r.id, 'Nasi Pecel Tempe', 'Sayur segar, sambal pecel, tempe goreng', 12000 FROM restaurants r
WHERE r.name = 'Warung Bu Tini Keputih'
  AND NOT EXISTS (SELECT 1 FROM menus m WHERE m.restaurant_id = r.id AND m.name = 'Nasi Pecel Tempe');

INSERT INTO menus (restaurant_id, name, description, price_idr)
SELECT r.id, 'Es Teh Jumbo', 'Teh manis dingin ukuran besar', 4000 FROM restaurants r
WHERE r.name = 'Warung Bu Tini Keputih'
  AND NOT EXISTS (SELECT 1 FROM menus m WHERE m.restaurant_id = r.id AND m.name = 'Es Teh Jumbo');


-- Depot Pecel Mbak Ayu
INSERT INTO restaurants (user_id, category_id, name, address, description, latitude, longitude)
SELECT @owner, (SELECT id FROM categories WHERE name = 'Indonesia'), 'Depot Pecel Mbak Ayu', 'Jl. Raya ITS (dekat Gerbang Utama), Keputih, Sukolilo, Surabaya', 'Depot sederhana dengan menu Jawa Timur, ramai saat jam makan siang.', -7.282, 112.795
FROM DUAL
WHERE @owner IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM restaurants WHERE name = 'Depot Pecel Mbak Ayu');

INSERT INTO menus (restaurant_id, name, description, price_idr)
SELECT r.id, 'Soto Ayam Lamongan', 'Soto ayam kuah kuning dengan koya', 15000 FROM restaurants r
WHERE r.name = 'Depot Pecel Mbak Ayu'
  AND NOT EXISTS (SELECT 1 FROM menus m WHERE m.restaurant_id = r.id AND m.name = 'Soto Ayam Lamongan');

INSERT INTO menus (restaurant_id, name, description, price_idr)
SELECT r.id, 'Nasi Campur Madura', 'Nasi dengan lauk ayam, empal, dan sambal', 20000 FROM restaurants r
WHERE r.name = 'Depot Pecel Mbak Ayu'
  AND NOT EXISTS (SELECT 1 FROM menus m WHERE m.restaurant_id = r.id AND m.name = 'Nasi Campur Madura');

INSERT INTO menus (restaurant_id, name, description, price_idr)
SELECT r.id, 'Es Jeruk', 'Jeruk peras segar', 6000 FROM restaurants r
WHERE r.name = 'Depot Pecel Mbak Ayu'
  AND NOT EXISTS (SELECT 1 FROM menus m WHERE m.restaurant_id = r.id AND m.name = 'Es Jeruk');


-- Ramen Sakura Keputih
INSERT INTO restaurants (user_id, category_id, name, address, description, latitude, longitude)
SELECT @owner, (SELECT id FROM categories WHERE name = 'Jepang'), 'Ramen Sakura Keputih', 'Jl. Keputih Tegal No. 45, Keputih, Sukolilo, Surabaya', 'Ramen dan donburi dengan harga pas untuk kantong mahasiswa.', -7.2951, 112.8008
FROM DUAL
WHERE @owner IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM restaurants WHERE name = 'Ramen Sakura Keputih');

INSERT INTO menus (restaurant_id, name, description, price_idr)
SELECT r.id, 'Shoyu Ramen', 'Ramen kuah kecap dengan chashu dan telur', 32000 FROM restaurants r
WHERE r.name = 'Ramen Sakura Keputih'
  AND NOT EXISTS (SELECT 1 FROM menus m WHERE m.restaurant_id = r.id AND m.name = 'Shoyu Ramen');

INSERT INTO menus (restaurant_id, name, description, price_idr)
SELECT r.id, 'Chicken Katsu Don', 'Nasi dengan ayam katsu dan saus telur', 28000 FROM restaurants r
WHERE r.name = 'Ramen Sakura Keputih'
  AND NOT EXISTS (SELECT 1 FROM menus m WHERE m.restaurant_id = r.id AND m.name = 'Chicken Katsu Don');

INSERT INTO menus (restaurant_id, name, description, price_idr)
SELECT r.id, 'Ocha Dingin', 'Teh hijau dingin', 7000 FROM restaurants r
WHERE r.name = 'Ramen Sakura Keputih'
  AND NOT EXISTS (SELECT 1 FROM menus m WHERE m.restaurant_id = r.id AND m.name = 'Ocha Dingin');


-- Teriyaki House Gebang
INSERT INTO restaurants (user_id, category_id, name, address, description, latitude, longitude)
SELECT @owner, (SELECT id FROM categories WHERE name = 'Jepang'), 'Teriyaki House Gebang', 'Jl. Gebang Lor No. 8, Gebang Putih, Sukolilo, Surabaya', 'Rice bowl teriyaki dan takoyaki untuk makan cepat di sela kuliah.', -7.2788, 112.7975
FROM DUAL
WHERE @owner IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM restaurants WHERE name = 'Teriyaki House Gebang');

INSERT INTO menus (restaurant_id, name, description, price_idr)
SELECT r.id, 'Beef Teriyaki Bowl', 'Daging sapi saus teriyaki di atas nasi hangat', 30000 FROM restaurants r
WHERE r.name = 'Teriyaki House Gebang'
  AND NOT EXISTS (SELECT 1 FROM menus m WHERE m.restaurant_id = r.id AND m.name = 'Beef Teriyaki Bowl');

INSERT INTO menus (restaurant_id, name, description, price_idr)
SELECT r.id, 'Takoyaki 6 pcs', 'Bola gurita dengan saus dan mayones', 20000 FROM restaurants r
WHERE r.name = 'Teriyaki House Gebang'
  AND NOT EXISTS (SELECT 1 FROM menus m WHERE m.restaurant_id = r.id AND m.name = 'Takoyaki 6 pcs');

INSERT INTO menus (restaurant_id, name, description, price_idr)
SELECT r.id, 'Matcha Latte', 'Matcha susu dingin', 18000 FROM restaurants r
WHERE r.name = 'Teriyaki House Gebang'
  AND NOT EXISTS (SELECT 1 FROM menus m WHERE m.restaurant_id = r.id AND m.name = 'Matcha Latte');


-- Steak Corner ITS
INSERT INTO restaurants (user_id, category_id, name, address, description, latitude, longitude)
SELECT @owner, (SELECT id FROM categories WHERE name = 'Western'), 'Steak Corner ITS', 'Jl. Arief Rahman Hakim No. 90, Klampis Ngasem, Sukolilo, Surabaya', 'Steak dan pasta dengan suasana santai, cocok untuk makan bareng kelompok.', -7.2899, 112.787
FROM DUAL
WHERE @owner IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM restaurants WHERE name = 'Steak Corner ITS');

INSERT INTO menus (restaurant_id, name, description, price_idr)
SELECT r.id, 'Sirloin Steak', 'Steak sirloin dengan kentang goreng dan sayur', 55000 FROM restaurants r
WHERE r.name = 'Steak Corner ITS'
  AND NOT EXISTS (SELECT 1 FROM menus m WHERE m.restaurant_id = r.id AND m.name = 'Sirloin Steak');

INSERT INTO menus (restaurant_id, name, description, price_idr)
SELECT r.id, 'Spaghetti Carbonara', 'Pasta saus krim dengan smoked beef', 32000 FROM restaurants r
WHERE r.name = 'Steak Corner ITS'
  AND NOT EXISTS (SELECT 1 FROM menus m WHERE m.restaurant_id = r.id AND m.name = 'Spaghetti Carbonara');

INSERT INTO menus (restaurant_id, name, description, price_idr)
SELECT r.id, 'Lemon Tea', 'Teh lemon dingin', 8000 FROM restaurants r
WHERE r.name = 'Steak Corner ITS'
  AND NOT EXISTS (SELECT 1 FROM menus m WHERE m.restaurant_id = r.id AND m.name = 'Lemon Tea');


-- Burger Bros Sukolilo
INSERT INTO restaurants (user_id, category_id, name, address, description, latitude, longitude)
SELECT @owner, (SELECT id FROM categories WHERE name = 'Western'), 'Burger Bros Sukolilo', 'Jl. Gebang Wetan No. 17, Gebang Putih, Sukolilo, Surabaya', 'Burger rumahan dengan patty tebal dan kentang goreng renyah.', -7.2772, 112.799
FROM DUAL
WHERE @owner IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM restaurants WHERE name = 'Burger Bros Sukolilo');

INSERT INTO menus (restaurant_id, name, description, price_idr)
SELECT r.id, 'Classic Beef Burger', 'Patty sapi, keju, selada, tomat', 28000 FROM restaurants r
WHERE r.name = 'Burger Bros Sukolilo'
  AND NOT EXISTS (SELECT 1 FROM menus m WHERE m.restaurant_id = r.id AND m.name = 'Classic Beef Burger');

INSERT INTO menus (restaurant_id, name, description, price_idr)
SELECT r.id, 'Chicken Wings 6 pcs', 'Sayap ayam goreng dengan saus pilihan', 25000 FROM restaurants r
WHERE r.name = 'Burger Bros Sukolilo'
  AND NOT EXISTS (SELECT 1 FROM menus m WHERE m.restaurant_id = r.id AND m.name = 'Chicken Wings 6 pcs');

INSERT INTO menus (restaurant_id, name, description, price_idr)
SELECT r.id, 'Milkshake Cokelat', 'Susu kocok cokelat dingin', 17000 FROM restaurants r
WHERE r.name = 'Burger Bros Sukolilo'
  AND NOT EXISTS (SELECT 1 FROM menus m WHERE m.restaurant_id = r.id AND m.name = 'Milkshake Cokelat');


-- Kopi Sepuluh Nopember
INSERT INTO restaurants (user_id, category_id, name, address, description, latitude, longitude)
SELECT @owner, (SELECT id FROM categories WHERE name = 'Kafe'), 'Kopi Sepuluh Nopember', 'Jl. Keputih Tegal Timur II No. 3, Keputih, Sukolilo, Surabaya', 'Kafe dengan colokan banyak dan Wi-Fi kencang, enak untuk mengerjakan tugas.', -7.2923, 112.8031
FROM DUAL
WHERE @owner IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM restaurants WHERE name = 'Kopi Sepuluh Nopember');

INSERT INTO menus (restaurant_id, name, description, price_idr)
SELECT r.id, 'Kopi Susu Gula Aren', 'Espresso, susu, gula aren', 20000 FROM restaurants r
WHERE r.name = 'Kopi Sepuluh Nopember'
  AND NOT EXISTS (SELECT 1 FROM menus m WHERE m.restaurant_id = r.id AND m.name = 'Kopi Susu Gula Aren');

INSERT INTO menus (restaurant_id, name, description, price_idr)
SELECT r.id, 'Americano', 'Espresso dengan air panas', 16000 FROM restaurants r
WHERE r.name = 'Kopi Sepuluh Nopember'
  AND NOT EXISTS (SELECT 1 FROM menus m WHERE m.restaurant_id = r.id AND m.name = 'Americano');

INSERT INTO menus (restaurant_id, name, description, price_idr)
SELECT r.id, 'Roti Bakar Cokelat Keju', 'Roti bakar dengan topping cokelat dan keju', 15000 FROM restaurants r
WHERE r.name = 'Kopi Sepuluh Nopember'
  AND NOT EXISTS (SELECT 1 FROM menus m WHERE m.restaurant_id = r.id AND m.name = 'Roti Bakar Cokelat Keju');


-- Kafe Teras Gebang
INSERT INTO restaurants (user_id, category_id, name, address, description, latitude, longitude)
SELECT @owner, (SELECT id FROM categories WHERE name = 'Kafe'), 'Kafe Teras Gebang', 'Jl. Gebang Kidul No. 21, Gebang Putih, Sukolilo, Surabaya', 'Kafe teras terbuka dengan menu minuman kekinian dan camilan.', -7.2805, 112.7961
FROM DUAL
WHERE @owner IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM restaurants WHERE name = 'Kafe Teras Gebang');

INSERT INTO menus (restaurant_id, name, description, price_idr)
SELECT r.id, 'Es Kopi Vanilla', 'Kopi susu dengan sirup vanila', 22000 FROM restaurants r
WHERE r.name = 'Kafe Teras Gebang'
  AND NOT EXISTS (SELECT 1 FROM menus m WHERE m.restaurant_id = r.id AND m.name = 'Es Kopi Vanilla');

INSERT INTO menus (restaurant_id, name, description, price_idr)
SELECT r.id, 'Kentang Goreng', 'Kentang goreng dengan saus sambal dan mayones', 14000 FROM restaurants r
WHERE r.name = 'Kafe Teras Gebang'
  AND NOT EXISTS (SELECT 1 FROM menus m WHERE m.restaurant_id = r.id AND m.name = 'Kentang Goreng');

INSERT INTO menus (restaurant_id, name, description, price_idr)
SELECT r.id, 'Teh Tarik', 'Teh susu khas Malaysia', 13000 FROM restaurants r
WHERE r.name = 'Kafe Teras Gebang'
  AND NOT EXISTS (SELECT 1 FROM menus m WHERE m.restaurant_id = r.id AND m.name = 'Teh Tarik');


-- Seafood Arek Suroboyo
INSERT INTO restaurants (user_id, category_id, name, address, description, latitude, longitude)
SELECT @owner, (SELECT id FROM categories WHERE name = 'Seafood'), 'Seafood Arek Suroboyo', 'Jl. Kejawan Putih Tambak No. 21, Kejawan Putih Tambak, Mulyorejo, Surabaya', 'Seafood bakar dan goreng dengan sambal khas Surabaya.', -7.2855, 112.8055
FROM DUAL
WHERE @owner IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM restaurants WHERE name = 'Seafood Arek Suroboyo');

INSERT INTO menus (restaurant_id, name, description, price_idr)
SELECT r.id, 'Udang Bakar Madu', 'Udang segar dibakar dengan saus madu', 45000 FROM restaurants r
WHERE r.name = 'Seafood Arek Suroboyo'
  AND NOT EXISTS (SELECT 1 FROM menus m WHERE m.restaurant_id = r.id AND m.name = 'Udang Bakar Madu');

INSERT INTO menus (restaurant_id, name, description, price_idr)
SELECT r.id, 'Cumi Goreng Tepung', 'Cumi renyah dengan sambal tomat', 38000 FROM restaurants r
WHERE r.name = 'Seafood Arek Suroboyo'
  AND NOT EXISTS (SELECT 1 FROM menus m WHERE m.restaurant_id = r.id AND m.name = 'Cumi Goreng Tepung');

INSERT INTO menus (restaurant_id, name, description, price_idr)
SELECT r.id, 'Nasi Putih', 'Nasi putih hangat', 5000 FROM restaurants r
WHERE r.name = 'Seafood Arek Suroboyo'
  AND NOT EXISTS (SELECT 1 FROM menus m WHERE m.restaurant_id = r.id AND m.name = 'Nasi Putih');


-- Kepiting Pak Gondrong
INSERT INTO restaurants (user_id, category_id, name, address, description, latitude, longitude)
SELECT @owner, (SELECT id FROM categories WHERE name = 'Seafood'), 'Kepiting Pak Gondrong', 'Jl. Keputih Tegal Timur No. 30, Keputih, Sukolilo, Surabaya', 'Spesialis kepiting dan kerang dengan berbagai pilihan saus.', -7.2968, 112.8025
FROM DUAL
WHERE @owner IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM restaurants WHERE name = 'Kepiting Pak Gondrong');

INSERT INTO menus (restaurant_id, name, description, price_idr)
SELECT r.id, 'Kepiting Saus Padang', 'Kepiting dengan saus pedas khas Padang', 85000 FROM restaurants r
WHERE r.name = 'Kepiting Pak Gondrong'
  AND NOT EXISTS (SELECT 1 FROM menus m WHERE m.restaurant_id = r.id AND m.name = 'Kepiting Saus Padang');

INSERT INTO menus (restaurant_id, name, description, price_idr)
SELECT r.id, 'Kerang Hijau Rebus', 'Kerang hijau dengan bumbu jahe', 30000 FROM restaurants r
WHERE r.name = 'Kepiting Pak Gondrong'
  AND NOT EXISTS (SELECT 1 FROM menus m WHERE m.restaurant_id = r.id AND m.name = 'Kerang Hijau Rebus');

INSERT INTO menus (restaurant_id, name, description, price_idr)
SELECT r.id, 'Ikan Kakap Bakar', 'Kakap bakar bumbu kecap', 50000 FROM restaurants r
WHERE r.name = 'Kepiting Pak Gondrong'
  AND NOT EXISTS (SELECT 1 FROM menus m WHERE m.restaurant_id = r.id AND m.name = 'Ikan Kakap Bakar');

