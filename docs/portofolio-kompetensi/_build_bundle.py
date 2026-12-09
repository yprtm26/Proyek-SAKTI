from pathlib import Path
import shutil
from docx import Document
from docx.shared import Inches, Pt
from docx.enum.text import WD_LINE_SPACING
from docx.enum.table import WD_TABLE_ALIGNMENT, WD_CELL_VERTICAL_ALIGNMENT
from docx.oxml import OxmlElement
from docx.oxml.ns import qn

ROOT = Path(__file__).resolve().parents[2]
OUT = Path(__file__).resolve().parent

units = [
    {
        "code": "J.62SAD00.002.1",
        "title": "Mengidentifikasi Sumber Kebutuhan",
        "folder": "J.62SAD00.002.1 - Mengidentifikasi Sumber Kebutuhan",
        "summary": "Bukti ini menunjukkan bagaimana kebutuhan SAKTI dirumuskan dari masalah administrasi surat, pengguna, tujuan, ruang lingkup, serta kebutuhan fungsional dan nonfungsional.",
        "sources": [
            ("docs/PRD_SAKTI_Sprout_Apex.md", "Masalah, pengguna sasaran, tujuan, ruang lingkup, FR, NFR, dan prioritas produk."),
            ("docs/progres-sprint-1.md", "Contoh kebutuhan inti yang diterjemahkan menjadi pekerjaan Sprint 1."),
            ("docs/progres-sprint-2.md", "Contoh kebutuhan lanjutan yang dirumuskan menjadi pekerjaan Sprint 2."),
            ("docs/tzxdteQp - sprint-proyek-sakti.json", "Ekspor backlog Trello yang memuat kartu dan pengelompokan pekerjaan.")
        ],
        "mapping": [
            "PRD mengidentifikasi masalah dan kelompok pengguna pada tingkat produk.",
            "Catatan Sprint dan kartu backlog memperlihatkan kebutuhan tersebut dirinci menjadi fitur dan user story.",
            "Contoh kebutuhan yang tercatat meliputi pengajuan surat, pelacakan status, persetujuan, template, PDF, dan arsip."
        ],
        "limits": [
            "PRD proyek berstatus Draft.",
            "Repository yang ditinjau tidak memuat catatan wawancara, survei, atau notulen penggalian kebutuhan stakeholder. Paket ini tidak mengklaim adanya kegiatan tersebut."
        ]
    },
    {
        "code": "J.62SAD00.004.1",
        "title": "Melakukan Klasifikasi dan Alokasi Kebutuhan",
        "folder": "J.62SAD00.004.1 - Melakukan Klasifikasi dan Alokasi Kebutuhan",
        "summary": "Bukti ini memperlihatkan pengelompokan dan prioritas kebutuhan produk, penempatan pekerjaan pada backlog/Sprint, status pengerjaan, dan alokasi peran tim.",
        "sources": [
            ("docs/PRD_SAKTI_Sprout_Apex.md", "Daftar modul serta prioritas Must Have dan Should Have pada FR/NFR."),
            ("docs/tzxdteQp - sprint-proyek-sakti.json", "Ekspor board Trello dengan Product Backlog, Sprint 1, Sprint 2, Doing, Review, dan Done."),
            ("docs/progres-sprint-1.md", "Status, PIC, checklist, dan hasil tercatat untuk task Sprint 1."),
            ("docs/progres-sprint-2.md", "Status, PIC, checklist, dan pekerjaan tersisa pada Sprint 2.")
        ],
        "mapping": [
            "Prioritas pada PRD menjadi bukti klasifikasi kebutuhan.",
            "Board dan catatan Sprint menjadi bukti alokasi kebutuhan menurut sprint, status, dan peran.",
            "Catatan Sprint membedakan task selesai dari pekerjaan yang masih berada di backlog."
        ],
        "limits": [
            "Board dan catatan Sprint adalah artefak proyek tim. Tidak semua task dapat diatribusikan sebagai pekerjaan individu.",
            "Dokumen Sprint mencatat Arman Dava sebagai QA pada sejumlah task; kontribusi implementasi individual dirujuk terpisah melalui riwayat commit."
        ]
    },
    {
        "code": "J.62SAD00.006.1",
        "title": "Membuat Kebutuhan Dokumentasi Spesifikasi Perangkat Lunak",
        "folder": "J.62SAD00.006.1 - Membuat Kebutuhan Dokumentasi Spesifikasi Perangkat Lunak",
        "summary": "Bukti ini berisi dokumentasi kebutuhan dan catatan teknis fitur SAKTI yang mencatat kriteria penerimaan, perilaku, komponen, validasi, dan skenario pengujian.",
        "sources": [
            ("docs/PRD_SAKTI_Sprout_Apex.md", "Kebutuhan produk, modul, FR, NFR, dan prioritas."),
            ("docs/progres-b-02.md", "Spesifikasi alur pengajuan yang terikat pada akun dan proteksi identitas."),
            ("docs/progres-b-06.md", "Spesifikasi pemilihan template aktif, form dinamis, role, dan pengujian."),
            ("docs/progres-b-13a.md", "Acceptance criteria dan rancangan simpan draf."),
            ("docs/progres-b-13b.md", "User story, acceptance criteria, desain edit/kirim draf, keamanan, dan test case."),
            ("tests/Feature/PengajuanTerikatKeAkunTest.php", "Test untuk kepemilikan pengajuan dan penguncian identitas."),
            ("tests/Feature/PemilihanTemplateAktifTest.php", "Test untuk template aktif, form dinamis, dan pembatasan role."),
            ("tests/Feature/SimpanDrafB13ATest.php", "Test untuk penyimpanan draf dan validasinya."),
            ("tests/Feature/EditDrafSuratB13BTest.php", "Test untuk edit/kirim draf serta proteksi kepemilikan.")
        ],
        "mapping": [
            "Dokumentasi teknis menghubungkan kebutuhan fitur dengan acceptance criteria, implementasi, dan test.",
            "B-13A/B memberi contoh jejak dari kebutuhan draf ke route, model SuratPengajuan, tampilan, aturan keamanan, dan pengujian."
        ],
        "limits": [
            "PRD yang ditemukan masih berstatus Draft.",
            "Repository yang ditinjau tidak menunjukkan SRS final atau RTM final; paket ini tidak menyatakan kedua artefak tersebut telah selesai.",
            "Hasil test dalam catatan proyek adalah hasil historis dan tidak dijalankan ulang ketika paket ini disusun."
        ],
        "commits": [
            "7730c1e — 2026-11-23 — author Arman2505 — penyimpanan draf dan dokumentasi/test terkait.",
            "130881a — 2026-11-24 — author Arman2505 — edit dan pengiriman draf.",
            "9708779 — 2026-11-09 — author Arman2505 — pemilihan template aktif dan form dinamis."
        ]
    },
    {
        "code": "J.62SAD00.011.1",
        "title": "Merancang Struktur Perangkat Lunak",
        "folder": "J.62SAD00.011.1 - Merancang Struktur Perangkat Lunak",
        "summary": "Bukti ini menunjukkan pemisahan struktur aplikasi Laravel serta relasi data utama SAKTI. File diagram yang disertakan direkonstruksi dari source code, model, dan migration.",
        "sources": [
            ("README.md", "Ringkasan struktur route, model, helper, controller, view, database, dan test."),
            ("docs/progres-b-08.md", "Peta komponen dan alur fitur data master."),
            ("docs/progres-b-09.md", "Peta komponen dan alur fitur date picker."),
            ("app/Models/SuratPengajuan.php", "Relasi pengajuan dengan user, jenis surat, lampiran, disposisi, dan pengajuan induk/anak."),
            ("database/migrations/0001_01_01_000000_create_users_table.php", "Skema tabel user."),
            ("database/migrations/2025_12_27_170239_create_jenis_surat_table.php", "Skema tabel jenis surat."),
            ("database/migrations/2025_12_27_193528_create_surat_pengajuan_table.php", "Skema tabel pengajuan."),
            ("database/migrations/2026_01_27_223756_create_surat_lampiran_table.php", "Skema tabel lampiran."),
            ("database/migrations/2026_01_29_121557_add_parent_id_to_surat_pengajuan_table.php", "Relasi pengajuan induk dan anak."),
            ("database/migrations/2026_02_02_144838_create_disposisi_table.php", "Skema tabel disposisi."),
        ],
        "mapping": [
            "Pemisahan direktori dan alur request menunjukkan struktur aplikasi.",
            "Model Eloquent dan migration menunjukkan komponen data serta relasi utama.",
            "Diagram terlampir merangkum struktur yang benar-benar tampak pada repository."
        ],
        "limits": [
            "Repository yang ditinjau tidak memuat satu dokumen arsitektur sistem menyeluruh atau file ERD orisinal.",
            "Diagram dalam paket adalah rekonstruksi dari kode, bukan artefak desain historis."
        ]
    },
    {
        "code": "J.62SAD00.012.1",
        "title": "Merancang Komponen Perangkat Lunak",
        "folder": "J.62SAD00.012.1 - Merancang Komponen Perangkat Lunak",
        "summary": "Bukti ini menunjukkan pembagian tanggung jawab komponen SAKTI pada route, middleware, controller, model, service/support, antarmuka, dan test.",
        "sources": [
            ("docs/progres-b-06.md", "Komponen pemilihan template aktif dan form dinamis."),
            ("docs/progres-b-08.md", "Komponen reusable combobox dan validasi data master."),
            ("docs/progres-b-13a.md", "Komponen penyimpanan draf."),
            ("docs/progres-b-13b.md", "Komponen pembukaan, pembaruan, dan pengiriman draf."),
            ("routes/web.php", "Definisi endpoint, middleware, dan handler route."),
            ("app/Http/Controllers/AuthController.php", "Komponen autentikasi dan lockout."),
            ("app/Http/Controllers/TemplateSuratController.php", "Komponen penyediaan template surat."),
            ("app/Http/Middleware/RoleMiddleware.php", "Komponen pembatasan akses berdasarkan role."),
            ("app/Services/SecurityAuditLogger.php", "Komponen pencatatan audit keamanan."),
            ("app/Services/LdapAvailability.php", "Komponen pengecekan ketersediaan LDAP."),
            ("app/Models/SuratPengajuan.php", "Komponen model pengajuan dan relasinya."),
            ("app/Support/MasterData.php", "Komponen aturan/query data master."),
            ("resources/views/surat/edit-draf.blade.php", "Komponen antarmuka edit draf."),
            ("resources/views/components/combobox.blade.php", "Komponen antarmuka combobox reusable."),
            ("public/js/combobox.js", "Logika interaksi combobox."),
            ("tests/Feature/PemilihanTemplateAktifTest.php", "Verifikasi komponen pemilihan template."),
            ("tests/Feature/SimpanDrafB13ATest.php", "Verifikasi komponen simpan draf."),
            ("tests/Feature/EditDrafSuratB13BTest.php", "Verifikasi komponen edit/kirim draf."),
            ("tests/Feature/MasterDataDropdownTest.php", "Verifikasi komponen data master.")
        ],
        "mapping": [
            "Dokumentasi fitur memetakan komponen ke tanggung jawab dan kriteria penerimaan.",
            "Source code dan test memperlihatkan hubungan komponen dan batas antarmukanya.",
            "Riwayat Git memberi atribusi langsung pada beberapa pekerjaan fitur yang tercatat atas handle Arman2505."
        ],
        "limits": [
            "Tidak semua alur memakai controller terpisah; sebagian handler berada langsung di routes/web.php.",
            "Dokumen progres adalah catatan tim. Gunakan riwayat commit untuk menunjukkan kontribusi individual."
        ],
        "commits": [
            "9708779 — 2026-11-09 — author Arman2505 — pemilihan template aktif dan form dinamis.",
            "7730c1e — 2026-11-23 — author Arman2505 — penyimpanan draf.",
            "130881a — 2026-11-24 — author Arman2505 — edit dan pengiriman draf."
        ]
    }
]

