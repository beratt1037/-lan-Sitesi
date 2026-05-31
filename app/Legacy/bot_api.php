<?php
// bot_api - GROQ (Llama 3) - HIZLI VE ÜCRETSİZ SÜRÜM

// 1. Temel Ayarlar
header('Content-Type: application/json; charset=utf-8');
error_reporting(0); // Hataları kullanıcıya gösterme
ini_set('display_errors', 0);
session_start();

// -----------------------------------------------------------
// 2. SENİN GROQ API ANAHTARIN
// -----------------------------------------------------------
$apiKey = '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'; 

// Hangi Modeli Kullanalım?
// Groq üzerindeki en güçlü ve ücretsiz model: Llama 3.3 70B
$model = "llama-3.3-70b-versatile"; 

// -----------------------------------------------------------
// 3. HAFIZA TEMİZLİĞİ (Eski sistemle çakışmasın diye)
// -----------------------------------------------------------
if (!isset($_SESSION['provider']) || $_SESSION['provider'] != 'groq') {
    unset($_SESSION['chat_history']);
    $_SESSION['chat_history'] = [];
    $_SESSION['provider'] = 'groq';
}

// -----------------------------------------------------------
// 4. KULLANICI MESAJINI AL
// -----------------------------------------------------------
$inputJSON = file_get_contents('php://input');
$input = json_decode($inputJSON, TRUE);
$userMessage = $input['message'] ?? '';

// Mesaj boşsa varsayılan cevap ver
if (empty($userMessage)) {
    echo json_encode(['reply' => 'Merhaba! Ben beroAI. Size nasıl yardımcı olabilirim?']);
    exit;
}

// -----------------------------------------------------------
// 5. MESAJLARI HAZIRLA (Sistem + Geçmiş + Yeni Mesaj)
// -----------------------------------------------------------
$messages = [];

// (A) Sisteme Kim Olduğunu Öğretelim
$messages[] = [
    'role' => 'system', 
    'content' => "Sen 'BeratToraman.com' ilan platformunun asistanısın. Adın 'beroAI'.
                  Türkçe konuş. Samimi, yardımsever ve kısa cevaplar ver.
                  Sitenin amacı: Ücretsiz ilan vermek, emlak, vasıta satışı.
                  Kullanıcı 'Nasılsın' derse iyiyim de, siteye davet et.
                  Siyaset, din, futbol konuşma. Sadece siteyle ilgili yardım et."
];

// (B) Geçmiş Konuşmaları Ekle (Hafıza)
if (!empty($_SESSION['chat_history'])) {
    foreach ($_SESSION['chat_history'] as $msg) {
        $messages[] = $msg;
    }
}

// (C) Yeni Mesajı Ekle
$messages[] = ['role' => 'user', 'content' => $userMessage];

// -----------------------------------------------------------
// 6. GROQ SUNUCUSUNA BAĞLAN (CURL)
// -----------------------------------------------------------
$url = 'https://api.groq.com/openai/v1/chat/completions';

$data = [
    "model" => $model,
    "messages" => $messages,
    "temperature" => 0.6, // Tutarlı ve mantıklı cevaplar için
    "max_tokens" => 512   // Cevap uzunluk sınırı
];

$ch = curl_init($url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Content-Type: application/json',
    'Authorization: Bearer ' . $apiKey
]);
curl_setopt($ch, CURLOPT_TIMEOUT, 10); // 10 saniye bekle (Groq çok hızlıdır)

$response = curl_exec($ch);

// Bağlantı hatası kontrolü
if(curl_errno($ch)){
    echo json_encode(['reply' => 'Bağlantı hatası: ' . curl_error($ch)]);
    exit;
}
curl_close($ch);

// -----------------------------------------------------------
// 7. CEVABI İŞLE VE GÖNDER
// -----------------------------------------------------------
$result = json_decode($response, true);

// API Hatası varsa
if (isset($result['error'])) {
    $hataMesaji = $result['error']['message'];
    echo json_encode(['reply' => 'Sistem hatası: ' . $hataMesaji]);
    exit;
}

// Cevap başarılıysa
if (isset($result['choices'][0]['message']['content'])) {
    $botReply = $result['choices'][0]['message']['content'];
    
    // Hafızaya Kaydet
    $_SESSION['chat_history'][] = ['role' => 'user', 'content' => $userMessage];
    $_SESSION['chat_history'][] = ['role' => 'assistant', 'content' => $botReply];

    // Hafıza çok dolmasın (Son 6 mesajı tut)
    if (count($_SESSION['chat_history']) > 6) {
        $_SESSION['chat_history'] = array_slice($_SESSION['chat_history'], -6);
    }

    echo json_encode(['reply' => $botReply]);
} else {
    echo json_encode(['reply' => 'Şu an cevap veremiyorum. Lütfen sayfayı yenileyip tekrar dene.']);
}
?>
