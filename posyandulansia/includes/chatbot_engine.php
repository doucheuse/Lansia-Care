<?php
/**
 * Mesin Asisten Tanya-Jawab Posyandu Lansia berbasis Knowledge Base resmi.
 * Aturan bisnis wajib (PRD FR-05 & Panduan Operasional):
 * 1. Hanya membaca entri posyandu_knowledge dengan validation_status = 'Disetujui'.
 * 2. Guardrail Non-Medis & Darurat: menolak diagnosis penyakit atau resep obat dan menyarankan Puskesmas/PSC 119 + Eskalasi WA.
 * 3. Guardrail Anti-Halusinasi: jika tidak cocok di KB Disetujui, jangan mengarang jawaban; arahkan ke WhatsApp kader.
 * 4. Guardrail Privasi UU PDP: deteksi & sensor digit NIK/KK/HP sebelum dicatat ke question_logs.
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

/**
 * Memproses pertanyaan warga, menjalankan guardrails, mencocokkan KB Disetujui, dan mencatat ke question_logs.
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

    // 3. Pencocokan hanya pada KB yang berstatus 'Disetujui'
    $stmtKb = $pdo->query(
        "SELECT id, km_code, title, category, subcategory, keywords, content, extra_note, owner_source, updated_at
         FROM posyandu_knowledge
         WHERE validation_status = 'Disetujui'"
    );
    $kbRows = $stmtKb->fetchAll();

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

    if ($bestMatch !== null && $bestScore >= 6) {
        $stmtLog = $pdo->prepare(
            'INSERT INTO question_logs (question_text, input_mode, matched_km_code, matched_category, bot_response, is_answered, is_medical_guardrail, follow_up_status)
             VALUES (:q, :mode, :km, :cat, :resp, 1, 0, :status)'
        );
        $stmtLog->execute([
            ':q'      => $safeQuestion,
            ':mode'   => $mode,
            ':km'     => $bestMatch['km_code'],
            ':cat'    => $bestMatch['category'],
            ':resp'   => $bestMatch['content'],
            ':status' => 'Terjawab',
        ]);

        $lines = array_values(array_filter(array_map('trim', preg_split('/\R/', $bestMatch['content']) ?: [])));

        return [
            'ok'               => true,
            'type'             => 'matched',
            'privacy_warning'  => $privacyWarning,
            'question_display' => $safeQuestion,
            'km_code'          => $bestMatch['km_code'],
            'title'            => $bestMatch['title'],
            'category'         => $bestMatch['category'],
            'owner_source'     => $bestMatch['owner_source'],
            'updated_at_fmt'   => format_tanggal_singkat_id($bestMatch['updated_at']),
            'content_lines'    => $lines,
            'extra_note'       => $bestMatch['extra_note'],
            'time_label'       => date('H:i') . ' WIB',
            'share_text'       => $bestMatch['title'] . " (" . $bestMatch['km_code'] . "):\n" . $bestMatch['content'],
            'log_id'           => (int) $pdo->lastInsertId(),
        ];
    }

    // 4. Guardrail Anti-Halusinasi -> Eskalasi WhatsApp Kader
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
