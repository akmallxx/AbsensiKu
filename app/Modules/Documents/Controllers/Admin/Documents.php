<?php

namespace Modules\Documents\Controllers\Admin;

use App\Controllers\BaseController;
use App\Core\AuditService;
use App\Core\CodeGeneratorService;
use App\Core\FileUploadService;
use Modules\Documents\Services\DocumentTemplateService;

class Documents extends BaseController
{
    public function index()
    {
        $db       = \Config\Database::connect();
        $category = trim((string) $this->request->getGet('category'));
        $q        = trim((string) $this->request->getGet('q'));

        $builder = $db->table('doc_documents d')
            ->select('d.*, t.name as template_name')
            ->join('doc_templates t', 't.id = d.template_id', 'left');

        if ($category !== '') {
            $builder->where('d.category', $category);
        }
        if ($q !== '') {
            $builder->groupStart()
                ->like('d.doc_number', $q)
                ->orLike('d.title', $q)
                ->orLike('d.party_two_name', $q)
                ->groupEnd();
        }

        $documents = $builder->orderBy('d.id', 'DESC')->get()->getResultArray();
        $templates = $db->table('doc_templates')->where('is_active', 1)->orderBy('id', 'ASC')->get()->getResultArray();

        return view('Modules\Documents\Views\index', [
            'title'     => 'Dokumen Resmi & MoU',
            'subtitle'  => 'Generator surat kerja sama, MoU, penawaran, dan arsip dokumen berkop resmi.',
            'documents' => $documents,
            'templates' => $templates,
            'category'  => $category,
            'q'         => $q,
        ]);
    }

    public function form($id = null)
    {
        $db        = \Config\Database::connect();
        $doc       = $id ? $db->table('doc_documents')->where('id', (int) $id)->get()->getRowArray() : null;
        if ($id && ! $doc) {
            return redirect()->to(base_url('admin/documents'))->with('error', 'Dokumen tidak ditemukan.');
        }

        $templates = $db->table('doc_templates')->where('is_active', 1)->orderBy('id', 'ASC')->get()->getResultArray();
        $partners  = $db->tableExists('fin_partners')
            ? $db->table('fin_partners')->orderBy('name', 'ASC')->get()->getResultArray()
            : [];
        $pegawai   = $db->table('mst_pegawai')->orderBy('nama', 'ASC')->get()->getResultArray();
        $company   = erp_company();

        $selectedTplId = (int) ($this->request->getGet('template_id') ?: ($doc['template_id'] ?? ($templates[0]['id'] ?? 0)));

        $scopeMap = [
            'mou'       => 'executive',
            'agreement' => 'executive',
            'hr_letter' => 'hr',
            'offer'     => 'finance',
            'handover'  => 'legal',
        ];
        $curCat        = (string) ($doc['category'] ?? ($templates[0]['category'] ?? 'executive'));
        $defaultSigner = erp_default_signer($scopeMap[$curCat] ?? null);

        return view('Modules\Documents\Views\form', [
            'title'         => $id ? 'Edit Dokumen Resmi' : 'Buat Dokumen Formal Baru',
            'breadcrumbs'   => [
                ['label' => 'Dokumen & MoU', 'url' => base_url('admin/documents')],
                ['label' => $id ? 'Edit' : 'Buat Baru'],
            ],
            'doc'           => $doc,
            'templates'     => $templates,
            'selectedTplId' => $selectedTplId,
            'partners'      => $partners,
            'pegawaiList'   => $pegawai,
            'company'       => $company,
            'signers'       => erp_signers(),
            'defaultSigner' => $defaultSigner,
        ]);
    }

