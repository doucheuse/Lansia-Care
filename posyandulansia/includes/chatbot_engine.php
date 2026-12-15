<?php
/**
 * Mesin Asisten Tanya-Jawab Posyandu Lansia berbasis Gemini AI & Knowledge Base resmi.
 * Aturan bisnis wajib (PRD FR-05 & Panduan Operasional):
 * 1. Hanya membaca entri posyandu_knowledge dengan validation_status = 'Disetujui'.
 * 2. Guardrail Non-Medis & Darurat: menolak diagnosis penyakit atau resep obat dan menyarankan Puskesmas/PSC 119 + Eskalasi WA.
 * 3. Guardrail Anti-Halusinasi: jika tidak cocok di KB Disetujui, jangan mengarang jawaban; arahkan ke WhatsApp kader.
 * 4. Guardrail Privasi UU PDP: deteksi & sensor digit NIK/KK/HP sebelum dikirim ke AI atau dicatat ke question_logs.
 * 5. Fallback lokal deterministik otomatis bila API Gemini tidak terjangkau/gangguan jaringan.
 */

require_once __DIR__ . '/helper.php';

/**
 * Mengembalikan daftar token asli beserta kelompok sinonim per kata agar skor tidak membengkak.
 *
 * @return array<int, array{word: string, variants: string[], is_generic: bool}>
 */
function extract_query_concepts(string $text): array
{
    $lower = mb_strtolower($text, 'UTF-8');
    $clean = preg_replace('/[^\p{L}\p{N}\s]/u', ' ', $lower) ?? $lower;

    $synonyms = [
        'kapan'    => ['jadwal', 'tanggal'],
        'dino'     => ['jadwal', 'hari'],
        'dimana'   => ['lokasi', 'tempat', 'balai'],
        'ngendi'   => ['lokasi', 'tempat'],
        'nggawa'   => ['bawa', 'dibawa', 'syarat'],
        'bawa'     => ['dibawa', 'syarat', 'berkas'],
        'syarate'  => ['syarat', 'berkas'],
        'mbayar'   => ['bayar', 'gratis'],
        'bayar'    => ['gratis', 'biaya'],
        'piro'     => ['gratis', 'biaya'],
        'jam'      => ['jam', 'pukul', 'buka'],
        'buka'     => ['jam', 'pendaftaran'],
        'tensi'    => ['tensi', 'tekanan darah'],
        'gulo'     => ['gula'],
        'mlaku'    => ['senam', 'olahraga', 'fisik'],
        'olahraga' => ['senam', 'bbtt', 'fisik'],
        'mangan'   => ['gizi', 'makan', 'pmt'],
        'ngombe'   => ['minum', 'air'],
        'untu'     => ['gigi', 'mulut'],
        'omah'     => ['rumah', 'home'],
        'ilang'    => ['hilang', 'kms'],
        'daftar'   => ['pendaftaran', 'masuk akun', 'kms'],
    ];

    $stopwords = [
        'yang', 'dan', 'di', 'ke', 'dari', 'apa', 'saja', 'ada', 'untuk', 'bisa', 'mau',
        'tanya', 'bu', 'pak', 'kader', 'ya', 'kah', 'ini', 'itu', 'saya', 'kula', 'simbah',
        'besok', 'harus', 'atau', 'jika', 'bila', 'tentang', 'seputar', 'cara', 'berapa',
    ];

    $genericWords = ['kapan', 'dino', 'dimana', 'ngendi', 'posyandu', 'lansia', 'bausasran', 'jam', 'buka', 'gratis'];

    $rawTokens = preg_split('/\s+/u', trim($clean), -1, PREG_SPLIT_NO_EMPTY) ?: [];
    $seen = [];
    $concepts = [];

    foreach ($rawTokens as $tok) {
        if (mb_strlen($tok, 'UTF-8') < 2 || in_array($tok, $stopwords, true) || isset($seen[$tok])) {
            continue;
        }
        $seen[$tok] = true;
        $variants = array_values(array_unique(array_merge([$tok], $synonyms[$tok] ?? [])));
        $concepts[] = [
            'word'       => $tok,
            'variants'   => $variants,
            'is_generic' => in_array($tok, $genericWords, true),
        ];
    }

    return $concepts;
}

