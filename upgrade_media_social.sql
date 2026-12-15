-- Дәмді: сурет және әлеуметтік желі сілтемелері.
-- phpMyAdmin-де damdi_restaurant дерекқорын таңдап, осы файлды бір рет импорттаңыз.
ALTER TABLE restaurants
  ADD COLUMN youtube_url VARCHAR(255) NULL AFTER image,
  ADD COLUMN instagram_url VARCHAR(255) NULL AFTER youtube_url,
  ADD COLUMN tiktok_url VARCHAR(255) NULL AFTER instagram_url;

ALTER TABLE menu_items ADD COLUMN image VARCHAR(255) NULL AFTER price;

-- Әкімші демо аккаунтының құпиясөзін белгілі мәнге орнатады:
-- Email: admin@damdi.kz, Password: Admin123!
UPDATE users
SET password_hash = '$2y$12$JcJX8kqhi9YtsgNlUUK1l.Up/oiVj.Ww2cuZun3Pg2q/sQ8DTKG1K'
WHERE email = 'admin@damdi.kz' AND role = 'admin';

-- Мейрамханаларға бастапқы фотолар (кейін әкімші панелінен өз суреттеріңізді жүктей аласыз).
UPDATE restaurants SET image = CASE id
 WHEN 1 THEN 'https://images.unsplash.com/photo-1517248135467-4c7edcad34c4?auto=format&fit=crop&w=1400&q=85'
 WHEN 2 THEN 'https://images.unsplash.com/photo-1414235077428-338989a2e8c0?auto=format&fit=crop&w=1400&q=85'
 WHEN 3 THEN 'https://images.unsplash.com/photo-1579871494447-9811cf80d66c?auto=format&fit=crop&w=1400&q=85'
 WHEN 4 THEN 'https://images.unsplash.com/photo-1544148103-0773bf10d330?auto=format&fit=crop&w=1400&q=85'
 WHEN 5 THEN 'https://images.unsplash.com/photo-1514933651103-005eec06c04b?auto=format&fit=crop&w=1400&q=85'
 WHEN 6 THEN 'https://images.unsplash.com/photo-1559339352-11d035aa65de?auto=format&fit=crop&w=1400&q=85'
 WHEN 7 THEN 'https://images.unsplash.com/photo-1414235077428-338989a2e8c0?auto=format&fit=crop&w=1400&q=85'
 WHEN 8 THEN 'https://images.unsplash.com/photo-1514933651103-005eec06c04b?auto=format&fit=crop&w=1400&q=85'
 WHEN 9 THEN 'https://images.unsplash.com/photo-1517248135467-4c7edcad34c4?auto=format&fit=crop&w=1400&q=85'
 WHEN 10 THEN 'https://images.unsplash.com/photo-1579871494447-9811cf80d66c?auto=format&fit=crop&w=1400&q=85'
 WHEN 11 THEN 'https://images.unsplash.com/photo-1544148103-0773bf10d330?auto=format&fit=crop&w=1400&q=85'
 WHEN 12 THEN 'https://images.unsplash.com/photo-1514933651103-005eec06c04b?auto=format&fit=crop&w=1400&q=85'
 ELSE image END;