    public function save($id = null)
    {
        $db       = \Config\Database::connect();
        $existing = $id ? $db->table('doc_documents')->where('id', (int) $id)->get()->getRowArray() : null;
        if ($id && ! $existing) {
            return redirect()->to(base_url('admin/documents'))->with('error', 'Dokumen tidak ditemukan.');
        }

        $templateId = (int) $this->request->getPost('template_id');
        $template   = $templateId > 0 ? $db->table('doc_templates')->where('id', $templateId)->get()->getRowArray() : null;
        $company    = erp_company();

        $issueDate     = trim((string) $this->request->getPost('issue_date')) ?: date('Y-m-d');
        $effectiveDate = trim((string) $this->request->getPost('effective_date')) ?: $issueDate;
        $endDate       = trim((string) $this->request->getPost('end_date')) ?: null;

        $category = trim((string) ($this->request->getPost('category') ?: ($template['category'] ?? 'agreement')));
        $title    = trim((string) $this->request->getPost('title')) ?: ($template['default_title'] ?? 'DOKUMEN RESMI');

        $partnerId = $this->request->getPost('partner_id') ? (int) $this->request->getPost('partner_id') : null;
        $pegawaiId = $this->request->getPost('pegawai_id') ? (int) $this->request->getPost('pegawai_id') : null;

        $partyTwoName    = trim((string) $this->request->getPost('party_two_name'));
        $partyTwoRepName = trim((string) $this->request->getPost('party_two_rep_name'));
        $partyTwoRole    = trim((string) $this->request->getPost('party_two_role'));
        $partyTwoAddress = trim((string) $this->request->getPost('party_two_address'));
        $partyTwoTaxId   = trim((string) $this->request->getPost('party_two_tax_id'));

        if ($partnerId && $db->tableExists('fin_partners')) {
            $pt = $db->table('fin_partners')->where('id', $partnerId)->get()->getRowArray();
            if ($pt) {
                if ($partyTwoName === '') {
                    $partyTwoName = (string) $pt['name'];
                }
                if ($partyTwoRepName === '' && ! empty($pt['pic_name'])) {
                    $partyTwoRepName = (string) $pt['pic_name'];
                }
                if ($partyTwoAddress === '') {
                    $partyTwoAddress = (string) ($pt['address'] ?? '');
                }
                if ($partyTwoTaxId === '') {
                    $partyTwoTaxId = (string) ($pt['tax_id'] ?? '');
                }
                if ($partyTwoRole === '') {
                    $partyTwoRole = trim((string) ($pt['pic_title'] ?? '')) ?: 'Direktur';
                }
            }
        } elseif ($pegawaiId && $partyTwoName === '') {
            $pg = $db->table('mst_pegawai')->where('id', $pegawaiId)->get()->getRowArray();
            if ($pg) {
                $partyTwoName    = (string) $pg['nama'];
                $partyTwoRepName = (string) $pg['nama'];
                $partyTwoRole    = (string) ($pg['jabatan'] ?? 'Pegawai');
                $partyTwoAddress = (string) ($pg['alamat'] ?? '');
                $partyTwoTaxId   = (string) ($pg['nip'] ?? '');
            }
        }

        $fallbackSigner = erp_default_signer();
        $signerName     = trim((string) $this->request->getPost('signer_name')) ?: (string) ($fallbackSigner['name'] ?? 'Direktur Utama');
        $signerTitle    = trim((string) $this->request->getPost('signer_title')) ?: (string) ($fallbackSigner['title'] ?? 'Direktur Utama');
        $signerSigImage = trim((string) $this->request->getPost('signer_signature_image')) ?: (string) ($fallbackSigner['signature_image'] ?? '');
        $showStamp      = $this->request->getPost('show_stamp') ? 1 : 0;
        $showMaterai    = $this->request->getPost('show_materai') ? 1 : 0;
        $city           = trim((string) $this->request->getPost('city')) ?: (string) ($company['city'] ?? 'Indonesia');
        $valueRaw       = $this->request->getPost('contract_value');
        $contractVal    = ($valueRaw !== null && $valueRaw !== '') ? (float) $valueRaw : null;

        $paperSize     = in_array($this->request->getPost('paper_size'), ['A4', 'F4', 'Letter'], true)
            ? (string) $this->request->getPost('paper_size')
            : (string) ($template['paper_size'] ?? 'A4');
        $fontFamily    = in_array($this->request->getPost('font_family'), ['serif', 'sans'], true)
            ? (string) $this->request->getPost('font_family')
            : (string) ($template['font_family'] ?? 'serif');
        $signatureMode = in_array($this->request->getPost('signature_mode'), ['dual', 'single'], true)
            ? (string) $this->request->getPost('signature_mode')
            : (string) ($template['signature_mode'] ?? 'dual');

        $customFieldsRaw = $this->request->getPost('custom_fields');
        $customFields    = [];
        if (is_array($customFieldsRaw)) {
            foreach ($customFieldsRaw as $k => $v) {
                $cleanKey = preg_replace('/[^a-zA-Z0-9_]/', '', (string) $k);
                if ($cleanKey !== '') {
                    $customFields[$cleanKey] = trim((string) $v);
                }
            }
        }

        $prefix    = trim((string) ($template['number_prefix'] ?? 'DOC/'));
        $docNumber = $existing['doc_number']
            ?? trim((string) $this->request->getPost('doc_number'))
            ?: CodeGeneratorService::nextCode('doc_documents', 'doc_number', $prefix . date('Ym', strtotime($issueDate)) . '/', 4, $db);

        $rawBody = trim((string) $this->request->getPost('rendered_body'));
        if ($rawBody === '' && $template) {
            $bankParts = array_filter([
                trim((string) ($company['bank_name'] ?? '')),
                ! empty($company['bank_account_no']) ? 'No. Rek. ' . trim((string) $company['bank_account_no']) : null,
                ! empty($company['bank_account_name']) ? 'a.n. ' . trim((string) $company['bank_account_name']) : null,
            ]);
            $bankInfo = $bankParts !== [] ? implode(' ', $bankParts) : '-';

            $repDisplay = $partyTwoRepName !== ''
                ? $partyTwoRepName
                : ($partyTwoName !== '' ? $partyTwoName : 'Perwakilan Pihak Kedua');

            $vars = [
                'doc_number'         => $docNumber,
                'title'              => $title,
                'issue_date'         => DocumentTemplateService::formatIndonesianDate($issueDate),
                'issue_day_date'     => DocumentTemplateService::formatIndonesianDayDate($issueDate),
                'effective_date'     => DocumentTemplateService::formatIndonesianDate($effectiveDate),
                'end_date'           => DocumentTemplateService::formatIndonesianDate($endDate),
                'company_name'       => (string) ($company['legal_name'] ?: $company['name']),
                'company_address'    => (string) ($company['address'] ?? '-'),
                'company_tax_id'     => (string) ($company['tax_id'] ?? '-'),
                'company_nib'        => (string) ($company['nib'] ?? '-'),
                'company_deed'       => (string) ($company['deed_number'] ?? '-'),
                'company_email'      => (string) ($company['email'] ?? '-'),
                'company_phone'      => (string) ($company['phone'] ?? '-'),
                'company_bank_info'  => $bankInfo,
                'director_name'      => (string) ($company['director_name'] ?? $signerName),
                'director_title'     => (string) ($company['director_title'] ?? 'Direktur Utama'),
                'signer_name'        => $signerName,
                'signer_title'       => $signerTitle,
                'city'               => $city,
                'partner_name'       => $partyTwoName !== '' ? $partyTwoName : 'Pihak Kedua',
                'party_two_rep_name' => $repDisplay,
                'partner_pic_name'   => $repDisplay,
                'partner_role'       => $partyTwoRole !== '' ? $partyTwoRole : 'Direktur',
                'partner_address'    => $partyTwoAddress !== '' ? $partyTwoAddress : '-',
                'partner_tax_id'     => $partyTwoTaxId !== '' ? $partyTwoTaxId : '-',
                'contract_value'     => $contractVal !== null ? erp_rupiah($contractVal) : 'Sesuai Kesepakatan',
            ];
            if (! empty($template['fields_schema_json'])) {
                $schema = json_decode((string) $template['fields_schema_json'], true) ?: [];
                foreach ($schema as $fieldDef) {
                    $fkey = (string) ($fieldDef['key'] ?? '');
                    if ($fkey !== '') {
                        $vars[$fkey] = ($customFields[$fkey] ?? '') !== ''
                            ? $customFields[$fkey]
                            : (string) ($fieldDef['default'] ?? '-');
                    }
                }
            }
            foreach ($customFields as $ck => $cv) {
                if (! isset($vars[$ck])) {
                    $vars[$ck] = $cv !== '' ? $cv : '-';
                }
            }
            $rawBody = DocumentTemplateService::renderBody((string) $template['body_html'], $vars);
        }

        // Strip potentially unsafe script/iframe tags and inline JS handlers
        $safeBody = $this->sanitizeHtml($rawBody);
        $status   = in_array($this->request->getPost('status'), ['draft', 'final', 'signed', 'archived'], true)
            ? (string) $this->request->getPost('status')
            : 'final';

        $now  = date('Y-m-d H:i:s');
        $data = [
            'doc_number'        => $docNumber,
            'template_id'       => $templateId > 0 ? $templateId : null,
            'category'          => $category,
            'title'             => $title,
            'partner_id'        => $partnerId,
            'pegawai_id'        => $pegawaiId,
            'branch_id'         => erp_active_branch_id(),
            'issue_date'        => $issueDate,
            'effective_date'    => $effectiveDate,
            'end_date'          => $endDate,
            'party_two_name'         => $partyTwoName,
            'party_two_rep_name'     => $partyTwoRepName !== '' ? $partyTwoRepName : null,
            'party_two_role'         => $partyTwoRole,
            'party_two_address'      => $partyTwoAddress,
            'party_two_tax_id'       => $partyTwoTaxId,
            'signer_name'            => $signerName,
            'signer_title'           => $signerTitle,
            'signer_signature_image' => $signerSigImage !== '' ? $signerSigImage : null,
            'show_stamp'             => $showStamp,
            'show_materai'           => $showMaterai,
            'city'                   => $city,
            'contract_value'    => $contractVal,
            'rendered_body'     => $safeBody,
            'status'            => $status,
            'updated_at'        => $now,
            'custom_fields_json'=> json_encode($customFields, JSON_UNESCAPED_UNICODE),
            'paper_size'        => $paperSize,
            'font_family'       => $fontFamily,
            'signature_mode'    => $signatureMode,
        ];

        if ($id) {
            $db->table('doc_documents')->where('id', (int) $id)->update($data);
            $docId = (int) $id;
        } else {
            $data['created_by'] = session()->get('user_id');
            $data['created_at'] = $now;
            $db->table('doc_documents')->insert($data);
            $docId = (int) $db->insertID();
        }

        AuditService::log($id ? 'update' : 'create', 'doc_documents', $docId, "Simpan dokumen {$docNumber}");

        return redirect()->to(base_url('admin/documents/print/' . $docId))->with('success', "Dokumen {$docNumber} berhasil disimpan.");
    }

