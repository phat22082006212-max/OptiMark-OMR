import cv2
import numpy as np
import base64
import json
import re
import requests
import time
import matplotlib.pyplot as plt
from ultralytics import YOLO

DEBUG_SHOW_CONF = True

# ==========================================
# 1. HÀM KẾT NỐI API DATALAB.TO OCR
# ==========================================
def call_datalab_ocr(cropped_img_np, label_type):
    # Thay đổi URL theo đúng Document: dùng /convert thay vì /ocr
    API_URL = "https://www.datalab.to/api/v1/convert"
    
    # Nhớ thay Key thật của bạn nhé
    API_KEY = "OpEATmTRIuuhgqxGTY3oZElq9kYuFCke0YNSewQqWE4" 

    success, buffer = cv2.imencode(".jpg", cropped_img_np)
    if not success:
        return ""

    headers = {
        "X-API-Key": API_KEY
    }

    files = {
        "file": (f"{label_type}.jpg", buffer.tobytes(), "image/jpeg")
    }
    
    # Theo document, chúng ta cần truyền thêm tham số data
    # mode = fast vì ảnh cắt của chúng ta rất nhỏ, cần tốc độ nhanh
    data = {
        "output_format": "markdown",
        "mode": "fast"
    }

    try:
        # BƯỚC 1: SUBMIT ẢNH
        # print(f"-> Gửi {label_type} lên DataLab.to...")
        resp = requests.post(API_URL, headers=headers, files=files, data=data, timeout=30)
        resp.raise_for_status()
        submit_data = resp.json()

        # Lấy link kiểm tra kết quả (request_check_url) như document hướng dẫn
        check_url = submit_data.get("request_check_url")
        if not check_url:
            print("❌ DataLab không trả về link kiểm tra.")
            return ""

        # BƯỚC 2: POLL (CHỜ KẾT QUẢ)
        for _ in range(20): # Thử tối đa 20 lần (20 giây)
            check_resp = requests.get(check_url, headers=headers, timeout=30)
            check_resp.raise_for_status()
            result = check_resp.json()

            if result.get("status") == "complete":
                # Theo document, kết quả nằm trong key "markdown"
                text_out = result.get("markdown", "")
                
                # Làm sạch kết quả (xóa các ký tự markdown thừa nếu có)
                clean_text = str(text_out).replace("*", "").replace("#", "").strip()
                return clean_text
            
            elif result.get("status") == "failed":
                print(f"❌ DataLab báo lỗi xử lý ảnh {label_type}.")
                return ""

            # Nếu status là 'processing', nghỉ 1 giây rồi hỏi tiếp
            time.sleep(1)

        print(f"❌ Hết thời gian chờ {label_type}.")
        return ""

    except Exception as e:
        print(f"❌ Lỗi kết nối {label_type}: {e}")
        return ""
# ==========================================
# 2. CÁC HÀM XỬ LÝ OMR CŨ
# ==========================================
def normalize_answer_key(answer_key):
    if answer_key is None: return {}
    if isinstance(answer_key, str):
        try: answer_key = json.loads(answer_key)
        except Exception: return {}
    if not isinstance(answer_key, dict): return {}
    normalized = {}
    for k, v in answer_key.items():
        try: normalized[int(k)] = str(v).strip().upper()
        except Exception: continue
    return normalized

