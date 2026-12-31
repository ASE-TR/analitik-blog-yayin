# analitik-blog-yayin

analitikulasim.com/blog için yayın kuyruğu. Sitedeki "Analitik Blog Yayın" eklentisi bu depoyu saatte bir ve her gönderimde okur; `index.json`'da olup sitede olmayan yazıları yayınlar.

## Yeni yazı ekleme
1. `yazilar/<YYYY-AA-GG>-<dil>-<kısa-ad>/` klasörü aç:
   - `icerik.html` — yalnız yazı gövdesi (H2/H3, p, ul/ol, table, a, strong, em). H1 yok.
   - `yazi.json` — `baslik, slug, dil (tr|en), kategori [ID], odak, seo_baslik, meta, ozet, kapak, kapak_alt, durum (publish|draft)`; isteğe bağlı `ceviri: {"tr": <WP ID>}` ya da `{"tr": "<klasör adı>"}`.
   - `kapak.jpg` — `python3 kapak.py <foto ID> "Kapak başlığı" "Etiket" yazilar/<klasör>/kapak.jpg`
2. Klasör adını `index.json` listesinin sonuna ekle, commit + push.

Bir yazı bir kez yayınlanır; sonra yapılan değişiklikler siteye taşınmaz (düzeltme WordPress'te yapılır). Aynı slug sitede varsa atlanır.

Fotoğraflar: `assets/fotolar/<ID>.jpg` (ID = WordPress medya ID'si). Eklenti: `assets/analitik-blog-yayin.zip`.

## Dikkat
- `seo_baslik` ve `meta` içinde `%` işareti kullanma (Yoast `%%...%%` değişkeni sanıp siliyor: "%10 ve %20" → boş). Yerine "yüzde 10" yaz.
