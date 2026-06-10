# Site / Apartman Yönetim Sistemi

PHP 8 ve MySQL/MariaDB ile geliştirilmiş, kapsamlı bir apartman/site yönetim panelidir. Aidat, gider, rapor, online ödeme, dekont, makbuz, duyuru, talep, SMS, otomatik tahakkuk, çoklu site, kira takibi, karar defteri, demirbaş ve bütçe modüllerini içerir.

## Gereksinimler

- PHP 8.1 veya üzeri (`pdo_mysql`, `mbstring`, `openssl`, `curl` eklentileri)
- MySQL 5.7+ veya MariaDB 10+
- Web sunucusu (Apache, Nginx veya PHP'nin yerleşik sunucusu)

## Veritabanı Bilgileri

Uygulama varsayılan olarak şu bilgilerle bağlanır (`config/database.php`):

```
Veritabanı : apartman
Kullanıcı  : apartman1
Şifre      : apartman123
Sunucu     : 127.0.0.1:3306
```

Bu bilgileri `config/database.php` dosyasından değiştirebilir veya ortam değişkenleriyle (`DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS`, `DB_PORT`) geçersiz kılabilirsiniz.

> Not: Tablolar uygulama ilk çalıştığında otomatik oluşur. `database/schema.sql` dosyasını içe aktarmak **opsiyoneldir** (phpMyAdmin'den hazır kurmak isteyenler için).

---

## Kurulum — Windows (XAMPP)

1. **XAMPP kurun** (https://www.apachefriends.org). Kurulumda Apache + MySQL seçili olsun.
2. XAMPP Control Panel'den **Apache** ve **MySQL** servislerini başlatın (Start).
3. Proje klasörünü XAMPP'ın `htdocs` dizinine kopyalayın:
   ```
   C:\xampp\htdocs\apartman
   ```
4. Tarayıcıdan **phpMyAdmin**'i açın: http://localhost/phpmyadmin
5. Soldaki menüden **Yeni / New** deyip veritabanı oluşturun:
   - Ad: `apartman`
   - Karşılaştırma: `utf8mb4_unicode_ci`
6. **Kullanıcı hesapları / User accounts** sekmesinden yeni kullanıcı ekleyin:
   - Kullanıcı adı: `apartman1`
   - Şifre: `apartman123`
   - "apartman veritabanında tüm yetkiler" işaretli
7. (Opsiyonel) `database/schema.sql` dosyasını phpMyAdmin > **İçe Aktar / Import** ile yükleyin. Yüklemeseniz de tablolar otomatik oluşur.
8. Tarayıcıdan açın:
   ```
   http://localhost/apartman/public
   ```

> XAMPP'ta proje kök dizini `public` klasörüdür. URL'in sonuna `/public` eklemeyi unutmayın. Daha temiz bir adres için `htdocs` yerine bir sanal host tanımlayıp kökü `apartman/public` yapabilirsiniz.

---

## Kurulum — Linux (Sunucu / VDS)

### 1. Paketleri kurun

Debian / Ubuntu:
```
sudo apt update
sudo apt install -y php php-mysql php-mbstring php-curl mariadb-server apache2
```

Arch:
```
sudo pacman -S php php-apache mariadb apache
```

### 2. MariaDB'yi başlatın ve veritabanını oluşturun

```
sudo systemctl enable --now mariadb

sudo mariadb -u root -e "
CREATE DATABASE IF NOT EXISTS apartman CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS 'apartman1'@'localhost' IDENTIFIED BY 'apartman123';
GRANT ALL PRIVILEGES ON apartman.* TO 'apartman1'@'localhost';
FLUSH PRIVILEGES;"
```

### 3. (Opsiyonel) Şemayı içe aktarın

```
mysql -u apartman1 -papartman123 apartman < database/schema.sql
```

### 4. Çalıştırın

Hızlı test için PHP'nin yerleşik sunucusu:
```
cd apartman
php -S 0.0.0.0:8000 -t public
```
Tarayıcı: http://SUNUCU_IP:8000

### 5. Apache ile kalıcı kurulum (VDS)

`/etc/apache2/sites-available/apartman.conf` (Debian/Ubuntu) veya Arch'ta `httpd-vhosts.conf`:

```apache
<VirtualHost *:80>
    ServerName apartman.example.com
    DocumentRoot /var/www/apartman/public

    <Directory /var/www/apartman/public>
        AllowOverride All
        Require all granted
    </Directory>

    ErrorLog ${APACHE_LOG_DIR}/apartman-error.log
    CustomLog ${APACHE_LOG_DIR}/apartman-access.log combined
</VirtualHost>
```

Etkinleştirin:
```
sudo a2ensite apartman
sudo systemctl reload apache2
```

`data/` ve `data/uploads/` klasörlerinin web sunucusu kullanıcısı tarafından yazılabilir olması gerekir:
```
sudo chown -R www-data:www-data /var/www/apartman/data
```

### Nginx + PHP-FPM kullanıyorsanız

```nginx
server {
    listen 80;
    server_name apartman.example.com;
    root /var/www/apartman/public;
    index index.php;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }
    location ~ \.php$ {
        fastcgi_pass unix:/run/php/php-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        include fastcgi_params;
    }
}
```

---

## İlk Giriş

```
E-posta : admin@apartman.local
Şifre   : admin123
```

İlk girişten sonra **Profilim** bölümünden şifrenizi değiştirin. İlk açılışta site kurulum ekranına yönlendirilirsiniz; blok / kat / daire sayısını girince daireler otomatik oluşur. Hızlı denemek için kurulum ekranındaki **Demo Verisi Yükle** düğmesini kullanabilirsiniz.

## Modüller (isteğe bağlı)

Ayarlar > Modüller bölümünden açılıp kapatılır. Kapalı modüller menüde görünmez.

| Modül | Açıklama |
|-------|----------|
| Otomatik Tahakkuk | Her ay aidatları otomatik oluşturur (cron veya giriş tetikli) |
| SMS Bildirimi | Netgsm / İletimerkezi ile ihtar ve duyuru SMS'i |
| Gider Faturası | Giderlere fatura/fiş (görsel/PDF) ekleme |
| Çoklu Site | Tek panelden birden çok siteyi ayrı verilerle yönetme |
| Kira Takibi | Kira sözleşmesi, aylık kira tahakkuku ve tahsilatı |
| Karar Defteri | Toplantı tutanakları, yazdırılabilir karar çıktısı |
| Demirbaş / Depo | Envanter ve demirbaş yönetimi |
| Bütçe Planlama | Yıllık bütçe hedefi ve gerçekleşen karşılaştırması |

Online ödeme (PayTR) ve SMS için ilgili sağlayıcı bilgileri Ayarlar bölümünden girilir.

## Sabit Modüller

Aidat, gider, aylık rapor, duyuru, talep/şikayet, dekont yükleme/onay, tahsilat makbuzu, e-posta (SMTP) bildirimleri, e-posta kayıtları, işlem geçmişi ve profil yönetimi her zaman aktiftir.

## Güvenlik Notları

- Üretimde `config/database.php` içindeki şifreyi mutlaka değiştirin.
- Varsayılan admin şifresini ilk girişte değiştirin.
- Tüm formlar CSRF korumalıdır; şifreler `password_hash` ile saklanır.
- Yüklenen dosyalar (dekont/fatura) MIME doğrulamasından geçer ve yalnızca yetkili kullanıcıya sunulur.
- HTTPS kullanın (Let's Encrypt / certbot önerilir).

## Veri Yedekleme

```
mysqldump -u apartman1 -papartman123 apartman > yedek.sql
```

Yüklenen dosyalar için `data/uploads/` klasörünü de yedekleyin.