/**
 * Mengecek apakah pertanyaan meminta diagnosis klinis, resep obat, atau gejala darurat akut.
 */
function is_medical_advice_query(string $text): bool
{
    $lower = mb_strtolower($text, 'UTF-8');

    $isServiceInfo = (bool) preg_match('/\b(gratis|biaya|bayar|jadwal|jam|pendaftaran|dibawa|syarat|berkas|alur|meja|puasa)\b/u', $lower);
    $asksPrescriptionOrDiagnosis = (bool) preg_match(
        '/\b(obatnya|resep|dosis|minum obat apa|sakit apa|diagnosis|diagnosa|penyakit apa|mengobati|sembuh|komplikasi)\b/u',
        $lower
    );

    if ($asksPrescriptionOrDiagnosis) {
        return true;
    }

    if (!$isServiceInfo) {
        $symptomPatterns = [
            '/\b(pusing|linu|nyeri|sakit kepala|sesak|nyeri dada|pingsan|mual|muntah|demam|diare|bengkak|gatal)\b/u',
            '/\b(paracetamol|amlodipine|metformin|antibiotik|obat darah tinggi|obat gula|obat nyeri)\b/u',
        ];
        foreach ($symptomPatterns as $pattern) {
            if (preg_match($pattern, $lower)) {
                return true;
            }
        }
    }

    return false;
}

function fetch_approved_knowledge(PDO $pdo): array
{
    $stmt = $pdo->query(
        "SELECT id, km_code, title, category, subcategory, keywords, content, extra_note, owner_source, updated_at
         FROM posyandu_knowledge
         WHERE validation_status = 'Disetujui'
         ORDER BY km_code ASC"
    );
    return $stmt->fetchAll();
}

function fetch_upcoming_schedules(PDO $pdo): array
{
    $stmt = $pdo->query(
        "SELECT tanggal_kegiatan, jam_mulai, jam_selesai, wilayah_rw, nama_lokasi, alamat_detail, tema_kegiatan
         FROM jadwal_posyandu
         WHERE status = 'Terjadwal' AND tanggal_kegiatan >= CURDATE()
         ORDER BY tanggal_kegiatan ASC
         LIMIT 3"
    );
    $rows = $stmt->fetchAll();
    if ($rows) {
        return $rows;
    }

    return $pdo->query(
        "SELECT tanggal_kegiatan, jam_mulai, jam_selesai, wilayah_rw, nama_lokasi, alamat_detail, tema_kegiatan
         FROM jadwal_posyandu
         WHERE status = 'Terjadwal'
         ORDER BY tanggal_kegiatan DESC
         LIMIT 1"
    )->fetchAll();
}

function post_gemini_json(string $url, string $apiKey, array $payload, int $timeout): ?array
{
    $jsonBody = json_encode($payload, JSON_UNESCAPED_UNICODE);
    if ($jsonBody === false) {
        return null;
    }

    $rawResponse = false;
    $httpCode = 0;

    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        if ($ch === false) {
            return null;
        }
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => $timeout,
            CURLOPT_CONNECTTIMEOUT => min(5, $timeout),
            CURLOPT_HTTPHEADER     => [
                'Content-Type: application/json',
                'x-goog-api-key: ' . $apiKey,
            ],
            CURLOPT_POSTFIELDS     => $jsonBody,
        ]);
        $rawResponse = curl_exec($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErr = curl_error($ch);
        curl_close($ch);

        if ($rawResponse === false) {
            error_log('Gemini cURL error: ' . $curlErr);
            return null;
        }
    } else {
        $context = stream_context_create([
            'http' => [
                'method'        => 'POST',
                'header'        => "Content-Type: application/json\r\nx-goog-api-key: " . $apiKey . "\r\n",
                'content'       => $jsonBody,
                'timeout'       => $timeout,
                'ignore_errors' => true,
            ],
        ]);
        $rawResponse = @file_get_contents($url, false, $context);
        if ($rawResponse === false) {
            error_log('Gemini HTTP stream request failed.');
            return null;
        }
        if (!empty($http_response_header[0]) && preg_match('/\s(\d{3})\s/', $http_response_header[0], $m)) {
            $httpCode = (int) $m[1];
        }
    }

    if ($httpCode < 200 || $httpCode >= 300) {
        error_log('Gemini HTTP ' . $httpCode . ': ' . substr((string) $rawResponse, 0, 300));
        return null;
    }

    $decoded = json_decode((string) $rawResponse, true);
    return is_array($decoded) ? $decoded : null;
}

