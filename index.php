<?php
// Tentukan model dan API endpoint
$apiUrl = "https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash-preview-05-20:generateContent";
// Variabel API Key. JANGAN diisi di sini. Biarkan kosong, dan Canvas akan menyediakannya saat runtime.
$apiKey = ""; 

/**
 * Fungsi untuk memanggil Gemini API
 * @param string $prompt Pesan pengguna
 * @param string $apiKey Kunci API
 * @param string $apiUrl URL API
 * @return array Hasil respons
 */
function callGeminiApi(string $prompt, string $apiKey, string $apiUrl): array {
    $payload = [
        "contents" => [
            [
                "parts" => [
                    ["text" => $prompt]
                ]
            ]
        ],
        // Kami dapat menambahkan systemInstruction di sini untuk memandu respons model,
        // tetapi untuk kesederhanaan, kami membiarkannya standar.
    ];

    $ch = curl_init();
    
    // Gunakan apiKey sebagai parameter query
    curl_setopt($ch, CURLOPT_URL, $apiUrl . "?key=" . $apiKey);
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
    ]);

    // Lakukan panggilan API
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);

    if ($httpCode === 200) {
        $data = json_decode($response, true);
        // Ekstrak teks respons
        $text = $data['candidates'][0]['content']['parts'][0]['text'] ?? "Maaf, Gemini tidak memberikan respons tekstual yang valid.";
        return ['success' => true, 'response' => $text];
    } else {
        // Tangani kesalahan HTTP atau cURL
        $errorMessage = "Kesalahan API ($httpCode): " . ($error ? $error : "Gagal memproses respons. Detail: $response");
        return ['success' => false, 'error' => $errorMessage];
    }
}

// === LOGIKA SISI SERVER PHP UNTUK AJAX ===
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['message'])) {
    // Pastikan header respons adalah JSON
    header('Content-Type: application/json');
    $userMessage = $_POST['message'];

    // Panggil fungsi utama untuk interaksi dengan Gemini
    $result = callGeminiApi($userMessage, $apiKey, $apiUrl);
    
    echo json_encode($result);
    exit; // Hentikan eksekusi skrip setelah mengirim respons JSON
}

// === TAMPILAN SISI KLIEN (HTML/CSS/JS) ===
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chatbot Gemini PHP</title>
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        /* Menggunakan font Inter */
        html { font-family: 'Inter', sans-serif; }
        /* Mengatur tinggi penuh untuk tampilan chat yang baik */
        #chat-container {
            max-height: 80vh; /* Maksimal tinggi 80% dari viewport */
            overflow-y: auto;
            scroll-behavior: smooth;
        }
    </style>
    <script>
        // Konfigurasi Tailwind untuk menggunakan font Inter
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Inter', 'sans-serif'],
                    },
                }
            }
        }
    </script>