def set_cell_shading(cell, fill):
    tc_pr = cell._tc.get_or_add_tcPr()
    shd = OxmlElement("w:shd")
    shd.set(qn("w:fill"), fill)
    tc_pr.append(shd)

def configure_styles(doc):
    section = doc.sections[0]
    section.page_width = Inches(8.5)
    section.page_height = Inches(11)
    section.top_margin = Inches(1)
    section.bottom_margin = Inches(1)
    section.left_margin = Inches(1)
    section.right_margin = Inches(1)
    for name in ("Normal", "Title", "Heading 1", "Heading 2"):
        style = doc.styles[name]
        style.font.name = "Times New Roman"
        style._element.rPr.rFonts.set(qn("w:eastAsia"), "Times New Roman")
    normal = doc.styles["Normal"]
    normal.font.size = Pt(12)
    normal.paragraph_format.line_spacing = 1.1
    normal.paragraph_format.space_before = Pt(0)
    normal.paragraph_format.space_after = Pt(6)
    title = doc.styles["Title"]
    title.font.size = Pt(18)
    title.font.bold = True
    title.paragraph_format.space_after = Pt(8)
    for item in title.element.xpath("./w:pPr/w:pBdr/w:bottom"):
        item.set(qn("w:val"), "nil")
    for name in ("Heading 1", "Heading 2"):
        style = doc.styles[name]
        style.font.size = Pt(15 if name == "Heading 1" else 13)
        style.font.bold = True
        style.font.color.rgb = None
        style.paragraph_format.space_before = Pt(12)
        style.paragraph_format.space_after = Pt(6)
        style.paragraph_format.keep_with_next = True