def extract_columns_new(image):
    if image is None: return []
    H, W = image.shape[:2]
    gray = cv2.cvtColor(image, cv2.COLOR_BGR2GRAY)
    th = cv2.adaptiveThreshold(gray, 255, cv2.ADAPTIVE_THRESH_GAUSSIAN_C, cv2.THRESH_BINARY_INV, 31, 15)
    y0 = int(H * 0.55)
    roi = th[y0:H, :]
    kernel = cv2.getStructuringElement(cv2.MORPH_RECT, (5, 5))
    roi = cv2.morphologyEx(roi, cv2.MORPH_CLOSE, kernel, iterations=1)
    roi = cv2.dilate(roi, kernel, iterations=1)
    contours, _ = cv2.findContours(roi, cv2.RETR_EXTERNAL, cv2.CHAIN_APPROX_SIMPLE)
    candidates = []
    for c in contours:
        x, y, w, h = cv2.boundingRect(c)
        area = cv2.contourArea(c)
        aspect = w / float(h + 1e-6)
        if area > 4000 and 0.30 < aspect < 1.40 and h > H * 0.12 and w > W * 0.10:
            candidates.append((x, y + y0, w, h, area))
    candidates = sorted(candidates, key=lambda t: t[4], reverse=True)[:8]
    candidates = sorted(candidates, key=lambda t: t[0])
    if len(candidates) < 4:
        x1, x2 = int(W * 0.06), int(W * 0.96)
        y1, y2 = int(H * 0.62), int(H * 0.90)
        total_w = x2 - x1
        gap = int(total_w * 0.02)
        box_w = (total_w - 3 * gap) // 4
        candidates = []
        for i in range(4):
            x = x1 + i * (box_w + gap)
            candidates.append((x, y1, box_w, y2 - y1, 0))
    candidates = candidates[:4]
    crops = []
    for x, y, w, h, _ in candidates:
        pad = 6
        x1, y1 = max(0, x - pad), max(0, y - pad)
        x2, y2 = min(W, x + w + pad), min(H, y + h + pad)
        crops.append((image[y1:y2, x1:x2], x1, y1))
    return crops

def dich_toa_do_sang_dap_an(x_center, y_center, img_w, img_h, col_idx):
    chieu_cao_1_hang = img_h / 11.0
    chi_so_hang = int(y_center / chieu_cao_1_hang)
    if chi_so_hang == 0: return None, None
    cau_so = (col_idx * 10) + chi_so_hang
    chieu_rong_1_cot = img_w / 5.0
    chi_so_cot = int(x_center / chieu_rong_1_cot)
    tu_dien_dap_an = {1: 'A', 2: 'B', 3: 'C', 4: 'D'}
    dap_an = tu_dien_dap_an.get(chi_so_cot, "?")
    return cau_so, dap_an

def ve_nhan(drawn_img, x1, y1, x2, y2, label, color):
    cv2.rectangle(drawn_img, (x1, y1), (x2, y2), color, 2)
    (tw, th), _ = cv2.getTextSize(label, cv2.FONT_HERSHEY_SIMPLEX, 0.45, 1)
    y_text = max(0, y1 - th - 6)
    cv2.rectangle(drawn_img, (x1, y_text), (x1 + tw + 4, y1), color, -1)
    cv2.putText(drawn_img, label, (x1 + 2, y1 - 3), cv2.FONT_HERSHEY_SIMPLEX, 0.45, (255, 255, 255), 1)