function ask_gemini_chatbot(string $safeQuestion, array $kbRows, array $schedules): ?array
{
    if (!defined('GEMINI_API_KEY') || GEMINI_API_KEY === '' || !$kbRows) {
        return null;
    }

    $model = defined('GEMINI_MODEL') && GEMINI_MODEL !== '' ? GEMINI_MODEL : 'gemini-3.5-flash-lite';
    $timeout = defined('GEMINI_API_TIMEOUT') ? max(5, (int) GEMINI_API_TIMEOUT) : 15;
    $url = sprintf(
        'https://generativelanguage.googleapis.com/v1beta/models/%s:generateContent',
        rawurlencode($model)
    );

    $kbContextLines = [];
    foreach ($kbRows as $row) {
        $entryText = sprintf(
            "- [%s] %s (Kategori: %s / %s | Kata kunci: %s):\n  Isi: %s",
            $row['km_code'],
            $row['title'],
            $row['category'],
            $row['subcategory'],
            $row['keywords'],
            str_replace(["\r\n", "\r", "\n"], ' ', $row['content'])
        );
        if (!empty($row['extra_note'])) {
            $entryText .= "\n  Catatan: " . str_replace(["\r\n", "\r", "\n"], ' ', (string) $row['extra_note']);
        }
        $kbContextLines[] = $entryText;
    }

    $scheduleLines = [];
    foreach ($schedules as $sch) {
        $scheduleLines[] = sprintf(
            '- %s | %s | %s (%s) — %s',
            format_tanggal_id((string) $sch['tanggal_kegiatan']),
            format_waktu_wib((string) $sch['jam_mulai'], (string) $sch['jam_selesai']),
            $sch['nama_lokasi'],
            $sch['wilayah_rw'],
            $sch['alamat_detail']
        );
    }

    $userPrompt = "KNOWLEDGE BASE RESMI (HANYA STATUS DISETUJUI):\n"
        . implode("\n", $kbContextLines)
        . "\n\nJADWAL TERDEKAT RESMI:\n"
        . ($scheduleLines ? implode("\n", $scheduleLines) : '- Belum ada jadwal terjadwal.')
        . "\n\nPERTANYAAN WARGA:\n"
        . $safeQuestion;

    $systemInstruction = implode("\n", [
        'Anda adalah Asisten Layanan Cerdas Posyandu Lansia Kelurahan Bausasran, Kota Yogyakarta (Lansia Care).',
        'Jawablah pertanyaan warga lansia atau keluarga pendamping dengan bahasa Indonesia yang hangat, sopan, sederhana, mudah dipahami lansia, dan HANYA bersumber dari Knowledge Base Resmi serta Jadwal Terdekat Resmi yang diberikan.',
        '',
        'ATURAN WAJIB (GUARDRAILS):',
        '1. ANTI-HALUSINASI: DILARANG mengarang fakta, tanggal, alamat, nomor telepon, atau aturan di luar Knowledge Base Resmi dan Jadwal Terdekat Resmi. Jika topik tidak ada di KB, set decision = "not_found" dan km_code = null.',
        '2. GUARDRAIL MEDIS NON-DIAGNOSIS: Jika pengguna menanyakan diagnosis penyakit, keluhan fisik/gejala sakit untuk diobati, atau menanyakan nama/dosis obat yang harus diminum, set decision = "medical_guardrail" dan km_code = null.',
        '3. COCOK DENGAN KB (matched): Jika sesuai dengan salah satu entri KB Resmi, set decision = "matched", isi km_code persis sesuai kode KB (mis. "KM-02"), dan susun answer_lines berisi 2-5 kalimat/poin singkat ramah lansia yang 100% setia pada isi KB tersebut (boleh menyertakan detail jadwal terdekat resmi jika relevan dengan KM-01).',
    ]);

    $payload = [
        'systemInstruction' => ['parts' => [['text' => $systemInstruction]]],
        'contents'          => [['role' => 'user', 'parts' => [['text' => $userPrompt]]]],
        'generationConfig'  => [
            'temperature'      => 0.2,
            'responseMimeType' => 'application/json',
            'responseSchema'   => [
                'type'       => 'OBJECT',
                'properties' => [
                    'decision'     => ['type' => 'STRING', 'enum' => ['matched', 'medical_guardrail', 'not_found']],
                    'km_code'      => ['type' => 'STRING', 'nullable' => true],
                    'answer_lines' => ['type' => 'ARRAY', 'items' => ['type' => 'STRING']],
                    'extra_note'   => ['type' => 'STRING', 'nullable' => true],
                ],
                'required'   => ['decision', 'answer_lines'],
            ],
        ],
    ];

    $apiResponse = post_gemini_json($url, GEMINI_API_KEY, $payload, $timeout);
    if ($apiResponse === null) {
        return null;
    }

    $rawText = $apiResponse['candidates'][0]['content']['parts'][0]['text'] ?? null;
    if (!is_string($rawText) || trim($rawText) === '') {
        return null;
    }

    $parsed = json_decode($rawText, true);
    if (!is_array($parsed) || empty($parsed['decision'])) {
        return null;
    }

    $lines = [];
    if (!empty($parsed['answer_lines']) && is_array($parsed['answer_lines'])) {
        foreach ($parsed['answer_lines'] as $line) {
            $trimmed = trim((string) $line);
            if ($trimmed !== '') {
                $lines[] = $trimmed;
            }
        }
    }

    return [
        'decision'     => (string) $parsed['decision'],
        'km_code'      => isset($parsed['km_code']) ? trim((string) $parsed['km_code']) : null,
        'answer_lines' => $lines,
        'extra_note'   => isset($parsed['extra_note']) && trim((string) $parsed['extra_note']) !== ''
            ? trim((string) $parsed['extra_note'])
            : null,
    ];
}

