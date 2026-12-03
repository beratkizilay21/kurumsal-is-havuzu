# PHP İş İlanları ve Özgeçmiş (CV) Havuzu Projesi

Bu proje, Dicle Üniversitesi Ergani Meslek Yüksekokulu - Bilgisayar Programcılığı İnternet Programcılığı II dersi kapsamında geliştirilmiştir.

## Proje Hakkında
Sistem; iş arayan adayların özgeçmiş (CV) oluşturup iş ilanlarına başvurabildiği, işverenlerin ise ilan yayınlayıp gelen başvuruları ve aday CV'lerini yönetebildiği kapsamlı bir web platformudur.

## Teknik Özellikler ve Puanlama Kriterleri Karşılama Durumu
1. **Veritabanı Tasarımı (PDO):** En az 4 ilişkili tablo (`kullanicilar`, `ozgecmisler`, `ilanlar`, `basvurular`) PDO yapısıyla bağlanmıştır.
2. **Oturum ve Yetkilendirme:** `SESSION` tabanlı yapı kurulmuş, şifreler `password_hash()` ile şifrelenmiş, Aday ve İşveren rolleri ayrıştırılmıştır.
3. **Tam CRUD İşlemleri:** İlan ekleme, listeleme, güncelleme ve silme işlemleri eksiksiz çalışmaktadır.
4. **Güvenlik:** SQL Injection açıklarına karşı **Prepared Statements** ve XSS açıklarına karşı **htmlspecialchars()** filtrelemeleri uygulanmıştır.
5. **GitHub Teslimi:** Proje kaynak kodları, `.sql` dosyası ve işbu `README.md` dosyası repoya eklenmiştir.

## Kurulum
1. Projeyi `C:\xampp\htdocs\is_havuzu` dizinine kopyalayın.
2. `phpMyAdmin` üzerinden `is_havuzu_db` adında veri tabanı oluşturun ve SQL kodunu içeri aktarın.
3. Tarayıcınızda `http://localhost/is_havuzu/index.php` adresine giderek çalıştırın.