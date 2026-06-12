from fastapi import FastAPI, UploadFile, File, Form
from fastapi.middleware.cors import CORSMiddleware

import json

from yolo_answer_scanner import YoloAnswerScanner


app = FastAPI(title="OptiMark OMR AI Server")

app.add_middleware(
    CORSMiddleware,
    allow_origins=["*"],
    allow_credentials=True,
    allow_methods=["*"],
    allow_headers=["*"],
)

scanner = None


@app.on_event("startup")
def load_model():
    global scanner

    scanner = YoloAnswerScanner()
    print("✅ Đã tải YOLO model models/best.pt")


@app.get("/")
def home():
    return {
        "status": "ok",
        "message": "OptiMark OMR AI Server đang chạy",
        "model": "models/best.pt",
    }


@app.post("/api/scan-answer-key")
async def scan_answer_key(
    image: UploadFile = File(...),
    exam_code: str = Form(""),
    question_count: int = Form(40),
):
    """
    Endpoint quét phiếu đáp án mẫu của giảng viên.

    Trả về:
    - answers
    - warnings
    - debug_paths
    - artifacts.annotated_image_base64: ảnh full paper đã làm phẳng + vẽ box
    """

    if scanner is None:
        return {
            "status": "error",
            "message": "AI model chưa được tải.",
            "answers": {},
            "warnings": [],
            "debug_paths": [],
            "artifacts": {},
        }

    try:
        image_bytes = await image.read()

        scan_result = scanner.scan(
            image_bytes=image_bytes,
            question_count=int(question_count),
            exam_code=exam_code,
        )

        return {
            "status": scan_result.get("status", "error"),
            "message": scan_result.get("message", ""),
            "exam_code": exam_code,
            "detected_exam_code": scan_result.get("detected_exam_code", ""),
            "student_code": scan_result.get("student_code", ""),
            "sheet_number": scan_result.get("sheet_number", ""),
            "question_count": int(question_count),
            "answers": scan_result.get("answers", {}),
            "warnings": scan_result.get("warnings", []),
            "debug_paths": scan_result.get("debug_paths", []),
            "artifacts": scan_result.get("artifacts", {}),
        }

    except Exception as e:
        return {
            "status": "error",
            "message": str(e),
            "answers": {},
            "warnings": [],
            "debug_paths": [],
            "artifacts": {},
        }


@app.post("/api/grade-omr")
async def grade_omr(
    image: UploadFile = File(...),
    exam_id: str = Form(""),
    exam_code: str = Form(""),
    question_count: int = Form(40),
    answer_key: str = Form("{}"),
):
    """
    Endpoint chấm phiếu trả lời sinh viên.

    Trả về:
    - student_code: MSSV AI đọc được
    - detected_exam_code: mã đề AI đọc được trên phiếu
    - sheet_number: STT AI đọc được
    - answers: đáp án AI đọc được
    - warnings: cảnh báo bỏ trống, tô đôi, sai mã đề, thiếu MSSV...
    - artifacts.annotated_image_base64: ảnh full paper đã làm phẳng + vẽ box
    """

    if scanner is None:
        return {
            "status": "error",
            "message": "AI model chưa được tải.",
            "exam_id": exam_id,
            "exam_code": exam_code,
            "detected_exam_code": "",
            "student_code": "",
            "student_name": None,
            "sheet_number": "",
            "answers": {},
            "warnings": [],
            "debug_paths": [],
            "artifacts": {},
        }

    try:
        image_bytes = await image.read()

        scan_result = scanner.scan(
            image_bytes=image_bytes,
            question_count=int(question_count),
            exam_code=exam_code,
        )

        try:
            parsed_answer_key = json.loads(answer_key)
        except Exception:
            parsed_answer_key = {}

        if scan_result.get("status") != "success":
            return {
                "status": "error",
                "message": scan_result.get("message", "AI không thể đọc phiếu trả lời."),
                "exam_id": exam_id,
                "exam_code": exam_code,
                "detected_exam_code": scan_result.get("detected_exam_code", ""),
                "question_count": int(question_count),
                "student_code": scan_result.get("student_code", ""),
                "student_name": None,
                "sheet_number": scan_result.get("sheet_number", ""),
                "answer_key": parsed_answer_key,
                "answers": scan_result.get("answers", {}),
                "warnings": scan_result.get("warnings", []),
                "debug_paths": scan_result.get("debug_paths", []),
                "artifacts": scan_result.get("artifacts", {}),
            }

        warnings = scan_result.get("warnings", [])

        if not isinstance(warnings, list):
            warnings = []
        student_code = str(scan_result.get("student_code", "") or "").strip()
        detected_exam_code = str(scan_result.get("detected_exam_code", exam_code) or exam_code).strip()
        sheet_number = str(scan_result.get("sheet_number", "") or "").strip()

        if student_code == "":
            already_has_missing_student_code = any(
                isinstance(item, dict) and item.get("type") == "missing_student_code"
                for item in warnings
            )

            if not already_has_missing_student_code:
                warnings.append({
                    "type": "missing_student_code",
                    "message": "AI chưa đọc được mã sinh viên. Hệ thống sẽ tạm lưu mã UNKNOWN.",
                })

        selected_exam_code = str(exam_code or "").strip()

        if selected_exam_code and detected_exam_code and selected_exam_code != detected_exam_code:
            already_has_exam_code_mismatch = any(
                isinstance(item, dict) and item.get("type") == "exam_code_mismatch"
                for item in warnings
            )

            if not already_has_exam_code_mismatch:
                warnings.append({
                    "type": "exam_code_mismatch",
                    "selected_exam_code": selected_exam_code,
                    "detected_exam_code": detected_exam_code,
                    "message": (
                        f"Mã đề AI đọc được là {detected_exam_code}, "
                        f"khác mã đề đang chọn là {selected_exam_code}. "
                        f"Bài vẫn được chấm theo mã đề đã chọn, cần kiểm tra lại."
                    ),
                })

        return {
            "status": "success",
            "message": "Đã quét phiếu trả lời thành công.",
            "exam_id": exam_id,
            "exam_code": exam_code,
            "detected_exam_code": detected_exam_code,
            "question_count": int(question_count),
            "student_code": student_code,
            "student_name": None,
            "sheet_number": sheet_number,
            "answer_key": parsed_answer_key,
            "answers": scan_result.get("answers", {}),
            "warnings": warnings,
            "debug_paths": scan_result.get("debug_paths", []),
            "artifacts": scan_result.get("artifacts", {}),
        }

    except Exception as e:
        return {
            "status": "error",
            "message": str(e),
            "exam_id": exam_id,
            "exam_code": exam_code,
            "detected_exam_code": "",
            "question_count": int(question_count),
            "student_code": "",
            "student_name": None,
            "sheet_number": "",
            "answers": {},
            "warnings": [],
            "debug_paths": [],
            "artifacts": {},
        }