function match_kb_locally(array $kbRows, string $safeQuestion): ?array
{
    $concepts = extract_query_concepts($safeQuestion);
    $lowerQuery = mb_strtolower($safeQuestion, 'UTF-8');

    $bestMatch = null;
    $bestScore = 0;

    foreach ($kbRows as $row) {
        $score = 0;
        $specificMatched = 0;
        $specificTotal = 0;

        $keywordsLower = mb_strtolower($row['keywords'], 'UTF-8');
        $titleLower = mb_strtolower($row['title'], 'UTF-8');
        $catLower = mb_strtolower($row['category'] . ' ' . $row['subcategory'], 'UTF-8');
        $contentLower = mb_strtolower($row['content'], 'UTF-8');

        $keywordParts = array_filter(array_map('trim', explode(',', $keywordsLower)));
        foreach ($keywordParts as $kwPhrase) {
            if (mb_strlen($kwPhrase, 'UTF-8') >= 4 && str_contains($lowerQuery, $kwPhrase)) {
                $score += 7;
            }
        }

        foreach ($concepts as $concept) {
            if (!$concept['is_generic']) {
                $specificTotal++;
            }

            $bestConceptWeight = 0;
            foreach ($concept['variants'] as $var) {
                $w = 0;
                if (str_contains($keywordsLower, $var)) {
                    $w = max($w, $concept['is_generic'] ? 2 : 6);
                }
                if (str_contains($titleLower, $var)) {
                    $w = max($w, $concept['is_generic'] ? 2 : 5);
                }
                if (str_contains($catLower, $var)) {
                    $w = max($w, $concept['is_generic'] ? 1 : 3);
                }
                if (str_contains($contentLower, $var)) {
                    $w = max($w, $concept['is_generic'] ? 1 : 2);
                }
                $bestConceptWeight = max($bestConceptWeight, $w);
            }

            if ($bestConceptWeight > 0) {
                $score += $bestConceptWeight;
                if (!$concept['is_generic']) {
                    $specificMatched++;
                }
            }
        }

        if ($specificTotal >= 2 && $specificMatched === 0) {
            continue;
        }

        if ($score > $bestScore) {
            $bestScore = $score;
            $bestMatch = $row;
        }
    }

    return ($bestMatch !== null && $bestScore >= 6) ? $bestMatch : null;
}

