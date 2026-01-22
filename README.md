# Trendyol Entegrasyonu – Sipariş Toplama Sistemi

Bu proje, Trendyol mağazalarından siparişleri otomatik olarak çekip veritabanına kaydeden bir Laravel 12 uygulamasıdır. Sistem, yalnızca Trendyol’a özel değildir; ileride Hepsiburada, Amazon gibi diğer pazaryerleri de kolayca eklenebilecek şekilde tasarlanmıştır.

## Proje Kapsamı ve Amaçları

- Trendyol API’sine bağlanan bir entegrasyon sistemi geliştirdim.
- Siparişleri otomatik olarak çekip tek bir veritabanı yapısında sakladım.
- Çok mağazalı (multi-tenant) çalışabilen bir yapı kurdum.
- Sipariş durumlarını tüm platformlar için ortak bir forma dönüştürdüm.
- Kimlik bilgilerini güvenli şekilde yöneten bir sistem oluşturdum.
- Siparişlerin her 15 dakikada bir otomatik olarak senkronize edilmesini sağladım.

## Teknoloji Stack

- **Backend:** Laravel 12 (PHP 8.2+)
- **Veritabanı:** SQLite (varsayılan), MySQL/MariaDB, PostgreSQL (pgsql destekli)
- **Zamanlama:** Laravel Scheduler (`console.php` üzerinden yapılandırılmıştır)
- **Test:** PHPUnit ^11.5
- **Mimari Desenler:** Interface-based design, Factory Pattern
- **API:** RESTful JSON endpoints (`GET /api/orders`)

## Sistem Tasarımı ve Uygulama Yaklaşımı

### 1. Entegrasyon Mimarisi
Her pazaryeri için ayrı bir servis sınıfı oluşturdum. Bu servisler:
- API’den siparişleri çeker,
- Gelen veriyi ortak şemaya dönüştürür,
- Veritabanına kaydeder.

Tüm servisler ortak bir arayüzü (`OrderIntegrationInterface`) uygular. Böylece sistem hangi pazaryeri olursa olsun aynı şekilde çalışır.

### 2. Factory Pattern Kullanımı

Sistemde farklı pazaryerleri için doğru servis sınıfını dinamik olarak oluşturmak amacıyla **Factory Pattern** kullandım.

`IntegrationFactory` sınıfı, entegrasyon kaydındaki `platform` alanına bakarak uygun servis sınıfını döndürür:

- `platform = trendyol` → `TrendyolIntegrationService`
- `platform = hepsiburada` → `HepsiburadaIntegrationService`
- (ileride) `platform = amazon` → `AmazonIntegrationService`

Bu sayede:
- Sipariş çekme komutu platformdan bağımsız hale gelir.
- Yeni bir pazaryeri eklemek, yalnızca yeni bir servis sınıfı yazıp factory’ye eklemekle mümkün olur.
- Kod tekrarından kaçınılır ve sistem daha sürdürülebilir olur.

### 3. Veritabanı Yapısı

Üç ana tablo kullandım:

- **integrations:** Mağaza bağlantılarını ve şifrelenmiş API bilgilerini tutar.
- **orders:** Tüm pazaryerlerinden gelen siparişleri tek tabloda saklar.
- **order_items:** Siparişlerin içindeki ürünleri saklar.

Bu yapı sayesinde yeni bir pazaryeri eklendiğinde veritabanını değiştirmeye gerek kalmaz.

### 4. Sipariş Senkronizasyonu

Bir Artisan komutu (`php artisan orders:fetch`) yazdım. Bu komut:
- Tüm aktif entegrasyonları alır,
- Her biri için uygun servisi factory üzerinden oluşturur,
- Siparişleri çeker ve `updateOrCreate()` ile veritabanına kaydeder.

Bu yöntem, aynı siparişin birden fazla kez eklenmesini önler.

### 5. Otomatik Sipariş Çekme (Her 15 Dakikada Bir)

Laravel Scheduler kullanarak sistemi her 15 dakikada bir otomatik sipariş çekecek şekilde yapılandırdım. Böylece sistem sürekli güncel kalır ve manuel müdahaleye gerek kalmaz.

### 6. Durum Normalizasyonu

Her pazaryeri sipariş durumlarını farklı kelimelerle ifade eder. Bunun için bir **StatusMapper** oluşturdum.

Örnek:
- Trendyol → "Picking" → `picking`
- Hepsiburada → "ReadyToShip" → `invoiced`

