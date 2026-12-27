from __future__ import annotations

from pathlib import Path

from PIL import Image
from pptx import Presentation
from pptx.dml.color import RGBColor
from pptx.enum.shapes import MSO_SHAPE
from pptx.enum.text import PP_ALIGN
from pptx.util import Inches, Pt


PRIMARY = RGBColor(24, 119, 242)
PRIMARY_DARK = RGBColor(15, 23, 42)
PRIMARY_LIGHT = RGBColor(235, 243, 254)
SUCCESS = RGBColor(16, 185, 129)
WARNING = RGBColor(245, 158, 11)
DANGER = RGBColor(239, 68, 68)
TEXT_DARK = RGBColor(15, 23, 42)
TEXT_MUTED = RGBColor(71, 85, 105)
WHITE = RGBColor(255, 255, 255)


def fit_image(path: Path, max_w: float, max_h: float) -> tuple[float, float]:
    """Return image size in inches that fits within max box while preserving ratio."""
    with Image.open(path) as image:
        width, height = image.size

    if width == 0 or height == 0:
        return max_w, max_h

    aspect = width / height
    target_aspect = max_w / max_h

    if aspect > target_aspect:
        return max_w, max_w / aspect
    return max_h * aspect, max_h


def set_slide_background(slide, color: RGBColor) -> None:
    bg = slide.shapes.add_shape(MSO_SHAPE.RECTANGLE, Inches(0), Inches(0), Inches(13.333), Inches(7.5))
    bg.fill.solid()
    bg.fill.fore_color.rgb = color
    bg.line.fill.background()


def add_header(slide, title: str, subtitle: str | None = None) -> None:
    banner = slide.shapes.add_shape(MSO_SHAPE.RECTANGLE, Inches(0), Inches(0), Inches(13.333), Inches(1.1))
    banner.fill.solid()
    banner.fill.fore_color.rgb = PRIMARY_DARK
    banner.line.fill.background()

    title_box = slide.shapes.add_textbox(Inches(0.6), Inches(0.18), Inches(9.6), Inches(0.5))
    p = title_box.text_frame.paragraphs[0]
    p.text = title
    p.font.size = Pt(29)
    p.font.bold = True
    p.font.color.rgb = WHITE
    p.font.name = "Segoe UI"

    if subtitle:
        sub_box = slide.shapes.add_textbox(Inches(0.6), Inches(0.63), Inches(12.0), Inches(0.3))
        sub_p = sub_box.text_frame.paragraphs[0]
        sub_p.text = subtitle
        sub_p.font.size = Pt(13)
        sub_p.font.color.rgb = RGBColor(191, 219, 254)
        sub_p.font.name = "Segoe UI"


def add_bullets(slide, left: float, top: float, width: float, height: float, bullets: list[str], color: RGBColor = TEXT_DARK) -> None:
    box = slide.shapes.add_textbox(Inches(left), Inches(top), Inches(width), Inches(height))
    tf = box.text_frame
    tf.clear()
    tf.word_wrap = True

    for idx, bullet in enumerate(bullets):
        paragraph = tf.paragraphs[0] if idx == 0 else tf.add_paragraph()
        paragraph.text = bullet
        paragraph.level = 0
        paragraph.font.name = "Segoe UI"
        paragraph.font.size = Pt(18)
        paragraph.font.color.rgb = color
        paragraph.space_after = Pt(10)


def add_card(slide, left: float, top: float, width: float, height: float, title: str, bullets: list[str], accent: RGBColor) -> None:
    card = slide.shapes.add_shape(MSO_SHAPE.ROUNDED_RECTANGLE, Inches(left), Inches(top), Inches(width), Inches(height))
    card.fill.solid()
    card.fill.fore_color.rgb = WHITE
    card.line.color.rgb = RGBColor(226, 232, 240)

    accent_bar = slide.shapes.add_shape(MSO_SHAPE.RECTANGLE, Inches(left), Inches(top), Inches(width), Inches(0.14))
    accent_bar.fill.solid()
    accent_bar.fill.fore_color.rgb = accent
    accent_bar.line.fill.background()

    title_box = slide.shapes.add_textbox(Inches(left + 0.2), Inches(top + 0.2), Inches(width - 0.4), Inches(0.6))
    p = title_box.text_frame.paragraphs[0]
    p.text = title
    p.font.name = "Segoe UI"
    p.font.bold = True
    p.font.size = Pt(18)
    p.font.color.rgb = TEXT_DARK

    add_bullets(
        slide,
        left=left + 0.25,
        top=top + 0.86,
        width=width - 0.45,
        height=height - 1.0,
        bullets=bullets,
        color=TEXT_MUTED,
    )