function build_and_log_medical_guardrail(PDO $pdo, string $safeQuestion, string $mode, bool $privacyWarning): array
{
    $guardrailText = 'Mohon maaf Bapak/Ibu, Asisten AI dan Kader Posyandu tidak memiliki wewenang memberikan diagnosis penyakit atau resep obat. Bila mengalami keluhan nyeri dada hebat, sesak napas, atau pingsan, segera hubungi PSC 119 atau IGD/Puskesmas Danurejan I terdekat. Anda juga dapat menghubungi kader melalui WhatsApp untuk pendampingan layanan.';

    $stmtLog = $pdo->prepare(
        'INSERT INTO question_logs (question_text, input_mode, matched_km_code, matched_category, bot_response, is_answered, is_medical_guardrail, follow_up_status)
         VALUES (:q, :mode, NULL, :cat, :resp, 1, 1, :status)'
    );
    $stmtLog->execute([
        ':q'      => $safeQuestion,
        ':mode'   => $mode,
        ':cat'    => 'Guardrail Medis',
        ':resp'   => $guardrailText,
        ':status' => 'Terjawab',
    ]);

    return [
        'ok'               => true,
        'type'             => 'medical_guardrail',
        'privacy_warning'  => $privacyWarning,
        'question_display' => $safeQuestion,
        'title'            => 'Informasi Bersifat Edukasi Posyandu — Bukan Diagnosis Medis',
        'response_text'    => $guardrailText,
        'time_label'       => date('H:i') . ' WIB',
        'log_id'           => (int) $pdo->lastInsertId(),
    ];
}

function build_and_log_matched_response(
    PDO $pdo,
    string $safeQuestion,
    string $mode,
    bool $privacyWarning,
    array $matchedRow,
    array $contentLines,
    ?string $extraNote = null
): array {
    $lines = $contentLines ?: array_values(array_filter(array_map('trim', preg_split('/\R/', (string) $matchedRow['content']) ?: [])));
    $finalExtraNote = !empty($matchedRow['extra_note']) ? $matchedRow['extra_note'] : $extraNote;

    $stmtLog = $pdo->prepare(
        'INSERT INTO question_logs (question_text, input_mode, matched_km_code, matched_category, bot_response, is_answered, is_medical_guardrail, follow_up_status)
         VALUES (:q, :mode, :km, :cat, :resp, 1, 0, :status)'
    );
    $stmtLog->execute([
        ':q'      => $safeQuestion,
        ':mode'   => $mode,
        ':km'     => $matchedRow['km_code'],
        ':cat'    => $matchedRow['category'],
        ':resp'   => implode("\n", $lines),
        ':status' => 'Terjawab',
    ]);

    return [
        'ok'               => true,
        'type'             => 'matched',
        'privacy_warning'  => $privacyWarning,
        'question_display' => $safeQuestion,
        'km_code'          => $matchedRow['km_code'],
        'title'            => $matchedRow['title'],
        'category'         => $matchedRow['category'],
        'owner_source'     => $matchedRow['owner_source'],
        'updated_at_fmt'   => format_tanggal_singkat_id($matchedRow['updated_at']),
        'content_lines'    => $lines,
        'extra_note'       => $finalExtraNote,
        'time_label'       => date('H:i') . ' WIB',
        'share_text'       => $matchedRow['title'] . " (" . $matchedRow['km_code'] . "):\n" . implode("\n", $lines),
        'log_id'           => (int) $pdo->lastInsertId(),
    ];
}