def add_bullet(doc, text):
    p = doc.add_paragraph(style="List Bullet")
    p.paragraph_format.space_after = Pt(3)
    p.add_run(text)

def create_explanation(unit, folder, copied_sources):
    doc = Document()
    configure_styles(doc)
    title = doc.add_paragraph(style="Title")
    title.add_run("Penjelasan Bukti")
    p = doc.add_paragraph()
    run = p.add_run(unit["code"] + " — " + unit["title"])
    run.bold = True
    p = doc.add_paragraph()
    p.add_run("Proyek: ").bold = True
    p.add_run("SAKTI — Sistem Administrasi dan Kelola Tata Informasi")
    p = doc.add_paragraph()
    p.add_run("Status unit: ").bold = True
    p.add_run("Kompeten (K), sesuai lembar keputusan dan rencana.")

    doc.add_heading("Tujuan penjelasan", level=1)
    doc.add_paragraph(unit["summary"])

    doc.add_heading("Bukti yang disertakan", level=1)
    table = doc.add_table(rows=1, cols=2)
    table.style = "Table Grid"
    table.alignment = WD_TABLE_ALIGNMENT.CENTER
    table.autofit = True
    header = table.rows[0].cells
    header[0].text = "Nama file bukti"
    header[1].text = "Isi atau fungsi bukti"
    for cell in header:
        set_cell_shading(cell, "D9EAF7")
        cell.vertical_alignment = WD_CELL_VERTICAL_ALIGNMENT.CENTER
        for paragraph in cell.paragraphs:
            for run in paragraph.runs:
                run.bold = True
                run.font.name = "Times New Roman"
                run.font.size = Pt(10)
    for source_name, description in copied_sources:
        cells = table.add_row().cells
        cells[0].text = source_name
        cells[1].text = description
        for cell in cells:
            cell.vertical_alignment = WD_CELL_VERTICAL_ALIGNMENT.TOP
            for paragraph in cell.paragraphs:
                paragraph.paragraph_format.space_after = Pt(3)
                paragraph.paragraph_format.line_spacing = 1.0
                for run in paragraph.runs:
                    run.font.name = "Times New Roman"
                    run.font.size = Pt(10)

    doc.add_heading("Keterkaitan bukti dengan unit", level=1)
    for point in unit["mapping"]:
        add_bullet(doc, point)

    if unit.get("commits"):
        doc.add_heading("Atribusi kontribusi", level=1)
        doc.add_paragraph("Riwayat repository mencatat commit berikut dengan author handle Arman2505:")
        for item in unit["commits"]:
            add_bullet(doc, item)

    doc.add_heading("Catatan dan batas bukti", level=1)
    for item in unit["limits"]:
        add_bullet(doc, item)

    doc.add_paragraph(
        "Catatan pemeriksaan: hasil test yang dirujuk pada dokumen proyek merupakan hasil yang tercatat sebelumnya. "
        "Test tidak dijalankan ulang dalam penyusunan paket ini."
    )
    output = folder / ("Penjelasan_Bukti_" + unit["code"] + ".docx")
    doc.save(output)