def add_image_panel(slide, image_path: Path, left: float, top: float, width: float, height: float) -> None:
    frame = slide.shapes.add_shape(MSO_SHAPE.ROUNDED_RECTANGLE, Inches(left), Inches(top), Inches(width), Inches(height))
    frame.fill.solid()
    frame.fill.fore_color.rgb = WHITE
    frame.line.color.rgb = RGBColor(203, 213, 225)

    max_w = width - 0.28
    max_h = height - 0.28
    img_w, img_h = fit_image(image_path, max_w=max_w, max_h=max_h)
    img_left = left + (width - img_w) / 2
    img_top = top + (height - img_h) / 2
    slide.shapes.add_picture(str(image_path), Inches(img_left), Inches(img_top), Inches(img_w), Inches(img_h))


def add_feature_slide(
    prs: Presentation,
    title: str,
    subtitle: str,
    points: list[str],
    screenshot: Path,
    caption: str,
) -> None:
    slide = prs.slides.add_slide(prs.slide_layouts[6])
    set_slide_background(slide, PRIMARY_LIGHT)
    add_header(slide, title, subtitle)

    add_card(
        slide,
        left=0.6,
        top=1.45,
        width=4.3,
        height=5.25,
        title="Nilai Untuk Pengguna",
        bullets=points,
        accent=PRIMARY,
    )

    add_image_panel(slide, screenshot, left=5.2, top=1.45, width=7.5, height=5.25)

    caption_box = slide.shapes.add_textbox(Inches(5.25), Inches(6.82), Inches(7.0), Inches(0.3))
    p = caption_box.text_frame.paragraphs[0]
    p.text = f"Contoh tampilan: {caption}"
    p.font.name = "Segoe UI"
    p.font.size = Pt(11)
    p.font.color.rgb = TEXT_MUTED
    p.alignment = PP_ALIGN.RIGHT


