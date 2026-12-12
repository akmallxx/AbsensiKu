<?php

namespace Modules\Documents\Services;

use CodeIgniter\Database\BaseConnection;

/**
 * Provides formal Indonesian business/HR document templates, dynamic field schemas,
 * paper format presets, and placeholder rendering following standard Indonesian correspondence.
 */
class DocumentTemplateService
{
    /**
     * @param array<string, string|null> $vars
     */
    public static function renderBody(string $templateHtml, array $vars): string
    {
        $replacements = [];
        foreach ($vars as $key => $val) {
            $text = trim((string) ($val ?? ''));
            $replacements['{{' . $key . '}}'] = esc($text !== '' ? $text : '-');
        }

        return strtr($templateHtml, $replacements);
    }

    public static function formatIndonesianDate(?string $date): string
    {
        if (empty($date) || $date === '0000-00-00') {
            return '-';
        }
        $ts = strtotime($date);
        if ($ts === false) {
            return (string) $date;
        }
        $months = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni',
            7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];

        return date('j', $ts) . ' ' . ($months[(int) date('n', $ts)] ?? date('F', $ts)) . ' ' . date('Y', $ts);
    }

    public static function formatIndonesianDayDate(?string $date): string
    {
        if (empty($date) || $date === '0000-00-00') {
            return '-';
        }
        $ts = strtotime($date);
        if ($ts === false) {
            return (string) $date;
        }
        $days = [
            'Sunday'    => 'Minggu',
            'Monday'    => 'Senin',
            'Tuesday'   => 'Selasa',
            'Wednesday' => 'Rabu',
            'Thursday'  => 'Kamis',
            'Friday'    => 'Jumat',
            'Saturday'  => 'Sabtu',
        ];
        $dayName = $days[date('l', $ts)] ?? '';

        return trim($dayName . ', tanggal ' . self::formatIndonesianDate($date) . ' (' . date('d-m-Y', $ts) . ')');
    }

    public static function seedDefaults(?BaseConnection $db = null): void
    {
        $db ??= \Config\Database::connect();
        if (! $db->tableExists('doc_templates')) {
            return;
        }

        $now       = date('Y-m-d H:i:s');
        $hasSchema = $db->fieldExists('fields_schema_json', 'doc_templates');

        foreach (self::defaultTemplates() as $tpl) {
            if (! $db->table('doc_templates')->where('code', $tpl['code'])->get()->getRowArray()) {
                $row = [
                    'code'          => $tpl['code'],
                    'name'          => $tpl['name'],
                    'category'      => $tpl['category'],
                    'number_prefix' => $tpl['number_prefix'],
                    'default_title' => $tpl['default_title'],
                    'body_html'     => $tpl['body_html'],
                    'is_system'     => 1,
                    'is_active'     => 1,
                    'created_at'    => $now,
                    'updated_at'    => $now,
                ];
                if ($hasSchema) {
                    $row['fields_schema_json'] = $tpl['fields_schema_json'];
                    $row['paper_size']         = $tpl['paper_size'];
                    $row['font_family']        = $tpl['font_family'];
                    $row['signature_mode']     = $tpl['signature_mode'];
                }
                $db->table('doc_templates')->insert($row);
            }
        }
    }

    public static function syncDefaultSchemas(?BaseConnection $db = null): void
    {
        $db ??= \Config\Database::connect();
        if (! $db->tableExists('doc_templates') || ! $db->fieldExists('fields_schema_json', 'doc_templates')) {
            return;
        }

        foreach (self::defaultTemplates() as $tpl) {
            $existing = $db->table('doc_templates')->where('code', $tpl['code'])->get()->getRowArray();
            if (! $existing) {
                continue;
            }
            $body       = (string) ($existing['body_html'] ?? '');
            $isOldV1    = ! empty($existing['is_system'])
                && (str_contains($body, 'Pasal 1 —')
                    || str_contains($body, 'NIP / Jabatan:')
                    || str_contains($body, 'Perihal: <strong>Penawaran')
                    || str_contains($body, '— <strong>{{company_name}}</strong>'));

            if (empty($existing['fields_schema_json']) || $isOldV1) {
                $db->table('doc_templates')->where('id', $existing['id'])->update([
                    'default_title'      => $tpl['default_title'],
                    'fields_schema_json' => $tpl['fields_schema_json'],
                    'paper_size'         => $tpl['paper_size'],
                    'font_family'        => $tpl['font_family'],
                    'signature_mode'     => $tpl['signature_mode'],
                    'body_html'          => $tpl['body_html'],
                    'updated_at'         => date('Y-m-d H:i:s'),
                ]);
            }
        }
    }

    /**
     * @return list<array<string, string>>
     */
    public static function defaultTemplates(): array
    {
        return [
            [
                'code'           => 'MOU-STD',
                'name'           => 'Nota Kesepahaman (MoU)',
                'category'       => 'mou',
                'number_prefix'  => 'MOU/',
                'default_title'  => 'NOTA KESEPAHAMAN',
                'paper_size'     => 'A4',
                'font_family'    => 'serif',
                'signature_mode' => 'dual',
                'fields_schema_json' => json_encode([
                    ['key' => 'cooperation_purpose', 'label' => 'Maksud dan Tujuan Kerja Sama', 'type' => 'textarea', 'placeholder' => 'Contoh: pelaksanaan kerja sama pengembangan dan pemeliharaan sistem informasi', 'default' => 'penjajakan dan pelaksanaan kerja sama bidang usaha sesuai kompetensi masing-masing pihak'],
                    ['key' => 'scope_of_work', 'label' => 'Ruang Lingkup Kerja Sama', 'type' => 'textarea', 'placeholder' => 'Contoh: pertukaran data teknis, penyediaan layanan, dan dukungan implementasi', 'default' => 'pertukaran informasi teknis, penyediaan layanan sesuai kesepakatan, dan pelaksanaan pekerjaan yang diatur lebih lanjut dalam perjanjian tersendiri'],
                ], JSON_UNESCAPED_UNICODE),
                'body_html'      => <<<'HTML'
<p>Pada hari ini, {{issue_day_date}}, bertempat di {{city}}, yang bertanda tangan di bawah ini:</p>
<ol>
  <li><strong>{{signer_name}}</strong>, selaku {{signer_title}}, bertindak untuk dan atas nama <strong>{{company_name}}</strong>, berkedudukan di {{company_address}} (NPWP: {{company_tax_id}}), selanjutnya disebut sebagai <strong>PIHAK PERTAMA</strong>.</li>
  <li><strong>{{party_two_rep_name}}</strong>, selaku {{partner_role}}, bertindak untuk dan atas nama <strong>{{partner_name}}</strong>, berkedudukan di {{partner_address}} (NPWP/ID: {{partner_tax_id}}), selanjutnya disebut sebagai <strong>PIHAK KEDUA</strong>.</li>
</ol>
<p>PIHAK PERTAMA dan PIHAK KEDUA (selanjutnya bersama-sama disebut <strong>PARA PIHAK</strong>) sepakat untuk mengadakan Nota Kesepahaman dengan ketentuan sebagai berikut:</p>
<p class="ql-align-center"><strong>Pasal 1</strong><br><strong>MAKSUD DAN TUJUAN</strong></p>
<p>Nota Kesepahaman ini dibuat sebagai landasan kerja sama bagi PARA PIHAK dalam rangka {{cooperation_purpose}}.</p>
<p class="ql-align-center"><strong>Pasal 2</strong><br><strong>RUANG LINGKUP</strong></p>
<p>Ruang lingkup Nota Kesepahaman ini meliputi {{scope_of_work}}.</p>
<p class="ql-align-center"><strong>Pasal 3</strong><br><strong>JANGKA WAKTU</strong></p>
<p>Nota Kesepahaman ini berlaku terhitung sejak tanggal {{effective_date}} sampai dengan tanggal {{end_date}}, dan dapat diperpanjang atau diakhiri berdasarkan kesepakatan tertulis PARA PIHAK.</p>
<p class="ql-align-center"><strong>Pasal 4</strong><br><strong>PENUTUP</strong></p>
<p>Demikian Nota Kesepahaman ini dibuat dalam rangkap 2 (dua) asli bermeterai cukup, masing-masing mempunyai kekuatan hukum yang sama bagi PIHAK PERTAMA dan PIHAK KEDUA.</p>
HTML,
            ],
            [
                'code'           => 'PKS-STD',
                'name'           => 'Perjanjian Kerja Sama (PKS)',
                'category'       => 'agreement',
                'number_prefix'  => 'PKS/',
                'default_title'  => 'PERJANJIAN KERJA SAMA',
                'paper_size'     => 'A4',
                'font_family'    => 'serif',
                'signature_mode' => 'dual',
                'fields_schema_json' => json_encode([
                    ['key' => 'project_object', 'label' => 'Objek Pekerjaan / Layanan', 'type' => 'textarea', 'placeholder' => 'Contoh: pengembangan dan implementasi aplikasi HRIS perusahaan', 'default' => 'pelaksanaan pekerjaan sesuai ruang lingkup dan spesifikasi teknis yang telah disetujui PARA PIHAK'],
                    ['key' => 'payment_terms', 'label' => 'Tata Cara Pembayaran / Termin', 'type' => 'text', 'placeholder' => 'Contoh: Termin I sebesar 50% uang muka dan Termin II sebesar 50% setelah serah terima pekerjaan', 'default' => 'melalui transfer ke rekening resmi PIHAK PERTAMA setelah tagihan resmi diterima'],
                ], JSON_UNESCAPED_UNICODE),
                'body_html'      => <<<'HTML'
<p>Pada hari ini, {{issue_day_date}}, bertempat di {{city}}, telah dibuat dan ditandatangani Perjanjian Kerja Sama (selanjutnya disebut <strong>"Perjanjian"</strong>) oleh dan antara:</p>
<ol>
  <li><strong>{{signer_name}}</strong>, selaku {{signer_title}}, bertindak untuk dan atas nama <strong>{{company_name}}</strong>, berkedudukan di {{company_address}} (NPWP: {{company_tax_id}}), selanjutnya disebut <strong>PIHAK PERTAMA</strong>.</li>
  <li><strong>{{party_two_rep_name}}</strong>, selaku {{partner_role}}, bertindak untuk dan atas nama <strong>{{partner_name}}</strong>, berkedudukan di {{partner_address}} (NPWP/ID: {{partner_tax_id}}), selanjutnya disebut <strong>PIHAK KEDUA</strong>.</li>
</ol>
<p class="ql-align-center"><strong>Pasal 1</strong><br><strong>OBJEK PERJANJIAN</strong></p>
<p>PIHAK PERTAMA dan PIHAK KEDUA sepakat untuk melaksanakan {{project_object}}.</p>
<p class="ql-align-center"><strong>Pasal 2</strong><br><strong>NILAI PEKERJAAN DAN PEMBAYARAN</strong></p>
<p>Nilai pekerjaan yang disepakati adalah sebesar <strong>{{contract_value}}</strong> dengan tata cara pembayaran {{payment_terms}} ({{company_bank_info}}).</p>
<p class="ql-align-center"><strong>Pasal 3</strong><br><strong>JANGKA WAKTU</strong></p>
<p>Perjanjian ini berlaku efektif terhitung sejak tanggal {{effective_date}} sampai dengan tanggal {{end_date}}.</p>
<p class="ql-align-center"><strong>Pasal 4</strong><br><strong>KERAHASIAAN DAN PENYELESAIAN PERSELISIHAN</strong></p>
<p>PARA PIHAK berkewajiban menjaga kerahasiaan data selama dan setelah masa Perjanjian. Apabila terjadi perselisihan, PARA PIHAK sepakat menyelesaikannya secara musyawarah untuk mufakat.</p>
HTML,
            ],
            [
                'code'           => 'SPH-STD',
                'name'           => 'Surat Penawaran Resmi',
                'category'       => 'offer',
                'number_prefix'  => 'SPH/',
                'default_title'  => 'SURAT PENAWARAN',
                'paper_size'     => 'A4',
                'font_family'    => 'sans',
                'signature_mode' => 'single',
                'fields_schema_json' => json_encode([
                    ['key' => 'offer_subject', 'label' => 'Perihal Penawaran', 'type' => 'text', 'placeholder' => 'Contoh: Pengadaan dan Implementasi Sistem Absensi', 'default' => 'Pengadaan Barang dan/atau Jasa'],
                    ['key' => 'attachment_label', 'label' => 'Lampiran', 'type' => 'text', 'placeholder' => 'Contoh: 1 (satu) berkas / -', 'default' => '1 (satu) berkas'],
                    ['key' => 'service_items', 'label' => 'Rincian Lingkup Pekerjaan / Penawaran', 'type' => 'textarea', 'placeholder' => 'Contoh: 1. Instalasi sistem, 2. Pelatihan pengguna, 3. Pemeliharaan 12 bulan', 'default' => 'penyediaan unit/layanan, instalasi, serta pendampingan implementasi sesuai spesifikasi'],
                ], JSON_UNESCAPED_UNICODE),
                'body_html'      => <<<'HTML'
<table class="erp-doc-kv-table">
  <tbody>
    <tr><td class="kv-label">Nomor</td><td class="kv-sep">:</td><td>{{doc_number}}</td><td style="text-align: right;">{{city}}, {{issue_date}}</td></tr>
    <tr><td class="kv-label">Lampiran</td><td class="kv-sep">:</td><td colspan="2">{{attachment_label}}</td></tr>
    <tr><td class="kv-label">Perihal</td><td class="kv-sep">:</td><td colspan="2"><strong>Penawaran {{offer_subject}}</strong></td></tr>
  </tbody>
</table>
<p>Kepada Yth.<br><strong>{{party_two_rep_name}}</strong><br>{{partner_role}} {{partner_name}}<br>{{partner_address}}</p>
<p>Dengan hormat,</p>
<p>Sehubungan dengan kebutuhan {{offer_subject}}, bersama ini kami dari <strong>{{company_name}}</strong> mengajukan penawaran dengan rincian lingkup sebagai berikut: {{service_items}}.</p>
<p>Total nilai penawaran adalah sebesar <strong>{{contract_value}}</strong>, dengan masa berlaku penawaran terhitung sejak tanggal {{effective_date}} hingga tanggal {{end_date}}. Pembayaran dapat ditujukan ke {{company_bank_info}}.</p>
<p>Demikian surat penawaran ini kami sampaikan. Atas perhatian dan kerja samanya, kami ucapkan terima kasih.</p>
HTML,
            ],
            [
                'code'           => 'SKK-HR',
                'name'           => 'Surat Keterangan Kerja (HR)',
                'category'       => 'hr_letter',
                'number_prefix'  => 'SKK/',
                'default_title'  => 'SURAT KETERANGAN KERJA',
                'paper_size'     => 'A4',
                'font_family'    => 'serif',
                'signature_mode' => 'single',
                'fields_schema_json' => json_encode([
                    ['key' => 'letter_purpose', 'label' => 'Keperluan Surat', 'type' => 'text', 'placeholder' => 'Contoh: pengajuan KPR / pembukaan rekening / administrasi bank', 'default' => 'dipergunakan sebagaimana mestinya'],
                    ['key' => 'work_notes', 'label' => 'Status Kepegawaian', 'type' => 'text', 'placeholder' => 'Contoh: berstatus sebagai karyawan tetap', 'default' => 'tercatat aktif bekerja dan melaksanakan tugasnya hingga surat ini diterbitkan'],
                ], JSON_UNESCAPED_UNICODE),
                'body_html'      => <<<'HTML'
<p>Yang bertanda tangan di bawah ini:</p>
<table class="erp-doc-kv-table">
  <tbody>
    <tr><td class="kv-label">Nama</td><td class="kv-sep">:</td><td><strong>{{signer_name}}</strong></td></tr>
    <tr><td class="kv-label">Jabatan</td><td class="kv-sep">:</td><td>{{signer_title}}</td></tr>
    <tr><td class="kv-label">Perusahaan</td><td class="kv-sep">:</td><td>{{company_name}}</td></tr>
    <tr><td class="kv-label">Alamat</td><td class="kv-sep">:</td><td>{{company_address}}</td></tr>
  </tbody>
</table>
<p>Dengan ini menerangkan bahwa:</p>
<table class="erp-doc-kv-table">
  <tbody>
    <tr><td class="kv-label">Nama</td><td class="kv-sep">:</td><td><strong>{{partner_name}}</strong></td></tr>
    <tr><td class="kv-label">NIP</td><td class="kv-sep">:</td><td>{{partner_tax_id}}</td></tr>
    <tr><td class="kv-label">Jabatan</td><td class="kv-sep">:</td><td>{{partner_role}}</td></tr>
    <tr><td class="kv-label">Alamat</td><td class="kv-sep">:</td><td>{{partner_address}}</td></tr>
  </tbody>
</table>
<p>Nama tersebut di atas benar merupakan karyawan pada <strong>{{company_name}}</strong> terhitung sejak tanggal {{effective_date}} dan saat ini {{work_notes}}.</p>
<p>Demikian surat keterangan ini dibuat dengan sebenarnya untuk keperluan {{letter_purpose}}.</p>
HTML,
            ],
            [
                'code'           => 'BAST-STD',
                'name'           => 'Berita Acara Serah Terima (BAST)',
                'category'       => 'handover',
                'number_prefix'  => 'BAST/',
                'default_title'  => 'BERITA ACARA SERAH TERIMA',
                'paper_size'     => 'A4',
                'font_family'    => 'serif',
                'signature_mode' => 'dual',
                'fields_schema_json' => json_encode([
                    ['key' => 'deliverable_name', 'label' => 'Nama Pekerjaan / Barang yang Diserahkan', 'type' => 'textarea', 'placeholder' => 'Contoh: 5 (lima) unit perangkat kerja beserta kelengkapannya', 'default' => 'hasil pekerjaan / barang sesuai spesifikasi yang disepakati'],
                    ['key' => 'handover_location', 'label' => 'Lokasi Serah Terima', 'type' => 'text', 'placeholder' => 'Contoh: Kantor Pusat Yogyakarta', 'default' => 'Kantor Perusahaan'],
                    ['key' => 'condition_notes', 'label' => 'Hasil Pemeriksaan / Kondisi', 'type' => 'text', 'placeholder' => 'Contoh: dalam keadaan baik, lengkap, dan berfungsi normal', 'default' => 'dalam keadaan baik, lengkap, dan sesuai ketentuan'],
                ], JSON_UNESCAPED_UNICODE),
                'body_html'      => <<<'HTML'
<p>Pada hari ini, {{issue_day_date}}, bertempat di {{handover_location}}, {{city}}, kami yang bertanda tangan di bawah ini:</p>
<ol>
  <li><strong>{{signer_name}}</strong>, selaku {{signer_title}} pada <strong>{{company_name}}</strong>, selanjutnya disebut <strong>PIHAK PERTAMA</strong>.</li>
  <li><strong>{{party_two_rep_name}}</strong>, selaku {{partner_role}} pada <strong>{{partner_name}}</strong>, beralamat di {{partner_address}}, selanjutnya disebut <strong>PIHAK KEDUA</strong>.</li>
</ol>
<p>Dengan ini menyatakan bahwa PIHAK PERTAMA telah menyerahkan kepada PIHAK KEDUA dan PIHAK KEDUA telah memeriksa serta menerima:</p>
<p><strong>{{deliverable_name}}</strong> (nilai tercatat: <strong>{{contract_value}}</strong>) terhitung sejak tanggal {{effective_date}} {{condition_notes}}.</p>
<p>Demikian Berita Acara Serah Terima ini dibuat dalam rangkap 2 (dua) untuk dipergunakan sebagaimana mestinya.</p>
HTML,
            ],
        ];
    }
}
