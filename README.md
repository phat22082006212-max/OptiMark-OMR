# OptiMark OMR - Website hỗ trợ chấm điểm phiếu trả lời trắc nghiệm

**OptiMark OMR** là hệ thống website hỗ trợ chấm điểm phiếu trả lời trắc nghiệm tự động từ ảnh chụp phiếu. Hệ thống kết hợp **Laravel** và **FastAPI AI Server** để quản lý kỳ thi, xử lý ảnh, nhận dạng ô trả lời, tính điểm và công bố kết quả cho sinh viên.

---

## 1. Giới thiệu đề tài

Trong các kỳ thi trắc nghiệm, việc chấm điểm thủ công thường mất nhiều thời gian và dễ phát sinh sai sót, đặc biệt khi số lượng bài thi lớn hoặc có nhiều mã đề khác nhau. OptiMark OMR được xây dựng nhằm hỗ trợ giảng viên tự động hóa quy trình chấm phiếu trả lời trắc nghiệm từ ảnh chụp.

Hệ thống sử dụng **OpenCV** để căn chỉnh và cắt vùng thông tin trên phiếu, kết hợp mô hình **YOLOv8** để nhận dạng trạng thái ô đã tô và ô chưa tô. Kết quả nhận dạng được website Laravel đối chiếu với khóa đáp án để tính điểm, lưu trữ kết quả và hỗ trợ giảng viên kiểm tra trước khi công bố cho sinh viên.

---

## 2. Công nghệ sử dụng

| Thành phần | Công nghệ | Vai trò |
|---|---|---|
| Website chính | Laravel | Xử lý nghiệp vụ, giao diện, phân quyền và lưu kết quả |
| Giao diện | Blade, Tailwind CSS | Xây dựng giao diện người dùng |
| Cơ sở dữ liệu | MySQL | Lưu trữ người dùng, kỳ thi, đáp án và kết quả chấm |
| AI Server | Python, FastAPI | Cung cấp API xử lý ảnh và nhận dạng phiếu |
| Xử lý ảnh | OpenCV | Căn chỉnh phiếu, chuẩn hóa ảnh và cắt vùng thông tin |
| Nhận dạng ô trả lời | YOLOv8 | Nhận dạng ô đã tô và ô chưa tô |
| Trợ lý AI | Claude API | Hỗ trợ giảng viên tra cứu dữ liệu bằng ngôn ngữ tự nhiên |
| Huấn luyện mô hình | Kaggle | Huấn luyện mô hình YOLOv8 trên môi trường có GPU |

---

## 3. Chức năng chính

### 3.1. Quản trị viên

- Quản lý tài khoản người dùng.
- Phân quyền hệ thống.
- Quản lý học phần.
- Quản lý sinh viên.
- Cấu hình hệ thống.
- Theo dõi nhật ký hoạt động.

### 3.2. Giảng viên

- Quản lý kỳ thi.
- Quản lý mã đề.
- Quản lý nhóm thi.
- Nhập đáp án thủ công.
- Quét phiếu đáp án bằng AI Server.
- Tải phiếu trả lời và chấm điểm tự động.
- Kiểm tra cảnh báo bài chấm.
- Hiệu chỉnh kết quả nếu cần.
- Công bố điểm cho sinh viên.
- Tra cứu dữ liệu bằng trợ lý AI.

### 3.3. Sinh viên

- Xem danh sách kết quả đã được công bố.
- Xem chi tiết kết quả bài thi.
- Cập nhật thông tin cá nhân.

---

## 4. Kiến trúc hệ thống

Hệ thống gồm hai thành phần chính:

1. **Website Laravel**  
   Đảm nhận giao diện, nghiệp vụ, phân quyền, quản lý dữ liệu và lưu kết quả chấm điểm.

2. **AI Server FastAPI**  
   Đảm nhận xử lý ảnh, căn chỉnh phiếu, cắt vùng thông tin và nhận dạng trạng thái ô trả lời bằng mô hình YOLOv8.

Quy trình chấm điểm tổng quát:

```text
Giảng viên tải ảnh phiếu trả lời
        ↓
Website Laravel tiếp nhận ảnh
        ↓
Laravel gửi ảnh sang AI Server FastAPI
        ↓
OpenCV căn chỉnh phiếu và cắt vùng thông tin
        ↓
YOLOv8 nhận dạng ô đã tô và ô chưa tô
        ↓
AI Server trả kết quả JSON về Laravel
        ↓
Laravel đối chiếu khóa đáp án, tính điểm và lưu kết quả
        ↓
Giảng viên kiểm tra, hiệu chỉnh nếu cần và công bố điểm
```

---

## 5. AI Server và mô hình YOLOv8

### 5.1. API chính