# ==========================================
# 3. HÀM CHÍNH (Đã tích hợp Theo dõi & In Kết Quả Rõ Ràng)
# ==========================================
def process_omr_image(image_bytes, model, answer_key=None):
    if model is None: return {"status": "error", "message": "Model chưa được tải."}
    img_cv = cv2.imdecode(image_bytes, cv2.IMREAD_COLOR)
    if img_cv is None: return {"status": "error", "message": "Không thể giải mã file ảnh."}
    
    answer_key = normalize_answer_key(answer_key)
    img_full = img_cv.copy()
    H_img, W_img = img_cv.shape[:2]

    # Các biến lưu kết quả OCR
    student_code = None
    last_name = None
    first_name = None
    exam_code = None

    # Biến theo dõi xem YOLO có phát hiện được 3 cái box này không
    box_detected = {
        'student_name': False,
        'student_id': False,
        'exam_code': False
    }
    
    # Biến lưu chữ đọc được để in ra tổng hợp
    ocr_results_text = {
        'student_name': "",
        'student_id': "",
        'exam_code': ""
    }

    # --- BƯỚC A: TÌM BOX, CẮT ẢNH VÀ GỌI OCR ---
    print("\n[HỆ THỐNG] Đang quét tìm các vùng thông tin thí sinh...")
    results_full = model.predict(source=img_cv, save=False, conf=0.25, iou=0.4, verbose=False)
    
    for box in results_full[0].boxes:
        ten_nhan = model.names[int(box.cls[0])]
        
        if ten_nhan in ['student_name', 'student_id', 'exam_code']:
            # Đánh dấu là ĐÃ PHÁT HIỆN được khung này
            box_detected[ten_nhan] = True

            x1, y1, x2, y2 = map(int, box.xyxy[0])
            conf_score = float(box.conf[0])
            
            # Cắt ảnh có Padding
            crop_y1, crop_y2 = max(0, y1 - 5), min(H_img, y2 + 5)
            crop_x1, crop_x2 = max(0, x1 - 5), min(W_img, x2 + 5)
            cropped_box = img_cv[crop_y1:crop_y2, crop_x1:crop_x2]

            # GỌI API OCR
            ocr_text = call_datalab_ocr(cropped_box, ten_nhan)
            
            # Lưu lại kết quả để in
            ocr_results_text[ten_nhan] = ocr_text

            # Phân loại dữ liệu cho Laravel
            if ten_nhan == 'student_id':
                # Xóa mọi ký tự không phải là số
                digits_only = re.sub(r'\D', '', ocr_text)
                
                # Tìm chuỗi có đúng 8 chữ số liên tiếp
                match = re.search(r'\d{11}', digits_only)
                if match:
                    student_code = match.group(0)
                else:
                    # Dự phòng: Nếu mssv ngắn/dài hơn, chỉ lấy tối đa 8 số đầu tiên
                    student_code = digits_only[:8] 

            elif ten_nhan == 'exam_code':
                # Mã đề: Chỉ giữ lại các chữ số, loại bỏ mọi chữ cái và dấu
                exam_code = re.sub(r'\D', '', ocr_text)

            elif ten_nhan == 'student_name':
                # 1. Xóa các tiền tố nhãn thừa (Họ và tên thí sinh:, Thí sinh:, v.v.)
                clean_name = re.sub(r'(?i)^(họ và tên( thí sinh)?|họ tên|thí sinh|tên)\s*[:\-]?\s*', '', ocr_text)
                
                # 2. Loại bỏ các ký tự đặc biệt (dấu nháy đơn, nháy kép, dấu chấm, phẩy...)
                # Regex [^\w\s] sẽ xóa mọi thứ KHÔNG phải là chữ cái, số, hoặc khoảng trắng
                clean_name = re.sub(r'[^\w\s]', '', clean_name)
                
                # 3. Loại bỏ luôn các con số nếu OCR đọc dính vào tên
                clean_name = re.sub(r'\d+', '', clean_name)
                
                # 4. Xóa khoảng trắng thừa giữa các từ
                clean_name = re.sub(r'\s+', ' ', clean_name).strip()

                # Tách họ và tên
                parts = clean_name.split()
                if len(parts) > 1:
                    first_name = parts[-1]
                    last_name = " ".join(parts[:-1])
                else:
                    first_name = clean_name
                    last_name = ""

            # Vẽ Box & Label OCR lên ảnh gốc
            label = f"{ten_nhan}: {ocr_text} ({conf_score:.2f})"
            ve_nhan(img_full, x1, y1, x2, y2, label, (255, 0, 0)) 

    # --- IN TỔNG HỢP KẾT QUẢ BOX VÀ OCR ---
    print("\n" + "="*50)
    print(" BÁO CÁO NHẬN DIỆN THÔNG TIN THÍ SINH")
    print("="*50)
    for box_name in ['student_name', 'student_id', 'exam_code']:
        if box_detected[box_name]:
            text_read = ocr_results_text[box_name]
            if text_read:
                print(f"✅ Đã phát hiện box [{box_name}] | OCR Đọc được: '{text_read}'")
            else:
                print(f"⚠️ Đã phát hiện box [{box_name}] nhưng OCR đọc KHÔNG RA CHỮ (hoặc lỗi mạng)")
        else:
            print(f"❌ KHÔNG phát hiện thấy box [{box_name}] trên tờ giấy!")
    print("="*50 + "\n")
    # ------------------------------------------------------------


    # --- BƯỚC B: CHẤM ĐIỂM TRẮC NGHIỆM ---
    cols = extract_columns_new(img_cv)
    if len(cols) != 4: return {"status": "error", "message": "Không nhận diện được khuôn mẫu bài thi."}
    box_theo_cau = {}
    
    for col_idx, (col_img, offset_x, offset_y) in enumerate(cols):
        img_h, img_w = col_img.shape[:2]
        results = model.predict(source=col_img, save=False, conf=0.3, iou=0.4, verbose=False)
        for box in results[0].boxes:
            ten_nhan = model.names[int(box.cls[0])]
            if ten_nhan != 'selected': continue 
            x_c, y_c, w_box, h_box = box.xywh[0]
            cau_so, dap_an = dich_toa_do_sang_dap_an(x_c.item(), y_c.item(), img_w, img_h, col_idx)
            if cau_so is None or dap_an == "?": continue
            if cau_so not in box_theo_cau: box_theo_cau[cau_so] = []
            x1, y1, x2, y2 = map(int, box.xyxy[0])
            conf_score = float(box.conf[0])
            box_theo_cau[cau_so].append({"dap_an": dap_an, "xyxy": (x1, y1, x2, y2), "conf": conf_score})

    bai_lam_sinh_vien = {}
    drawn_cols_base64 = []
    
    for col_idx, (col_img, offset_x, offset_y) in enumerate(cols):
        drawn_col = col_img.copy()
        for q in range(col_idx * 10 + 1, col_idx * 10 + 11):
            ds = box_theo_cau.get(q, [])
            ds_dap_an = sorted(list(set([item["dap_an"] for item in ds])))
            dap_an_dung = answer_key.get(q, None)
            
            if len(ds_dap_an) == 0: trang_thai = "blank"
            elif len(ds_dap_an) > 1: trang_thai = "double"
            elif dap_an_dung is not None and ds_dap_an[0] == dap_an_dung: trang_thai = "correct"
            else: trang_thai = "wrong"

            if len(ds_dap_an) == 0: bai_lam_sinh_vien[q] = "Bỏ trống"
            elif len(ds_dap_an) > 1: bai_lam_sinh_vien[q] = f"{','.join(ds_dap_an)} (Tô đôi)"
            else: bai_lam_sinh_vien[q] = ds_dap_an[0]

            if trang_thai == "correct": color, text = (0, 255, 0), "CORRECT"
            elif trang_thai == "wrong": color, text = (0, 0, 255), "WRONG"
            elif trang_thai == "double": color, text = (0, 165, 255), "DOUBLE"
            else: color, text = (180, 180, 180), "BLANK"

            for item in ds:
                x1, y1, x2, y2 = item["xyxy"]
                label = f"{item['conf']:.2f}" if DEBUG_SHOW_CONF else f"{item['dap_an']} {text}"
                ve_nhan(drawn_col, x1, y1, x2, y2, label, color)

        _, buffer_col = cv2.imencode('.jpg', drawn_col)
        drawn_cols_base64.append(base64.b64encode(buffer_col).decode('utf-8'))

    ket_qua = {str(i): bai_lam_sinh_vien.get(i, "Bỏ trống") for i in range(1, 41)}
    
    _, buffer_full = cv2.imencode('.jpg', img_full)
    img_full_base64 = base64.b64encode(buffer_full).decode('utf-8')

    return {
        "status": "success", 
        "student_code": student_code, 
        "last_name": last_name, 
        "first_name": first_name,
        "exam_code": exam_code, 
        "data": ket_qua, 
        "image_full": img_full_base64, 
        "image_cols": drawn_cols_base64
    }