"""Helper 1-command untuk memperbarui QR Code Demo & QR Code Folder Dokumentasi (mis. setelah membuat link Google Drive)."""
import argparse
from pathlib import Path
import qrcode

OUT_DIR = Path(__file__).resolve().parent


def build_qr(url: str, filename: str) -> Path:
    qr = qrcode.QRCode(
        version=None,
        error_correction=qrcode.constants.ERROR_CORRECT_M,
        box_size=12,
        border=2,
    )
    qr.add_data(url)
    qr.make(fit=True)
    img = qr.make_image(fill_color="#0B1D3A", back_color="white")
    target = OUT_DIR / filename
    img.save(target)
    return target


if __name__ == "__main__":
    parser = argparse.ArgumentParser(description="Regenerate QR codes for PetCare UAS Poster & Pitch Deck")
    parser.add_argument("--demo", default="https://petcareku.web.id", help="URL Live Demo")
    parser.add_argument(
        "--docs",
        required=True,
        help="URL Folder Google Drive Dokumentasi (pastikan permission: Anyone with the link can view)",
    )
    args = parser.parse_args()
    p1 = build_qr(args.demo, "qr_demo_petcare.png")
    p2 = build_qr(args.docs, "qr_dokumentasi_petcare.png")
    print(f"Updated: {p1}")
    print(f"Updated: {p2}")