| API | Phương thức | Chức năng |
|---|---|---|
| `/api/scan-answer-key` | POST | Quét phiếu đáp án để tạo khóa đáp án |
| `/api/grade-omr` | POST | Chấm phiếu trả lời trắc nghiệm |

### 5.2. Kết quả JSON mẫu

```json
{
    "student_code": "22082006212",
    "detected_exam_code": "101",
    "sheet_number": "01",
    "answers": {
        "1": "A",
        "2": "C",
        "3": "D",
        "4": null
    },
    "warnings": [
        "blank",
        "multiple"
    ],
    "artifacts": {
        "annotated_image_base64": "..."
    }
}
```

### 5.3. Một số cảnh báo

| Key cảnh báo | Ý nghĩa |
|---|---|
| `blank` | Câu hỏi không có ô nào được tô |
| `multiple` | Một câu có nhiều hơn một ô được tô |
| `exam_code_mismatch` | Mã đề nhận dạng không khớp với mã đề trong hệ thống |
| `missing_student_code` | Không nhận dạng được mã sinh viên hoặc thiếu mã sinh viên |

---

## 6. Kết quả huấn luyện YOLOv8

Mô hình được huấn luyện trên môi trường Kaggle với hai lớp dữ liệu:

- `bubble_filled`: ô đã tô.
- `bubble_empty`: ô chưa tô.

| Tham số | Giá trị |
|---|---|
| Mô hình | YOLOv8n |
| Trọng số khởi tạo | yolov8n.pt |
| Số lớp | 2 |
| Epoch | 100 |
| Batch size | 16 |
| Image size | 640 |
| Trọng số đầu ra | best.pt |

Kết quả validation sau huấn luyện:

| Chỉ số | Giá trị |
|---|---:|
| Precision | 0.99744 |
| Recall | 0.99855 |
| mAP@0.5 | 0.99299 |
| mAP@0.5:0.95 | 0.92425 |

---

## 7. Cài đặt và chạy website Laravel

### 7.1. Yêu cầu môi trường

- PHP >= 8.2
- Composer
- Node.js và npm
- MySQL
- Git

### 7.2. Cài đặt

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
```

### 7.3. Cấu hình cơ sở dữ liệu

Mở file `.env` và cấu hình:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=optimark_omr
DB_USERNAME=root
DB_PASSWORD=
```

Sau đó chạy:

```bash
php artisan migrate --seed
```

### 7.4. Chạy website

```bash
npm run build
php artisan serve
```

Mặc định website chạy tại:

```text
http://127.0.0.1:8000
```

---

## 8. Cài đặt và chạy AI Server

### 8.1. Di chuyển vào thư mục AI Server

```bash
cd ai_server
```

### 8.2. Tạo môi trường ảo Python

```bash
python -m venv venv
```

### 8.3. Kích hoạt môi trường ảo

Trên Windows:

```bash
venv\Scripts\activate
```

### 8.4. Cài đặt thư viện

```bash
pip install -r requirements.txt
```

### 8.5. Chạy AI Server

```bash
uvicorn main:app --reload --port 8001
```

Mặc định AI Server chạy tại:

```text
http://127.0.0.1:8001
```

---

## 9. Cấu hình Laravel gọi AI Server

Trong file `.env` của Laravel, cấu hình địa chỉ AI Server:

```env
OMR_AI_URL=http://127.0.0.1:8001
```

Sau khi thay đổi `.env`, có thể chạy:

```bash
php artisan config:clear
php artisan cache:clear
```

---

## 10. Cấu trúc thư mục tham khảo

```text
OptiMark-OMR/
├── app/
├── bootstrap/
├── config/
├── database/
├── public/
├── resources/
├── routes/
├── storage/
├── ai_server/
│   ├── debug/
│   ├── models/
│   │   └── best.pt
│   ├── templates/
│   │   └── 00001.jpg
│   ├── main.py
│   ├── omr_cropper.py
│   ├── requirements.txt
│   └── yolo_answer_scanner.py
├── .env.example
├── .gitignore
├── composer.json
├── package.json
└── README.md
```

---

## 11. Lưu ý bảo mật

Không đưa các file hoặc thông tin sau lên GitHub:

- `.env`
- Mật khẩu cơ sở dữ liệu
- Khóa API Claude
- `APP_KEY`
- Token cá nhân
- Dữ liệu nhạy cảm của người dùng

Nên sử dụng `.env.example` để cung cấp mẫu cấu hình thay vì đưa trực tiếp file `.env`.

---

## 12. Tác giả

**Tăng Nhật Phát**  
MSSV: 22082006212  
Ngành: Công nghệ thông tin  
Trường Đại học Kiên Giang  
Khóa luận tốt nghiệp năm 2026

---

## 13. Ghi chú

Repository này được xây dựng nhằm phục vụ đề tài khóa luận tốt nghiệp:  
**“Xây dựng website hỗ trợ chấm điểm phiếu trả lời trắc nghiệm”**.