Bu sayede kullanıcı arayüzü ve raporlar tüm pazaryerleri için tutarlı çalışır.

### 7. Kimlik Bilgileri Yönetimi

API anahtarlarını:
- Geliştirme ortamında `.env` dosyasında,
- Üretimde ise veritabanında şifreli olarak sakladım.

Seeder yapısı sayesinde birden fazla mağaza kolayca sisteme eklenebilir.

## Tasarım Tercihleri ve Gerekçeleri

- **Genişletilebilirlik:** Yeni pazaryerleri kolayca eklenebilsin diye servis + factory mimarisi kullandım.
- **Veri Tutarlılığı:** `updateOrCreate()` ile aynı siparişin tekrar eklenmesini engelledim.
- **Güvenlik:** API anahtarlarını şifreli sakladım.
- **Platform Bağımsızlığı:** Farklı pazaryerlerinin durumlarını tek bir ortak dilde topladım.
- **Gerçek Dünya Uygunluğu:** Gerçek bir e-ticaret sistemi gibi otomatik, zamanlanmış ve çok mağazalı çalışacak şekilde tasarladım.

## Sistem Akışı

1. `.env` dosyasından API bilgileri alınır.
2. Seeder ile bu bilgiler veritabanına şifreli olarak kaydedilir.
3. Zamanlayıcı her 15 dakikada bir sipariş çekme komutunu çalıştırır.
4. Factory, her entegrasyon için doğru servis sınıfını oluşturur.
5. Servis sınıfları API’den siparişleri alır.
6. Siparişler tek bir veritabanı yapısında saklanır.
7. Web arayüzü veya API üzerinden görüntülenir.

## Kurulum

```bash
composer install
php artisan key:generate
php artisan migrate --seed
php artisan orders:fetch
```

## Basit Frontend Arayüzü

Uygulama, `php artisan serve` komutu çalıştırıldığında ek bir kurulum gerektirmeden çalışan basit bir web arayüzü sunar.

**Arayüz URL’si:**
- http://localhost:8000/orders

**Sağladığı temel özellikler:**
- Sipariş listeleme
- Filtreleme ve arama
- Sayfalama
- Sipariş detaylarını görüntüleme

**API test kısayolu:**
- Aynı veriyi JSON formatında görmek için tarayıcıda `/api/orders` adresini açabilirsiniz.

**Sınırları:**
- Bu arayüz demo amaçlı basit bir UI’dır; ileri seviye yönetim, raporlama veya yetkilendirme özellikleri içermez.

## Test Altyapısı ve Kapsam

Proje, çekirdek iş kurallarını, entegrasyon akışlarını ve zamanlanmış görevleri güvence altına alan kapsamlı bir test süitine sahiptir.

**Genel kapsam:**
- Toplam **33 test**, bunun **23’ü unit test** seviyesindedir.
- Model ilişkileri, durum normalizasyonu, factory mantığı ve güvenlik kontrolleri testlerle doğrulanır.

**Zamanlayıcı ve komut testleri:**
- Scheduler’ın her **15 dakikada bir** çalıştığını doğrulayan ayrı feature testleri vardır.
- `orders:fetch` komutunun:
  - Aktif entegrasyonlarla **idempotent** çalıştığı,
  - Hata durumlarında diğer entegrasyonlarla devam ettiği,
  - Kopya sipariş oluşturmadığı testlerle güvence altına alınmıştır.

**API ve web katmanı testleri:**
- `/api/orders` uç noktasında:
  - Arama,
  - Filtreleme,
  - Sayfalama,
  - `normalized_status` alanının doğru dönmesi doğrulanır.

**Webhook ve güvenlik testleri:**
- Webhook servisinde:
  - Abonelik,
  - Kimlik doğrulama (Basic/API Key),
  - Retry sayacı,
  - Pasif webhook’ları atlama senaryoları test edilmiştir.

**Teknik uyumluluk:**
- Tüm `/** @test */` anotasyonları PHPUnit 11 uyumlu `#[Test]` attribute’larına dönüştürülmüştür.
- PHP 8.5 ile gelen `PDO::MYSQL_ATTR_SSL_CA` deprecation’ı `Pdo\Mysql::ATTR_SSL_CA` ile güncellenmiştir.
- Unit ve feature testleri uyarısız ve başarıyla geçmektedir.

Bu yapı sayesinde hem iş kuralları hem de entegrasyon ve zamanlayıcı akışları regresyonlara karşı korunmaktadır.
