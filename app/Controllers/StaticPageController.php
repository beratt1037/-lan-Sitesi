<?php

namespace App\Controllers;

class StaticPageController extends Controller
{
    private $pages = [
        'hakkimizda' => ['title' => 'Hakkımızda', 'group' => 'Kurumsal', 'summary' => 'BeratToraman, alıcı ve satıcıları güvenli, hızlı ve sade bir ilan deneyiminde buluşturan yerel bir ilan platformudur.'],
        'surdurulebilirlik' => ['title' => 'Sürdürülebilirlik', 'group' => 'Kurumsal', 'summary' => 'Dijital ilan deneyimini kaynakları daha verimli kullanan, şeffaf ve erişilebilir bir yapıya taşımayı hedefliyoruz.'],
        'insan-kaynaklari' => ['title' => 'İnsan Kaynakları', 'group' => 'Kurumsal', 'summary' => 'Ürün, teknoloji, operasyon ve müşteri deneyimi ekipleriyle kullanıcılar için daha iyi bir pazar yeri geliştiriyoruz.'],
        'haberler' => ['title' => 'Haberler', 'group' => 'Kurumsal', 'summary' => 'Platform yenilikleri, kategori duyuruları ve güvenli alışveriş bilgilendirmeleri bu sayfada yayınlanır.'],
        'site-haritasi' => ['title' => 'Site Haritası', 'group' => 'Kurumsal', 'summary' => 'Kategorilere, hesap işlemlerine ve destek sayfalarına hızlıca ulaşabileceğiniz yönlendirme merkezi.'],
        'iletisim' => ['title' => 'İletişim', 'group' => 'Kurumsal', 'summary' => 'Sorularınız, önerileriniz ve destek talepleriniz için bize ulaşabileceğiniz kanallar.'],
        'doping' => ['title' => 'Doping', 'group' => 'Hizmetlerimiz', 'summary' => 'İlanınızın daha görünür olması için öne çıkarma ve vitrin alanı seçenekleri sunulur.'],
        's-param-guvende' => ['title' => 'S-Param Güvende', 'group' => 'Hizmetlerimiz', 'summary' => 'Alıcı ve satıcı arasında ödeme sürecini daha kontrollü ve takip edilebilir hale getiren güvenli işlem deneyimi.'],
        's-param-guvende-bilgi' => ['title' => 'S-Param Güvende', 'group' => 'Hizmetlerimiz', 'summary' => 'Alıcı ve satıcı arasında ödeme sürecini daha kontrollü ve takip edilebilir hale getiren güvenli işlem deneyimi.'],
        'guvenli-e-ticaret' => ['title' => 'Güvenli e-Ticaret', 'group' => 'Hizmetlerimiz', 'summary' => 'Ürün alım satımında ödeme, teslimat ve iade adımlarını daha güvenli yürütmek için tasarlanan hizmet.'],
        'guvenli-e-ticaret-bilgi' => ['title' => 'Güvenli e-Ticaret', 'group' => 'Hizmetlerimiz', 'summary' => 'Ürün alım satımında ödeme, teslimat ve iade adımlarını daha güvenli yürütmek için tasarlanan hizmet.'],
        'reklam' => ['title' => 'Reklam', 'group' => 'Hizmetlerimiz', 'summary' => 'Markanızı doğru kullanıcılarla buluşturmak için kategori ve konum odaklı reklam çözümleri.'],
        'mobil' => ['title' => 'Mobil', 'group' => 'Hizmetlerimiz', 'summary' => 'İlanlara her yerden ulaşmak ve hesabınızı kolayca yönetmek için mobil uyumlu deneyim.'],
        'oto-king' => ['title' => 'Oto King', 'group' => 'Hizmetlerimiz', 'summary' => 'Araç bakım, ekspertiz ve onarım ihtiyaçları için yönlendirici servis bilgileri.'],
        'magazam' => ['title' => 'Mağazam', 'group' => 'Mağazalar', 'summary' => 'Kurumsal satıcıların ilanlarını düzenli, güvenilir ve markalı bir vitrinde yayınlayabildiği alan.'],
        'neden-magaza' => ['title' => 'Neden Mağaza?', 'group' => 'Mağazalar', 'summary' => 'Düzenli satış yapan kullanıcılar için daha güçlü görünürlük, yönetim ve güven algısı sağlar.'],
        'magaza-acmak-istiyorum' => ['title' => 'Mağaza Açmak İstiyorum', 'group' => 'Mağazalar', 'summary' => 'Mağaza başvurusu, kategori seçimi ve yayın süreci hakkında temel bilgiler.'],
        'guvenli-alisveris-ipuclari' => ['title' => 'Güvenli Alışverişin İpuçları', 'group' => 'Gizlilik ve Kullanım', 'summary' => 'İlan incelerken, ödeme yaparken ve satıcıyla görüşürken dikkat edilmesi gereken pratik güvenlik önerileri.'],
        'sozlesmeler-ve-kurallar' => ['title' => 'Sözleşmeler ve Kurallar', 'group' => 'Gizlilik ve Kullanım', 'summary' => 'Platform kullanımında geçerli temel kurallar, ilan yayın ilkeleri ve üyelik sorumlulukları.'],
        'hesap-sozlesmesi' => ['title' => 'Hesap Sözleşmesi', 'group' => 'Gizlilik ve Kullanım', 'summary' => 'Üyelik hesabının açılması, kullanılması ve güvenliğinin korunmasına ilişkin esaslar.'],
        'kullanim-kosullari' => ['title' => 'Kullanım Koşulları', 'group' => 'Gizlilik ve Kullanım', 'summary' => 'Siteyi kullanırken kabul edilen hizmet koşulları ve kullanıcı yükümlülükleri.'],
        'kisisel-verilerin-korunmasi' => ['title' => 'Kişisel Verilerin Korunması', 'group' => 'Gizlilik ve Kullanım', 'summary' => 'Kişisel verilerin işlenmesi, saklanması ve kullanıcı haklarına ilişkin bilgilendirme.'],
        'yardim-ve-islem-rehberi' => ['title' => 'Yardım ve İşlem Rehberi', 'group' => 'Gizlilik ve Kullanım', 'summary' => 'İlan verme, favoriye ekleme, hesap yönetimi ve güvenli işlem adımları için rehber.'],
        'sahiblog' => ['title' => 'Sahiblog', 'group' => 'Bizi Takip Edin', 'summary' => 'Kategori trendleri, alışveriş önerileri ve ilan deneyimini kolaylaştıran yazılar.'],
        'facebook' => ['title' => 'Facebook', 'group' => 'Bizi Takip Edin', 'summary' => 'Sosyal medya duyuruları ve topluluk paylaşımları için Facebook kanalımız.'],
        'x' => ['title' => 'X', 'group' => 'Bizi Takip Edin', 'summary' => 'Güncel bildirimleri ve kısa duyuruları takip edebileceğiniz sosyal kanal.'],
        'linkedin' => ['title' => 'LinkedIn', 'group' => 'Bizi Takip Edin', 'summary' => 'Kurumsal gelişmeler ve iş dünyasına yönelik paylaşımlar.'],
        'instagram' => ['title' => 'Instagram', 'group' => 'Bizi Takip Edin', 'summary' => 'Görsel hikayeler, kategori öne çıkanları ve platform duyuruları.'],
        'youtube' => ['title' => 'YouTube', 'group' => 'Bizi Takip Edin', 'summary' => 'Rehber videolar, tanıtımlar ve güvenli alışveriş içerikleri.'],
        'arac-degerleme' => ['title' => 'Araç Değerleme', 'group' => 'Oto360', 'summary' => 'Aracınızın piyasa koşullarına göre yaklaşık değerini anlamanıza yardımcı olan bilgilendirme alanı.'],
        'arac-karsilastirma' => ['title' => 'Araç Karşılaştırma', 'group' => 'Oto360', 'summary' => 'Farklı araçların fiyat, donanım ve kullanım avantajlarını karşılaştırmaya yönelik rehber.'],
        'arac-hasar-sorgulama' => ['title' => 'Araç Hasar Sorgulama', 'group' => 'Oto360', 'summary' => 'İkinci el araç alımında geçmiş kayıtları kontrol etmenin önemini anlatan bilgilendirme.'],
        'emlak-endeksi' => ['title' => 'Emlak Endeksi', 'group' => 'Emlak360', 'summary' => 'Bölgesel fiyat eğilimleri ve emlak piyasasını takip etmeye yönelik özet bilgiler.'],
        'gayrimenkul-ekspertiz' => ['title' => 'Gayrimenkul Ekspertiz', 'group' => 'Emlak360', 'summary' => 'Taşınmaz değerleme ve inceleme süreçlerinde dikkat edilmesi gereken başlıklar.'],
        'kredi-teklifleri' => ['title' => 'Kredi Teklifleri', 'group' => 'Hizmetlerimiz', 'summary' => 'Araç ve konut finansmanı seçeneklerini değerlendirirken dikkat edilecek temel noktalar.'],
        'emlak-alim-rehberi' => ['title' => 'Emlak Alım Rehberi', 'group' => 'Emlak360', 'summary' => 'Konut veya iş yeri satın alırken kontrol edilmesi gereken adımlar.'],
        'emlak-kiralama-rehberi' => ['title' => 'Emlak Kiralama Rehberi', 'group' => 'Emlak360', 'summary' => 'Kiralama sürecinde sözleşme, depozito ve teslim şartlarına dair rehber.'],
        'emlak-satis-rehberi' => ['title' => 'Emlak Satış Rehberi', 'group' => 'Emlak360', 'summary' => 'Emlak ilanınızı yayına hazırlarken fotoğraf, açıklama ve fiyatlandırma önerileri.'],
        'hikayeni-paylas' => ['title' => 'Hikayeni Paylaş', 'group' => 'Seçtiklerimiz', 'summary' => 'Platform deneyiminizi ve başarılı alım satım hikayelerinizi paylaşabileceğiniz alan.'],
        'efsane-ilanlar' => ['title' => 'Efsane İlanlar', 'group' => 'Seçtiklerimiz', 'summary' => 'Dikkat çeken, eğlenceli veya kullanıcılar tarafından çok ziyaret edilen ilan seçkileri.'],
        'ilginc-ilanlar' => ['title' => 'İlginç İlanlar', 'group' => 'Seçtiklerimiz', 'summary' => 'Sıra dışı ürünler, farklı açıklamalar ve merak uyandıran ilanlar.'],
    ];

    public function show($slug)
    {
        $page = $this->pages[$slug] ?? null;

        if (!$page) {
            http_response_code(404);
            $page = [
                'title' => 'Sayfa Bulunamadı',
                'group' => 'Bilgilendirme',
                'summary' => 'Aradığınız sayfa kaldırılmış veya taşınmış olabilir.',
            ];
        }

        $page['slug'] = $slug;
        $this->view('layouts/static', [
            'pageTitle' => $page['title'],
            'page' => $page,
            'contentView' => 'static/show',
        ]);
    }
}