function build_and_log_not_found(PDO $pdo, string $safeQuestion, string $mode, bool $privacyWarning): array
{
    $notFoundText = 'Mohon maaf Bapak/Ibu, informasi mengenai pertanyaan tersebut belum tersedia pada dokumen resmi Posyandu Lansia Bausasran (KM-01 s.d. KM-09). Agar mendapat jawaban akurat, silakan hubungi Kader Posyandu langsung melalui tombol WhatsApp di bawah ini.';

    $stmtLog = $pdo->prepare(
        'INSERT INTO question_logs (question_text, input_mode, matched_km_code, matched_category, bot_response, is_answered, is_medical_guardrail, follow_up_status)
         VALUES (:q, :mode, NULL, NULL, :resp, 0, 0, :status)'
    );
    $stmtLog->execute([
        ':q'      => $safeQuestion,
        ':mode'   => $mode,
        ':resp'   => $notFoundText,
        ':status' => 'Perlu Tindak Lanjut',
    ]);

    return [
        'ok'               => true,
        'type'             => 'not_found',
        'privacy_warning'  => $privacyWarning,
        'question_display' => $safeQuestion,
        'title'            => 'Topik Belum Tersedia — Silakan Tanya Kader via WhatsApp',
        'response_text'    => $notFoundText,
        'time_label'       => date('H:i') . ' WIB',
        'log_id'           => (int) $pdo->lastInsertId(),
    ];
}

/**
 * Memproses pertanyaan warga, menjalankan guardrails, memanggil Gemini AI berbasis KB Disetujui,
 * dan mencatat ke question_logs (dengan fallback lokal jika koneksi API terganggu).
 */
function process_chatbot_question(PDO $pdo, string $rawQuestion, string $inputMode = 'text'): array
{
    $rawQuestion = trim($rawQuestion);
    $mode = $inputMode === 'voice' ? 'voice' : 'text';

    if ($rawQuestion === '' || mb_strlen($rawQuestion, 'UTF-8') < 2) {
        return [
            'ok'      => false,
            'message' => 'Mohon ketik pertanyaan terlebih dahulu sebelum mengirim.',
        ];
    }
    if (mb_strlen($rawQuestion, 'UTF-8') > 500) {
        $rawQuestion = mb_substr($rawQuestion, 0, 500, 'UTF-8');
    }

    // 1. Guardrail Privasi UU PDP
    $sanitized = sanitize_sensitive_input($rawQuestion);
    $safeQuestion = $sanitized['cleaned'];
    $privacyWarning = $sanitized['has_sensitive'];

    // 2. Guardrail Medis & Darurat
    if (is_medical_advice_query($safeQuestion)) {
        return build_and_log_medical_guardrail($pdo, $safeQuestion, $mode, $privacyWarning);
    }

    // 3. Ambil hanya KB berstatus 'Disetujui' dan jadwal terdekat
    $kbRows = fetch_approved_knowledge($pdo);
    $kbByCode = [];
    foreach ($kbRows as $row) {
        $kbByCode[$row['km_code']] = $row;
    }
    $schedules = fetch_upcoming_schedules($pdo);

    // 4. Utamakan Gemini AI dengan grounding KB Disetujui
    $aiResult = ask_gemini_chatbot($safeQuestion, $kbRows, $schedules);
    if ($aiResult !== null) {
        if ($aiResult['decision'] === 'medical_guardrail') {
            return build_and_log_medical_guardrail($pdo, $safeQuestion, $mode, $privacyWarning);
        }
        if ($aiResult['decision'] === 'matched') {
            $kmCode = $aiResult['km_code'] ?? '';
            if ($kmCode !== '' && isset($kbByCode[$kmCode])) {
                return build_and_log_matched_response(
                    $pdo,
                    $safeQuestion,
                    $mode,
                    $privacyWarning,
                    $kbByCode[$kmCode],
                    $aiResult['answer_lines'],
                    $aiResult['extra_note']
                );
            }
            return build_and_log_not_found($pdo, $safeQuestion, $mode, $privacyWarning);
        }
        if ($aiResult['decision'] === 'not_found') {
            return build_and_log_not_found($pdo, $safeQuestion, $mode, $privacyWarning);
        }
    }

    // 5. Fallback lokal bila API Gemini tidak terjangkau / gangguan jaringan
    $localMatch = match_kb_locally($kbRows, $safeQuestion);
    if ($localMatch !== null) {
        $lines = array_values(array_filter(array_map('trim', preg_split('/\R/', (string) $localMatch['content']) ?: [])));
        return build_and_log_matched_response($pdo, $safeQuestion, $mode, $privacyWarning, $localMatch, $lines);
    }

    return build_and_log_not_found($pdo, $safeQuestion, $mode, $privacyWarning);
}