</head>
<body class="bg-gray-50 flex flex-col items-center justify-start min-h-screen p-4">

    <!-- Kontainer Utama Chatbot -->
    <div class="w-full max-w-lg bg-white shadow-2xl rounded-xl flex flex-col h-[90vh]">
        
        <!-- Header -->
        <header class="p-4 bg-indigo-600 text-white rounded-t-xl shadow-md">
            <h1 class="text-xl font-bold">Asisten Chat Gemini (PHP)</h1>
            <p class="text-sm opacity-90">Didukung oleh model Google Gemini</p>
        </header>

        <!-- Area Pesan Chat -->
        <div id="chat-container" class="flex-grow p-4 space-y-4 overflow-y-auto">
            <!-- Pesan Sambutan dari Bot -->
            <div class="flex justify-start">
                <div class="bg-indigo-100 text-gray-800 p-3 rounded-tr-xl rounded-bl-xl rounded-br-xl max-w-xs md:max-w-md shadow-sm">
                    <p class="font-semibold text-indigo-700">Gemini Bot</p>
                    <p>Halo! Saya adalah chatbot yang didukung oleh Gemini. Silakan ajukan pertanyaan Anda!</p>
                </div>
            </div>
            <!-- Pesan-pesan chat akan dimasukkan di sini oleh JavaScript -->
        </div>

        <!-- Formulir Input Pesan -->
        <form id="chat-form" class="p-4 border-t border-gray-200 flex space-x-3">
            <input 
                type="text" 
                id="user-input" 
                placeholder="Ketik pesan Anda di sini..." 
                required
                autocomplete="off"
                class="flex-grow p-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition duration-150"
            >
            <button 
                type="submit" 
                id="send-button"
                class="bg-indigo-600 text-white p-3 rounded-lg font-semibold hover:bg-indigo-700 disabled:bg-indigo-400 transition duration-150 flex items-center justify-center shadow-lg"
            >
                Kirim
            </button>
        </form>
    </div>

    <!-- Modals dan Loading Indicator -->
    <div id="loading-indicator" class="fixed inset-0 bg-black bg-opacity-30 flex items-center justify-center z-50 hidden">
        <div class="bg-white p-4 rounded-lg shadow-xl flex items-center space-x-3">
            <svg class="animate-spin h-5 w-5 text-indigo-600" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
            </svg>
            <span class="text-indigo-600 font-medium">Memproses respons...</span>
        </div>
    </div>

    <!-- Skrip JavaScript Sisi Klien -->
    <script>
        const chatForm = document.getElementById('chat-form');
        const userInput = document.getElementById('user-input');
        const chatContainer = document.getElementById('chat-container');
        const sendButton = document.getElementById('send-button');
        const loadingIndicator = document.getElementById('loading-indicator');

        /**
         * Menambahkan pesan ke antarmuka chat
         * @param {string} message Teks pesan
         * @param {string} sender 'user' atau 'bot'
         */
        function addMessage(message, sender) {
            const messageWrapper = document.createElement('div');
            messageWrapper.classList.add('flex', sender === 'user' ? 'justify-end' : 'justify-start');

            const messageBubble = document.createElement('div');
            // Menentukan warna dan tata letak berdasarkan pengirim
            if (sender === 'user') {
                messageBubble.classList.add(
                    'bg-indigo-600', 'text-white', 'p-3', 
                    'rounded-tl-xl', 'rounded-tr-xl', 'rounded-bl-xl', 
                    'max-w-xs', 'md:max-w-md', 'shadow-md'
                );
            } else {
                messageBubble.classList.add(
                    'bg-gray-100', 'text-gray-800', 'p-3', 
                    'rounded-tr-xl', 'rounded-bl-xl', 'rounded-br-xl', 
                    'max-w-xs', 'md:max-w-md', 'shadow-sm'
                );
                // Tambahkan nama Bot untuk pesan dari Gemini
                const botName = document.createElement('p');
                botName.classList.add('font-semibold', 'text-indigo-700', 'mb-1');
                botName.textContent = 'Gemini Bot';
                messageBubble.appendChild(botName);
            }
            
            // Format teks (misalnya, ganti baris)
            const formattedMessage = message.replace(/\n/g, '<br>');
            const messageText = document.createElement('p');
            messageText.innerHTML = formattedMessage;
            
            if (sender === 'bot') {
                // Untuk Bot, tambahkan pesan setelah nama Bot
                messageBubble.appendChild(messageText);
            } else {
                // Untuk User, pesan adalah konten utama
                messageBubble.appendChild(messageText);
            }

            messageWrapper.appendChild(messageBubble);
            chatContainer.appendChild(messageWrapper);
            
            // Gulir ke bawah agar pesan terbaru terlihat
            chatContainer.scrollTop = chatContainer.scrollHeight;
        }

        /**
         * Menampilkan atau menyembunyikan indikator loading
         * @param {boolean} isLoading Status loading
         */
        function setLoading(isLoading) {
            sendButton.disabled = isLoading;
            userInput.disabled = isLoading;
            loadingIndicator.classList.toggle('hidden', !isLoading);
            if (isLoading) {
                sendButton.innerHTML = '<svg class="animate-spin h-5 w-5 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>';
            } else {
                sendButton.textContent = 'Kirim';
            }
        }

        /**
         * Logika utama untuk mengirim pesan
         * Menggunakan fetch untuk memanggil skrip PHP yang sama
         */
        chatForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const message = userInput.value.trim();
            if (!message) return;

            // 1. Tampilkan pesan pengguna
            addMessage(message, 'user');
            userInput.value = '';

            // 2. Tampilkan loading dan nonaktifkan input
            setLoading(true);
            
            // 3. Persiapan data untuk POST
            const formData = new FormData();
            formData.append('message', message);

            try {
                // Menggunakan fetch untuk memanggil skrip PHP (chatbot.php)
                const response = await fetch('chatbot.php', {
                    method: 'POST',
                    body: formData
                });
                
                if (!response.ok) {
                    throw new Error(`Kesalahan HTTP! Status: ${response.status}`);
                }

                const data = await response.json();
                
                if (data.success) {
                    // 4. Tampilkan respons dari Gemini Bot
                    addMessage(data.response, 'bot');
                } else {
                    // 4. Tampilkan pesan error dari PHP/Gemini
                    console.error("Kesalahan respons API:", data.details || data.error);
                    addMessage(`Terjadi kesalahan: ${data.error || 'Gagal menerima respons.'}`, 'bot');
                }

            } catch (error) {
                // 5. Tangani kesalahan jaringan atau parsing
                console.error("Kesalahan Jaringan/Fetch:", error);
                addMessage(`Kesalahan koneksi: Gagal menghubungi server atau API. Coba lagi.`, 'bot');
            } finally {
                // 6. Sembunyikan loading dan aktifkan input kembali
                setLoading(false);
                userInput.focus();
            }
        });
        
        // Atur fokus pada input saat halaman dimuat
        document.addEventListener('DOMContentLoaded', () => {
            userInput.focus();
        });

    </script>
</body>
</html>