    public function printDoc($id)
    {
        $db  = \Config\Database::connect();
        $doc = $db->table('doc_documents')->where('id', (int) $id)->get()->getRowArray();
        if (! $doc) {
            return redirect()->to(base_url('admin/documents'))->with('error', 'Dokumen tidak ditemukan.');
        }

        return view('Modules\Documents\Views\print', [
            'title'          => $doc['doc_number'] . ' — ' . $doc['title'],
            'hidePageHeader' => true,
            'doc'            => $doc,
            'company'        => erp_company(),
        ]);
    }

    public function updateStatus($id, $status)
    {
        $db      = \Config\Database::connect();
        $allowed = ['draft', 'final', 'signed', 'archived'];
        $target  = in_array($status, $allowed, true) ? $status : 'final';

        $db->table('doc_documents')->where('id', (int) $id)->update([
            'status'     => $target,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        AuditService::log('update', 'doc_documents', $id, "Ubah status dokumen #{$id} -> {$target}");

        return redirect()->to(base_url('admin/documents'))->with('success', 'Status dokumen diperbarui.');
    }

    public function delete($id)
    {
        $db  = \Config\Database::connect();
        $row = $db->table('doc_documents')->where('id', (int) $id)->get()->getRowArray();
        if ($row) {
            $db->table('doc_documents')->where('id', (int) $id)->delete();
            AuditService::log('delete', 'doc_documents', $id, 'Hapus dokumen ' . $row['doc_number']);
            return redirect()->to(base_url('admin/documents'))->with('success', 'Dokumen berhasil dihapus.');
        }

        return redirect()->to(base_url('admin/documents'))->with('error', 'Dokumen tidak ditemukan.');
    }

    public function templates()
    {
        $db        = \Config\Database::connect();
        $templates = $db->table('doc_templates')->orderBy('id', 'ASC')->get()->getResultArray();
        $editId    = (int) $this->request->getGet('edit');
        $editing   = $editId > 0 ? $db->table('doc_templates')->where('id', $editId)->get()->getRowArray() : null;

        return view('Modules\Documents\Views\templates', [
            'title'       => 'Template Dokumen Resmi',
            'breadcrumbs' => [
                ['label' => 'Dokumen & MoU', 'url' => base_url('admin/documents')],
                ['label' => 'Template'],
            ],
            'templates'   => $templates,
            'editing'     => $editing,
        ]);
    }

    public function saveTemplate($id = null)
    {
        $db   = \Config\Database::connect();
        $name = trim((string) $this->request->getPost('name'));
        if ($name === '') {
            return redirect()->back()->with('error', 'Nama template wajib diisi.');
        }

        $code = strtoupper(trim((string) $this->request->getPost('code')));
        if ($code === '') {
            $code = CodeGeneratorService::nextCode('doc_templates', 'code', 'TPL-', 3, $db);
        }

        $prefix = strtoupper(trim((string) $this->request->getPost('number_prefix')) ?: 'DOC/');
        if (! str_ends_with($prefix, '/')) {
            $prefix .= '/';
        }

        $schemaJson = trim((string) $this->request->getPost('fields_schema_json'));
        if ($schemaJson === '') {
            $keys     = $this->request->getPost('schema_key') ?: [];
            $labels   = $this->request->getPost('schema_label') ?: [];
            $types    = $this->request->getPost('schema_type') ?: [];
            $defaults = $this->request->getPost('schema_default') ?: [];
            $schema   = [];
            if (is_array($keys)) {
                foreach ($keys as $idx => $k) {
                    $cleanKey = trim((string) preg_replace('/[^a-zA-Z0-9_]+/', '_', (string) $k), '_');
                    $lbl      = trim((string) ($labels[$idx] ?? ''));
                    if ($cleanKey !== '' && $lbl !== '') {
                        $schema[] = [
                            'key'     => strtolower($cleanKey),
                            'label'   => $lbl,
                            'type'    => in_array($types[$idx] ?? 'text', ['text', 'textarea', 'date', 'number'], true) ? $types[$idx] : 'text',
                            'default' => trim((string) ($defaults[$idx] ?? '')),
                        ];
                    }
                }
            }
            $schemaJson = json_encode($schema, JSON_UNESCAPED_UNICODE);
        }

        $now  = date('Y-m-d H:i:s');
        $data = [
            'code'               => $code,
            'name'               => $name,
            'category'           => trim((string) $this->request->getPost('category')) ?: 'custom',
            'number_prefix'      => $prefix,
            'default_title'      => trim((string) $this->request->getPost('default_title')) ?: strtoupper($name),
            'body_html'          => $this->sanitizeHtml((string) $this->request->getPost('body_html')),
            'is_active'          => 1,
            'updated_at'         => $now,
            'fields_schema_json' => $schemaJson,
            'paper_size'         => in_array($this->request->getPost('paper_size'), ['A4', 'F4', 'Letter'], true) ? (string) $this->request->getPost('paper_size') : 'A4',
            'font_family'        => in_array($this->request->getPost('font_family'), ['serif', 'sans'], true) ? (string) $this->request->getPost('font_family') : 'serif',
            'signature_mode'     => in_array($this->request->getPost('signature_mode'), ['dual', 'single'], true) ? (string) $this->request->getPost('signature_mode') : 'dual',
        ];

        if ($id) {
            $db->table('doc_templates')->where('id', (int) $id)->update($data);
            $tplId = (int) $id;
        } else {
            $data['is_system']  = 0;
            $data['created_at'] = $now;
            $db->table('doc_templates')->insert($data);
            $tplId = (int) $db->insertID();
        }

        AuditService::log($id ? 'update' : 'create', 'doc_templates', $tplId, 'Simpan template dokumen ' . $name);

        return redirect()->to(base_url('admin/documents/templates'))->with('success', 'Template dokumen berhasil disimpan.');
    }

    public function letterhead()
    {
        return view('Modules\Documents\Views\letterhead', [
            'title'       => 'Pengaturan Kop Surat Formal',
            'breadcrumbs' => [
                ['label' => 'Dokumen & MoU', 'url' => base_url('admin/documents')],
                ['label' => 'Kop Surat'],
            ],
            'company'     => erp_company(),
            'validation'  => \Config\Services::validation(),
        ]);
    }

    public function saveLetterhead()
    {
        $db       = \Config\Database::connect();
        $existing = $db->table('org_companies')->orderBy('id', 'ASC')->get()->getRowArray();

        $logoFile = $this->request->getFile('logo');
        if ($logoFile && $logoFile->getError() !== UPLOAD_ERR_NO_FILE) {
            if (! $this->validate([
                'logo' => [
                    'rules'  => 'is_image[logo]|mime_in[logo,image/png,image/jpeg,image/webp]|max_size[logo,2048]',
                    'errors' => [
                        'is_image' => 'File logo harus berupa gambar valid.',
                        'mime_in'  => 'Format logo harus PNG, JPG, atau WEBP.',
                        'max_size' => 'Ukuran logo maksimal 2MB.',
                    ],
                ],
            ])) {
                return redirect()->back()->withInput()->with('error', $this->validator->getError('logo'));
            }
        }

        $logoFilename = FileUploadService::handleLogoUpload(
            $logoFile,
            (string) ($existing['logo'] ?? ''),
            (bool) $this->request->getPost('remove_logo')
        );

        $bannerFile = $this->request->getFile('letterhead_image');
        if ($bannerFile && $bannerFile->getError() !== UPLOAD_ERR_NO_FILE) {
            if (! $this->validate([
                'letterhead_image' => [
                    'rules'  => 'is_image[letterhead_image]|mime_in[letterhead_image,image/png,image/jpeg,image/webp]|max_size[letterhead_image,4096]',
                    'errors' => [
                        'is_image' => 'File gambar kop harus berupa gambar valid.',
                        'mime_in'  => 'Format gambar kop harus PNG, JPG, atau WEBP.',
                        'max_size' => 'Ukuran gambar kop maksimal 4MB.',
                    ],
                ],
            ])) {
                return redirect()->back()->withInput()->with('error', $this->validator->getError('letterhead_image'));
            }
        }

        $bannerFilename = FileUploadService::handleLogoUpload(
            $bannerFile,
            (string) ($existing['letterhead_image'] ?? ''),
            (bool) $this->request->getPost('remove_letterhead_image')
        );

        $mode = in_array($this->request->getPost('letterhead_mode'), ['text_left', 'text_center', 'image'], true)
            ? (string) $this->request->getPost('letterhead_mode')
            : 'text_left';

        $bannerHeight = max(50, min(260, (int) ($this->request->getPost('letterhead_image_height') ?: 110)));

        $data = [
            'header_title'            => trim((string) $this->request->getPost('header_title')),
            'header_subtitle'         => trim((string) $this->request->getPost('header_subtitle')),
            'legal_name'              => trim((string) $this->request->getPost('legal_name')),
            'tax_id'                  => trim((string) $this->request->getPost('tax_id')),
            'email'                   => trim((string) $this->request->getPost('email')),
            'phone'                   => trim((string) $this->request->getPost('phone')),
            'website'                 => trim((string) $this->request->getPost('website')),
            'address'                 => trim((string) $this->request->getPost('address')),
            'city'                    => trim((string) $this->request->getPost('city')),
            'signer_name'             => trim((string) $this->request->getPost('signer_name')),
            'signer_title'            => trim((string) $this->request->getPost('signer_title')),
            'footer_note'             => trim((string) $this->request->getPost('footer_note')),
            'show_logo'               => $this->request->getPost('show_logo') ? 1 : 0,
            'logo'                    => $logoFilename !== '' ? $logoFilename : null,
            'letterhead_mode'         => $mode,
            'letterhead_image'        => $bannerFilename !== '' ? $bannerFilename : null,
            'letterhead_image_height' => $bannerHeight,
            'updated_at'              => date('Y-m-d H:i:s'),
        ];

        if ($existing) {
            $db->table('org_companies')->where('id', $existing['id'])->update($data);
            $id = (int) $existing['id'];
        } else {
            $data['code']       = 'CMP-01';
            $data['name']       = $data['header_title'] ?: ($data['legal_name'] ?: 'Perusahaan');
            $data['currency']   = 'IDR';
            $data['created_at'] = date('Y-m-d H:i:s');
            $db->table('org_companies')->insert($data);
            $id = (int) $db->insertID();
        }

        AuditService::log('update', 'org_companies', $id, 'Perbarui pengaturan kop surat formal');

        return redirect()->to(base_url('admin/documents/letterhead'))->with('success', 'Pengaturan kop surat berhasil disimpan.');
    }

    private function sanitizeHtml(string $html): string
    {
        $clean = preg_replace('#<(script|iframe|object|embed|style)[^>]*>.*?</\1>#is', '', $html);
        $clean = preg_replace('/\son\w+\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', (string) $clean);

        return trim((string) $clean);
    }
}
