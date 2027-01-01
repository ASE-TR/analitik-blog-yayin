# Kapak tekmil kaydı

Kural (Ahmet, 14.12.2026): Her yeni yazıda kapak kalite ve tasarımda bir adım daha iyi olsun.
Şablonun kimliği korunur: beyaz perdeli fotoğraf, üstte ortada camgöbeği→lacivert gradyanlı logo kutusu,
ortada Barlow Bold Italic siyah başlık, sol altta aynı gradyanlı kategori etiketi. Emoji, krem/terrakota,
sol kenarlıklı kutu yok. Kişi/kadın/tören fotoğrafı yok.

Her seferinde TEK, ölçülü bir iyileştirme yap; önceki kapakla yan yana bak; daha iyi değilse geri al.

Fikir havuzu (sırayla ya da gerekene göre):
- Başlık satırlarını dengeli böl (son satır tek kelime kalmasın)
- Başlık arkasına çok hafif, geniş beyaz parıltı (okunurluk)
- Fotoğrafta konu yerine göre kırpma odağı (yazi.json'a "kapak_odak": "ust|orta|alt")
- Perde yoğunluğunu fotoğraf parlaklığına göre otomatik ayarla
- Etiket ve logo kutusuna çok ince gölge
- Başlıkta kilit kelimeyi lacivert (#024EAE) yap
- 2x çözünürlükte çizip küçült (daha keskin kenar), JPEG kalitesini dosya boyutuyla dengele
- Alt kenarda ince gradyan çizgi

## Kayıt
- 2026-12-14 · v1: kapak.py (1440×810, JPEG 0.88, 4× örneklenmiş yuvarlak köşeler, etiket metni ölçüye göre ortalı).
- 2026-12-16 · v2: Başlığın arkasına geniş, yumuşak beyaz parıltı (harf maskesi 31 px genişletilip 28 px bulanıklaştırıldı, %60 yoğunluk). Fotoğraf dokusu harflerin arkasında bastırıldı, şablon kimliği aynı. Önceki kapakla (v1) yan yana bakıldı, okunurluk daha iyi.
- 2026-12-23 · v3: Dengeli satır bölme. Başlık "A: B" biçimindeyse iki nokta üst üsteden sonra satır kırılır ve her parça kendi içinde dengelenir; değilse aynı satır sayısında en dengeli bölünme seçilir. Son satırda tek kelime kalmaz, sayı satır başına düşmez ("Law / 4734" yok). Eski sürümle yan yana bakıldı: "... Does Not / Apply" yerine "IFI-Funded Tenders in Turkey: / When Law 4734 / Does Not Apply". 2026-12-16 kapağı aynı kalıyor (geriye dönük değişiklik yok).
- 2026-12-30 · v4: Logo kutusu ve kategori etiketinin altına çok ince, yumuşak lacivert gölge (bulanıklık 8–10 px, %24–28 yoğunluk, logo kutusunda 5 px aşağı, etikette 3 px yukarı). Kutular perdeli fotoğraftan hafifçe ayrılıyor, şablon kimliği aynı. v3 kapakla (aynı foto 192 ve başlık) yan yana bakıldı; fark ölçülü ama kutular daha net okunuyor, korundu. Not: başlıkta "?" sonrası kırılma v3 kuralına girmiyor; bu yazıda başlık "Yapım İşlerinde / Geçici Kabul Nedir?" biçiminde kısa tutuldu.
- 2027-01-01 · v5: Başlıkta kilit ifade lacivert (#024EAE). kapak.py isteğe bağlı 5. argüman alır (ör. "Süre Uzatımı"); eşleşen kelimeler lacivert, geri kalanı siyah çizilir, satır ortalaması değişmez. Argüman verilmezse kapak v4 ile aynıdır. v4 kapakla (2026-12-30, "Geçici Kabul Nedir?") yan yana bakıldı: konu kelimesi ilk bakışta öne çıkıyor, logo ve etiketle aynı renk ailesinde; korundu.