for unit in units:
    folder = OUT / unit["folder"]
    folder.mkdir(parents=True, exist_ok=True)
    copied_sources = []
    for relative_source, description in unit["sources"]:
        source = ROOT / relative_source
        if not source.is_file():
            raise FileNotFoundError("Bukti sumber tidak ditemukan: " + str(source))
        destination = folder / source.name
        shutil.copy2(source, destination)
        copied_sources.append((destination.name, description))

    if unit["code"] == "J.62SAD00.011.1":
        architecture = folder / "Arsitektur-dan-ERD-SAKTI.md"
        architecture.write_text(
            "# Arsitektur dan ERD SAKTI\\n\\n"
            "Diagram ini direkonstruksi dari struktur source code, model Eloquent, dan migration proyek. "
            "Diagram bukan file desain historis yang ditemukan di repository.\\n\\n"
            "## Arsitektur aplikasi\\n\\n"
            "~~~mermaid\\n"
            "flowchart LR\\n"
            "    U[Pengguna] --> V[Blade Views dan JavaScript]\\n"
            "    V --> MW[Middleware autentikasi, role, sesi, keamanan]\\n"
            "    MW --> R[routes/web.php]\\n"
            "    R --> C[Controllers dan handler route]\\n"
            "    C --> D[Models, Services, Support]\\n"
            "    D --> DB[Database melalui migrations]\\n"
            "    C --> LDAP[Layanan LDAP]\\n"
            "    MW --> AUDIT[SecurityAuditLogger]\\n"
            "    D --> AUDIT\\n"
            "~~~\\n\\n"
            "## ERD ringkas\\n\\n"
            "~~~mermaid\\n"
            "erDiagram\\n"
            "    USER ||--o{ SURAT_PENGAJUAN : mengajukan\\n"
            "    JENIS_SURAT ||--o{ SURAT_PENGAJUAN : menggunakan\\n"
            "    SURAT_PENGAJUAN ||--o{ SURAT_LAMPIRAN : memiliki\\n"
            "    SURAT_PENGAJUAN ||--o{ DISPOSISI : diproses\\n"
            "    SURAT_PENGAJUAN ||--o{ SURAT_PENGAJUAN : parent_id\\n"
            "~~~\\n",
            encoding="utf-8"
        )
        copied_sources.append((architecture.name, "Diagram rekonstruksi arsitektur dan relasi data untuk membantu peninjauan struktur."))

    if unit.get("commits"):
        commit_file = folder / "Riwayat-Commit-Arman.txt"
        commit_file.write_text(
            "Riwayat commit yang diperiksa dari repository Proyek-SAKTI\\n"
            "Author handle tercatat sebagai Arman2505.\\n\\n"
            + "\\n".join(unit["commits"]) + "\\n",
            encoding="utf-8"
        )
        copied_sources.append((commit_file.name, "Ringkasan hash, tanggal, author handle, dan subjek commit yang diverifikasi pada repository."))

    create_explanation(unit, folder, copied_sources)

print("Paket dibuat untuk " + str(len(units)) + " unit.")
