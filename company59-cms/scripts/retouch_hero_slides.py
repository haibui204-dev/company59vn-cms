import os
from PIL import Image, ImageEnhance, ImageFilter, ImageOps

source_dir = r"d:\Web 59\company59-cms\public\uploads\hero-slides"
out_dir = r"d:\Web 59\company59-cms\public\uploads\hero-slides"

slides_config = [
    {
        "src": "bg1.jpg",
        "dst": "slide_1_quoc_phong.jpg",
        "contrast": 1.08,
        "color": 1.05,
        "brightness": 0.98,
        "sharpness": 1.15
    },
    {
        "src": "bg2.jpg",
        "dst": "slide_2_so_chi_huy.jpg",
        "contrast": 1.10,
        "color": 1.08,
        "brightness": 0.96,
        "sharpness": 1.20
    },
    {
        "src": "bg3.jpg",
        "dst": "slide_3_tru_so_59.jpg",
        "contrast": 1.12,
        "color": 1.10,
        "brightness": 0.95,
        "sharpness": 1.25
    },
    {
        "src": "bg4.jpg",
        "dst": "slide_4_quy_hoach_drone.jpg",
        "contrast": 1.12,
        "color": 1.05,
        "brightness": 0.95,
        "sharpness": 1.30
    },
    {
        "src": "bg5.jpg",
        "dst": "slide_5_tong_the_bqp.jpg",
        "contrast": 1.10,
        "color": 1.06,
        "brightness": 0.95,
        "sharpness": 1.25
    },
    {
        "src": "bg7.jpg",
        "dst": "slide_6_do_thi_tuong_lai.jpg",
        "contrast": 1.15,
        "color": 1.10,
        "brightness": 0.95,
        "sharpness": 1.20
    }
]

target_w, target_h = 1920, 1080

for cfg in slides_config:
    src_path = os.path.join(source_dir, cfg["src"])
    dst_path = os.path.join(out_dir, cfg["dst"])
    
    img = Image.open(src_path).convert("RGB")
    
    # Resize / Crop to standard 16:9 full HD
    img_ratio = img.width / img.height
    target_ratio = target_w / target_h
    
    if img_ratio > target_ratio:
        new_w = int(img.height * target_ratio)
        offset = (img.width - new_w) // 2
        img = img.crop((offset, 0, offset + new_w, img.height))
    else:
        new_h = int(img.width / target_ratio)
        offset = (img.height - new_h) // 2
        img = img.crop((0, offset, img.width, offset + new_h))
        
    img = img.resize((target_w, target_h), Image.Resampling.LANCZOS)
    
    # Retouching adjustments
    img = ImageEnhance.Contrast(img).enhance(cfg["contrast"])
    img = ImageEnhance.Color(img).enhance(cfg["color"])
    img = ImageEnhance.Brightness(img).enhance(cfg["brightness"])
    img = ImageEnhance.Sharpness(img).enhance(cfg["sharpness"])
    
    # Save optimized progressive JPEG and WebP
    img.save(dst_path, "JPEG", quality=92, progressive=True, optimize=True)
    webp_path = dst_path.rsplit(".", 1)[0] + ".webp"
    img.save(webp_path, "WEBP", quality=90)
    
    print(f"Processed {cfg['src']} -> {cfg['dst']} ({os.path.getsize(dst_path)} bytes)")

print("All 6 backgrounds successfully retouched and exported.")