def build_presentation(base_dir: Path) -> Path:
    docs_dir = base_dir / "docs"
    screenshots = docs_dir / "screenshots"
    output = docs_dir / "KlinikYayasan-Presentasi-User.pptx"

    prs = Presentation()
    prs.slide_width = Inches(13.333)
    prs.slide_height = Inches(7.5)

    # Slide 1: Cover
    slide = prs.slides.add_slide(prs.slide_layouts[6])
    set_slide_background(slide, PRIMARY_DARK)

    circle1 = slide.shapes.add_shape(MSO_SHAPE.OVAL, Inches(10.6), Inches(-1.3), Inches(4.8), Inches(4.8))
    circle1.fill.solid()
    circle1.fill.fore_color.rgb = RGBColor(30, 64, 175)
    circle1.fill.transparency = 0.2
    circle1.line.fill.background()

    circle2 = slide.shapes.add_shape(MSO_SHAPE.OVAL, Inches(-1.6), Inches(5.0), Inches(4.8), Inches(4.8))
    circle2.fill.solid()
    circle2.fill.fore_color.rgb = RGBColor(37, 99, 235)
    circle2.fill.transparency = 0.25
    circle2.line.fill.background()

    top_tag = slide.shapes.add_shape(MSO_SHAPE.ROUNDED_RECTANGLE, Inches(0.8), Inches(0.8), Inches(3.6), Inches(0.55))
    top_tag.fill.solid()
    top_tag.fill.fore_color.rgb = PRIMARY
    top_tag.line.fill.background()
    tag_text = top_tag.text_frame.paragraphs[0]
    tag_text.text = "PRESENTASI APLIKASI"
    tag_text.font.name = "Segoe UI"
    tag_text.font.size = Pt(14)
    tag_text.font.bold = True
    tag_text.font.color.rgb = WHITE
    tag_text.alignment = PP_ALIGN.CENTER

    title_box = slide.shapes.add_textbox(Inches(0.8), Inches(1.7), Inches(9.5), Inches(1.2))
    p = title_box.text_frame.paragraphs[0]
    p.text = "KlinikYayasan"
    p.font.name = "Segoe UI"
    p.font.size = Pt(54)
    p.font.bold = True
    p.font.color.rgb = WHITE

    subtitle_box = slide.shapes.add_textbox(Inches(0.82), Inches(3.1), Inches(10.5), Inches(1.4))
    subtitle = subtitle_box.text_frame.paragraphs[0]
    subtitle.text = "Digitalisasi Pelayanan Klinik yang Cepat, Rapi, dan Terintegrasi"
    subtitle.font.name = "Segoe UI"
    subtitle.font.size = Pt(24)
    subtitle.font.color.rgb = RGBColor(191, 219, 254)

    info_box = slide.shapes.add_textbox(Inches(0.82), Inches(6.4), Inches(8.5), Inches(0.4))
    info = info_box.text_frame.paragraphs[0]
    info.text = "Demo untuk pengguna | April 2026"
    info.font.name = "Segoe UI"
    info.font.size = Pt(14)
    info.font.color.rgb = RGBColor(148, 163, 184)

    # Slide 2: Why
    slide = prs.slides.add_slide(prs.slide_layouts[6])
    set_slide_background(slide, PRIMARY_LIGHT)
    add_header(slide, "Kenapa KlinikYayasan?", "Masalah operasional yang diselesaikan aplikasi")

    add_card(
        slide,
        left=0.65,
        top=1.45,
        width=6.1,
        height=4.95,
        title="Sebelum Digitalisasi",
        bullets=[
            "Data pasien tercecer di buku atau file terpisah",
            "Antrean sulit dipantau real-time",
            "Rekam medis dan resep tidak terhubung",
            "Stok obat rawan habis atau kedaluwarsa",
        ],
        accent=DANGER,
    )
    add_card(
        slide,
        left=6.85,
        top=1.45,
        width=5.85,
        height=4.95,
        title="Dengan KlinikYayasan",
        bullets=[
            "Satu sistem untuk pasien, kunjungan, dan farmasi",
            "Dokter, admin, dan apoteker bekerja di alur yang sama",
            "Monitoring stok, MCU, dan laporan jadi lebih mudah",
            "Data siap dipakai untuk keputusan manajerial",
        ],
        accent=SUCCESS,
    )

    highlight = slide.shapes.add_shape(MSO_SHAPE.ROUNDED_RECTANGLE, Inches(0.65), Inches(6.62), Inches(12.05), Inches(0.58))
    highlight.fill.solid()
    highlight.fill.fore_color.rgb = RGBColor(219, 234, 254)
    highlight.line.color.rgb = RGBColor(147, 197, 253)
    htext = highlight.text_frame.paragraphs[0]
    htext.text = "Outcome utama: pelayanan lebih cepat, data lebih rapi, dan risiko operasional menurun."
    htext.font.name = "Segoe UI"
    htext.font.size = Pt(16)
    htext.font.bold = True
    htext.font.color.rgb = RGBColor(30, 64, 175)
    htext.alignment = PP_ALIGN.CENTER

    # Slide 3: End-to-end flow
    slide = prs.slides.add_slide(prs.slide_layouts[6])
    set_slide_background(slide, WHITE)
    add_header(slide, "Alur Layanan End-to-End", "Dari pasien datang sampai data jadi laporan")

    step_titles = [
        "1. Login & Pilih Klinik",
        "2. Registrasi Pasien",
        "3. Antrean Kunjungan",
        "4. Pemeriksaan Dokter",
        "5. Resep & Farmasi",
        "6. Laporan & Monitoring",
    ]
    step_colors = [PRIMARY, RGBColor(59, 130, 246), RGBColor(14, 165, 233), RGBColor(16, 185, 129), WARNING, RGBColor(99, 102, 241)]

    left = 0.55
    top = 2.25
    box_w = 2.05
    box_h = 2.1
    gap = 0.1

    for idx, title in enumerate(step_titles):
        x = left + idx * (box_w + gap)
        step = slide.shapes.add_shape(MSO_SHAPE.ROUNDED_RECTANGLE, Inches(x), Inches(top), Inches(box_w), Inches(box_h))
        step.fill.solid()
        step.fill.fore_color.rgb = RGBColor(248, 250, 252)
        step.line.color.rgb = step_colors[idx]
        step.line.width = Pt(2)

        tbox = slide.shapes.add_textbox(Inches(x + 0.15), Inches(top + 0.24), Inches(box_w - 0.3), Inches(box_h - 0.45))
        tf = tbox.text_frame
        tf.word_wrap = True
        p = tf.paragraphs[0]
        p.text = title
        p.font.name = "Segoe UI"
        p.font.size = Pt(15)
        p.font.bold = True
        p.font.color.rgb = TEXT_DARK
        p.alignment = PP_ALIGN.CENTER

        if idx < len(step_titles) - 1:
            arrow = slide.shapes.add_shape(
                MSO_SHAPE.RIGHT_ARROW,
                Inches(x + box_w + 0.01),
                Inches(top + 0.8),
                Inches(0.08),
                Inches(0.5),
            )
            arrow.fill.solid()
            arrow.fill.fore_color.rgb = RGBColor(148, 163, 184)
            arrow.line.fill.background()

    note = slide.shapes.add_shape(MSO_SHAPE.ROUNDED_RECTANGLE, Inches(0.8), Inches(5.25), Inches(11.9), Inches(1.35))
    note.fill.solid()
    note.fill.fore_color.rgb = PRIMARY_LIGHT
    note.line.color.rgb = RGBColor(191, 219, 254)

    note_text = note.text_frame
    note_text.word_wrap = True
    p = note_text.paragraphs[0]
    p.text = "Semua modul saling terhubung, sehingga user tidak perlu input data berulang. "
    p.font.name = "Segoe UI"
    p.font.size = Pt(16)
    p.font.bold = True
    p.font.color.rgb = RGBColor(30, 64, 175)
    p.alignment = PP_ALIGN.CENTER

    p2 = note_text.add_paragraph()
    p2.text = "Ini yang membuat proses harian klinik lebih efisien dan minim kesalahan."
    p2.font.name = "Segoe UI"
    p2.font.size = Pt(15)
    p2.font.color.rgb = RGBColor(30, 64, 175)
    p2.alignment = PP_ALIGN.CENTER

    # Slides 4-8: Feature with screenshots
    add_feature_slide(
        prs,
        title="Akses Aman & Dashboard",
        subtitle="Semua user masuk dari satu portal dengan tampilan ringkas",
        points=[
            "Login sesuai role pengguna",
            "Pilih klinik aktif sebelum bekerja",
            "Dashboard menampilkan ringkasan kondisi harian",
            "Membantu monitoring cepat tanpa buka banyak menu",
        ],
        screenshot=screenshots / "03-dashboard-admin.png",
        caption="Dashboard ringkas untuk pemantauan operasional",
    )

    add_feature_slide(
        prs,
        title="Pendaftaran Pasien & Antrean",
        subtitle="Alur front-office menjadi lebih cepat dan terstruktur",
        points=[
            "Cari pasien lama atau tambah pasien baru",
            "Nomor RM tersimpan rapi untuk kunjungan berikutnya",
            "Pendaftaran antrean lebih cepat",
            "Data awal keluhan bisa langsung dicatat",
        ],
        screenshot=screenshots / "05-visits-create-modal.png",
        caption="Form pembuatan antrean pasien",
    )

    add_feature_slide(
        prs,
        title="Rekam Medis Dokter",
        subtitle="Pemeriksaan pasien terdokumentasi jelas",
        points=[
            "Dokter melihat profil dan riwayat kunjungan pasien",
            "Input hasil pemeriksaan harian secara digital",
            "Rencana terapi dan resep dicatat dalam alur yang sama",
            "Data mudah ditelusuri saat kontrol ulang",
        ],
        screenshot=screenshots / "09-medical-records.png",
        caption="Halaman rekam medis saat konsultasi",
    )

    add_feature_slide(
        prs,
        title="Farmasi & Stok Obat",
        subtitle="Kontrol persediaan obat lebih aman",
        points=[
            "Pantau stok per obat dan per batch",
            "Deteksi dini stok menipis",
            "Monitoring tanggal kedaluwarsa",
            "Dukung proses finalisasi resep dengan data stok aktual",
        ],
        screenshot=screenshots / "06-stock-management.png",
        caption="Dashboard stok obat farmasi",
    )

    add_feature_slide(
        prs,
        title="MCU & Laporan Manajemen",
        subtitle="Data klinik tidak hanya tercatat, tetapi bisa dianalisis",
        points=[
            "Pencatatan Medical Check-Up karyawan",
            "Riwayat MCU tersimpan dan mudah ditelusuri",
            "Laporan membantu melihat tren layanan",
            "Mendukung evaluasi dan pengambilan keputusan",
        ],
        screenshot=screenshots / "08-reports.png",
        caption="Halaman laporan untuk monitoring kinerja klinik",
    )

    # Slide 9: Role cards
    slide = prs.slides.add_slide(prs.slide_layouts[6])
    set_slide_background(slide, WHITE)
    add_header(slide, "Peran Pengguna di Dalam Sistem", "Hak akses disesuaikan agar kerja tim lebih fokus dan aman")

    role_cards = [
        ("Admin Klinik", ["Registrasi pasien", "Kelola antrean", "Monitoring operasional harian"], PRIMARY),
        ("Dokter", ["Pemeriksaan pasien", "Input rekam medis", "Menentukan terapi dan resep"], SUCCESS),
        ("Apoteker", ["Kelola stok obat", "Finalisasi resep", "Pantau batch kedaluwarsa"], WARNING),
        ("Manajer / Pimpinan", ["Lihat dashboard lintas klinik", "Pantau laporan", "Evaluasi performa layanan"], RGBColor(99, 102, 241)),
    ]

    x_positions = [0.65, 3.85, 7.05, 10.25]
    for idx, (title, items, accent) in enumerate(role_cards):
        add_card(
            slide,
            left=x_positions[idx],
            top=1.8,
            width=2.45,
            height=4.75,
            title=title,
            bullets=items,
            accent=accent,
        )

    # Slide 10: Benefit summary
    slide = prs.slides.add_slide(prs.slide_layouts[6])
    set_slide_background(slide, PRIMARY_DARK)

    add_header(slide, "Kesimpulan & Ajakan Implementasi", "Nilai utama KlinikYayasan untuk pengguna")

    summary_card = slide.shapes.add_shape(MSO_SHAPE.ROUNDED_RECTANGLE, Inches(0.9), Inches(1.8), Inches(11.5), Inches(3.95))
    summary_card.fill.solid()
    summary_card.fill.fore_color.rgb = RGBColor(15, 34, 64)
    summary_card.line.color.rgb = RGBColor(59, 130, 246)

    summary_title = slide.shapes.add_textbox(Inches(1.25), Inches(2.15), Inches(10.8), Inches(0.5))
    st = summary_title.text_frame.paragraphs[0]
    st.text = "KlinikYayasan membantu tim klinik bekerja lebih cepat, terukur, dan minim risiko."
    st.font.name = "Segoe UI"
    st.font.size = Pt(24)
    st.font.bold = True
    st.font.color.rgb = WHITE
    st.alignment = PP_ALIGN.CENTER

    add_bullets(
        slide,
        left=1.5,
        top=2.9,
        width=10.0,
        height=2.35,
        bullets=[
            "Pelayanan pasien lebih terstruktur dari registrasi sampai obat",
            "Dokumentasi medis lebih rapi dan mudah ditelusuri",
            "Keputusan manajerial didukung data dashboard dan laporan",
            "Siap dipakai untuk operasional multi-klinik",
        ],
        color=RGBColor(191, 219, 254),
    )

    close = slide.shapes.add_shape(MSO_SHAPE.ROUNDED_RECTANGLE, Inches(3.4), Inches(6.15), Inches(6.5), Inches(0.8))
    close.fill.solid()
    close.fill.fore_color.rgb = PRIMARY
    close.line.fill.background()
    ctext = close.text_frame.paragraphs[0]
    ctext.text = "Terima kasih. Sesi tanya jawab & demo alur bisa dimulai."
    ctext.font.name = "Segoe UI"
    ctext.font.size = Pt(17)
    ctext.font.bold = True
    ctext.font.color.rgb = WHITE
    ctext.alignment = PP_ALIGN.CENTER

    prs.save(output)
    return output


if __name__ == "__main__":
    project_root = Path(__file__).resolve().parents[2]
    out = build_presentation(project_root)
    print(f"Presentation generated: {out}")
