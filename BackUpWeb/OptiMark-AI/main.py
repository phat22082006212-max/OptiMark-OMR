import os
import numpy as np
from fastapi import FastAPI, UploadFile, File, Form
from ultralytics import YOLO
from omr_processor import process_omr_image

app = FastAPI()

MODEL_PATH = 'models/best.pt'

if os.path.exists(MODEL_PATH):
    print(f"✅ Đã tải thành công bộ não AI tại: {MODEL_PATH}")
    global_model = YOLO(MODEL_PATH)
else:
    print(f"❌ LỖI NGHIÊM TRỌNG: Không tìm thấy file model tại {MODEL_PATH}")
    global_model = None

@app.post("/api/grade-omr")
async def grade_omr_api(
    image: UploadFile = File(...),
    answer_key: str = Form("{}")
):
    try:
        contents = await image.read()
        image_bytes = np.frombuffer(contents, np.uint8)

        ket_qua = process_omr_image(image_bytes, global_model, answer_key)
        return ket_qua

    except Exception as e:
        return {"status": "error", "message": str(e)}

@app.get("/")
def read_root():
    return {"status": "Server AI đang hoạt động!"}