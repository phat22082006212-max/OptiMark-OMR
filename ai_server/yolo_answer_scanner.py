from pathlib import Path
from typing import Dict, Tuple, List, Optional
import time
import base64

import cv2
import numpy as np
from ultralytics import YOLO

from omr_cropper import extract_parts_form2_with_boxes_from_bytes


MODEL_PATH = Path(__file__).resolve().parent / "models" / "best.pt"
DEBUG_DIR = Path(__file__).resolve().parent / "debug"
DEBUG_DIR.mkdir(exist_ok=True)

ANSWER_OPTIONS = ["A", "B", "C", "D"]
QUESTIONS_PER_COLUMN = 20
ANSWER_CROP_START_INDEX = 3

YOLO_CONF = 0.80
YOLO_IOU = 0.45
YOLO_IMGSZ = 640

FILLED_CLASS_NAME = "bubble_filled"
EMPTY_CLASS_NAME = "bubble_empty"

# ===== Hình học lưới TUYỆT ĐỐI (đo từ ~50 ảnh thật, rất ổn định) =====
# Nhờ ảnh đã được align về template + crop refine theo đường kẻ, vị trí các hàng
# luôn nằm ở tỉ lệ cố định trong crop. Ta neo chữ số/câu theo vị trí tuyệt đối này,
# KHÔNG phụ thuộc YOLO có detect đủ hàng hay không -> tránh lỗi lệch khối (vd 113->002).
DIGIT_ROW0_RATIO = 0.1409    # tâm hàng số 0 ~ 14.09% chiều cao crop vùng số
DIGIT_STEP_RATIO = 0.0872    # bước giữa 2 hàng ~ 8.72% chiều cao crop vùng số

ANSWER_ROW0_RATIO = 0.0336   # tâm câu đầu ~ 3.36% chiều cao crop cột đáp án
ANSWER_STEP_RATIO = 0.0479   # bước giữa 2 câu ~ 4.79% chiều cao crop cột đáp án
ANSWER_COL_RATIOS = [0.353, 0.516, 0.678, 0.840]  # A B C D (chỉ dùng khi cluster cột thất bại)


class YoloAnswerScanner:
    def __init__(self):
        if not MODEL_PATH.exists():
            raise FileNotFoundError(f"Không tìm thấy model: {MODEL_PATH}")

        self.model = YOLO(str(MODEL_PATH))
        self.class_names = self.model.names

        print("✅ Đã tải YOLO model:", MODEL_PATH)
        print("✅ YOLO class names:", self.class_names)

        self.filled_class_id = self._find_class_id(FILLED_CLASS_NAME)
        self.empty_class_id = self._find_class_id(EMPTY_CLASS_NAME)

        if self.filled_class_id is None:
            raise ValueError(
                f"Không tìm thấy class '{FILLED_CLASS_NAME}' trong model. "
                f"Class hiện có: {self.class_names}"
            )

        print(f"✅ Class filled: {FILLED_CLASS_NAME} = {self.filled_class_id}")
        print(f"✅ Class empty: {EMPTY_CLASS_NAME} = {self.empty_class_id}")

    def _find_class_id(self, class_name: str):
        if isinstance(self.class_names, dict):
            for class_id, name in self.class_names.items():
                if str(name).strip() == class_name:
                    return int(class_id)

        if isinstance(self.class_names, list):
            for class_id, name in enumerate(self.class_names):
                if str(name).strip() == class_name:
                    return int(class_id)

        return None

    def _class_name(self, cls_id: int) -> str:
        if isinstance(self.class_names, dict):
            return str(self.class_names.get(cls_id, cls_id))

        if isinstance(self.class_names, list) and 0 <= cls_id < len(self.class_names):
            return str(self.class_names[cls_id])

        return str(cls_id)

    def _safe_conf(self) -> float:
        conf = float(YOLO_CONF)

        if conf > 1:
            conf = conf / 100

        return max(0.0, min(1.0, conf))

    def _encode_image_to_base64(self, image: np.ndarray) -> Optional[str]:
        if image is None:
            return None

        ok, buffer = cv2.imencode(".jpg", image)

        if not ok:
            return None

        return base64.b64encode(buffer).decode("utf-8")

    def _get_1d_clusters(self, values: List[float], threshold: float) -> List[float]:
        if not values:
            return []

        sorted_vals = sorted(values)
        clusters = []
        current_cluster = [sorted_vals[0]]

        for val in sorted_vals[1:]:
            if val - current_cluster[-1] <= threshold:
                current_cluster.append(val)
            else:
                clusters.append(float(np.mean(current_cluster)))
                current_cluster = [val]

        clusters.append(float(np.mean(current_cluster)))

        return clusters

    def _build_row_lattice(
        self,
        cys: List[float],
        crop_h: int,
        n_rows: int,
        geo_y0_ratio: float,
        geo_step_ratio: float,
        cluster_thr_ratio: float,
    ) -> Tuple[float, float]:
        """
        Dựng lưới n_rows hàng đều nhau theo VỊ TRÍ TUYỆT ĐỐI trong crop.

        Trả về (y0, step): tâm hàng thứ k = y0 + k * step.

        - step: ưu tiên đo từ dữ liệu (trung vị các khoảng cách hàng nhỏ), thiếu dữ liệu
          hoặc bất thường thì lấy theo hình học crop.
        - y0: neo hàng 0 tuyệt đối bằng cách suy ra chỉ số hàng thật của cụm trên cùng
          qua hình học -> dù thiếu vài hàng trên vẫn không lệch khối.
        """
        geo_y0 = geo_y0_ratio * crop_h
        geo_step = geo_step_ratio * crop_h

        row_clusters = sorted(
            self._get_1d_clusters(cys, threshold=max(4, crop_h * cluster_thr_ratio))
        )

        if len(row_clusters) >= max(4, n_rows // 3):
            gaps = np.diff(row_clusters)
            base = gaps[gaps < np.median(gaps) * 1.5]
            step = float(np.median(base)) if len(base) else geo_step
        else:
            step = geo_step

        # Chống bước hàng vô lý (lệch quá xa hình học) -> tin hình học.
        if step < geo_step * 0.7 or step > geo_step * 1.3:
            step = geo_step

        if row_clusters:
            anchor = row_clusters[0]
            anchor_row = int(round((anchor - geo_y0) / step))
            anchor_row = max(0, min(n_rows - 1, anchor_row))
            y0 = anchor - anchor_row * step
        else:
            y0 = geo_y0

        return y0, step

    def scan(self, image_bytes: bytes, question_count: int, exam_code: str = "") -> Dict:
        timestamp = int(time.time())
        debug_crop_path = DEBUG_DIR / f"crop_boxes_{exam_code or 'unknown'}_{timestamp}.jpg"

        paper, parts, part_boxes = extract_parts_form2_with_boxes_from_bytes(
            image_bytes,
            debug_path=str(debug_crop_path)
        )

        if paper is None or len(parts) != 8 or len(part_boxes) != 8:
            return {
                "status": "error",
                "message": "Không cắt được đủ 8 vùng phiếu. Vui lòng kiểm tra ảnh đầu vào hoặc template.",
                "answers": {},
                "warnings": [],
                "exam_code": exam_code,
                "detected_exam_code": "",
                "student_code": "",
                "sheet_number": "",
                "debug_paths": [str(debug_crop_path)],
                "artifacts": {},
            }

        annotated_img = paper.copy()

        self._draw_part_boxes(annotated_img, part_boxes)

        answers = {}
        warnings = []
        debug_paths = [str(debug_crop_path)]

        question_count = int(question_count)
        needed_columns = int(np.ceil(question_count / QUESTIONS_PER_COLUMN))

        # =====================================================
        # 1. ĐỌC MSSV / MÃ ĐỀ / STT
        # =====================================================
        student_code, student_warnings = self._scan_digit_grid(
            crop=parts[0],
            part_box=part_boxes[0],
            annotated_img=annotated_img,
            field_name="student_code",
            field_label="MSSV",
        )

        detected_exam_code, exam_code_warnings = self._scan_digit_grid(
            crop=parts[1],
            part_box=part_boxes[1],
            annotated_img=annotated_img,
            field_name="exam_code",
            field_label="Mã đề",
        )

        sheet_number, sheet_warnings = self._scan_digit_grid(
            crop=parts[2],
            part_box=part_boxes[2],
            annotated_img=annotated_img,
            field_name="sheet_number",
            field_label="STT",
        )

        warnings.extend(student_warnings)
        warnings.extend(exam_code_warnings)
        warnings.extend(sheet_warnings)

        selected_exam_code = str(exam_code or "").strip()

        if selected_exam_code and detected_exam_code and selected_exam_code != detected_exam_code:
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

        # =====================================================
        # 2. ĐỌC ĐÁP ÁN VÀ VẼ TRỰC TIẾP LÊN PAPER ĐÃ LÀM PHẲNG
        # =====================================================
        for column_index in range(needed_columns):
            crop_index = ANSWER_CROP_START_INDEX + column_index

            if crop_index >= len(parts):
                break

            crop = parts[crop_index]
            part_box = part_boxes[crop_index]
            start_question = column_index * QUESTIONS_PER_COLUMN + 1

            column_answers, column_warnings, debug_img = self._scan_answer_column(
                crop=crop,
                part_box=part_box,
                annotated_img=annotated_img,
                start_question=start_question,
                max_question=question_count,
                return_debug=True,
            )

            answers.update(column_answers)
            warnings.extend(column_warnings)

            debug_name = f"debug_{exam_code or 'unknown'}_col{column_index + 1}_{timestamp}.jpg"
            debug_path = DEBUG_DIR / debug_name
            cv2.imwrite(str(debug_path), debug_img)
            debug_paths.append(str(debug_path))

        # =====================================================
        # 3. KIỂM TRA CÂU BỎ TRỐNG
        # =====================================================
        multiple_questions = {
            int(item.get("question"))
            for item in warnings
            if item.get("type") == "multiple" and item.get("question") is not None
        }

        for question_number in range(1, question_count + 1):
            key = str(question_number)

            if question_number in multiple_questions:
                continue

            if key not in answers:
                warnings.append({
                    "type": "blank",
                    "question": question_number,
                    "message": f"Câu {question_number} chưa tô đáp án."
                })

        multiple_count = len([item for item in warnings if item.get("type") == "multiple"])
        blank_count = len([item for item in warnings if item.get("type") == "blank"])

        # =====================================================
        # 4. LƯU ẢNH ANNOTATED FULL PAPER
        # =====================================================
        annotated_name = f"annotated_{exam_code or 'unknown'}_{timestamp}.jpg"
        annotated_path = DEBUG_DIR / annotated_name
        cv2.imwrite(str(annotated_path), annotated_img)
        debug_paths.append(str(annotated_path))

        annotated_base64 = self._encode_image_to_base64(annotated_img)

        return {
            "status": "success",
            "exam_code": exam_code,
            "detected_exam_code": detected_exam_code,
            "student_code": student_code,
            "sheet_number": sheet_number,
            "question_count": question_count,
            "answers": answers,
            "warnings": warnings,
            "debug_paths": debug_paths,
            "artifacts": {
                "annotated_image_base64": annotated_base64,
                "annotated_type": "aligned_full_paper",
                "annotated_debug_path": str(annotated_path),
            },
            "message": (
                f"Đã nhận diện {len(answers)}/{question_count} câu bằng YOLO. "
                f"Tô đôi: {multiple_count}. Bỏ trống: {blank_count}. "
                f"MSSV: {student_code or 'chưa đọc được'}. "
                f"Mã đề AI: {detected_exam_code or 'chưa đọc được'}."
            ),
        }

    def _predict_boxes(self, crop: np.ndarray) -> List[Dict]:
        results = self.model.predict(
            source=crop,
            conf=self._safe_conf(),
            iou=YOLO_IOU,
            imgsz=YOLO_IMGSZ,
            verbose=False,
        )

        if not results or results[0].boxes is None:
            return []

        boxes_data = []

        for box in results[0].boxes:
            try:
                cls_id = int(box.cls[0].item())
                conf = float(box.conf[0].item())
                x1, y1, x2, y2 = box.xyxy[0].cpu().numpy().tolist()

                if x2 <= x1 or y2 <= y1:
                    continue

                boxes_data.append({
                    "cls_id": cls_id,
                    "cls_name": self._class_name(cls_id),
                    "conf": conf,
                    "x1": x1,
                    "y1": y1,
                    "x2": x2,
                    "y2": y2,
                    "cx": (x1 + x2) / 2.0,
                    "cy": (y1 + y2) / 2.0,
                })
            except Exception:
                continue

        return boxes_data

    def _scan_digit_grid(
        self,
        crop: np.ndarray,
        part_box: Dict,
        annotated_img: np.ndarray,
        field_name: str,
        field_label: str,
    ) -> Tuple[str, List[Dict]]:
        h, w = crop.shape[:2]
        warnings = []

        boxes_data = self._predict_boxes(crop)

        if not boxes_data:
            warnings.append({
                "type": f"{field_name}_blank",
                "message": f"AI chưa đọc được {field_label}.",
            })
            return "", warnings

        # Cột lấy theo cụm cx (cột số hầu như luôn đủ bubble nên cluster đáng tin).
        cxs = [b["cx"] for b in boxes_data]
        cys = [b["cy"] for b in boxes_data]

        col_centers = sorted(self._get_1d_clusters(cxs, threshold=max(6, w * 0.035)))

        if len(col_centers) < 1:
            warnings.append({
                "type": f"{field_name}_grid_error",
                "message": f"AI không xác định được lưới {field_label}.",
            })
            return "", warnings

        # Hàng đọc theo LƯỚI TUYỆT ĐỐI 10 hàng (số 0-9), neo theo hình học crop.
        # Không phụ thuộc detect đủ 10 hàng -> hết lỗi lệch khối kiểu 113 -> 002.
        row_y0, row_step = self._build_row_lattice(
            cys, h, n_rows=10,
            geo_y0_ratio=DIGIT_ROW0_RATIO, geo_step_ratio=DIGIT_STEP_RATIO,
            cluster_thr_ratio=0.02,
        )

        filled_by_col = {}

        # Chỉ lấy bubble_filled để đọc số.
        for b in boxes_data:
            is_filled = b["cls_id"] == self.filled_class_id

            nearest_col = int(np.argmin([abs(b["cx"] - x) for x in col_centers]))
            nearest_row = int(round((b["cy"] - row_y0) / row_step))

            if nearest_row < 0 or nearest_row > 9:
                continue

            global_x1 = part_box["x1"] + b["x1"]
            global_y1 = part_box["y1"] + b["y1"]
            global_x2 = part_box["x1"] + b["x2"]
            global_y2 = part_box["y1"] + b["y2"]

            digit = str(nearest_row)

            if is_filled:
                if nearest_col not in filled_by_col:
                    filled_by_col[nearest_col] = []

                filled_by_col[nearest_col].append({
                    "digit": digit,
                    "conf": b["conf"],
                    "x1": global_x1,
                    "y1": global_y1,
                    "x2": global_x2,
                    "y2": global_y2,
                })

                self._draw_debug_box(
                    annotated_img,
                    global_x1,
                    global_y1,
                    global_x2,
                    global_y2,
                    f"{field_label}:{digit} {b['conf']:.2f}",
                    (255, 0, 0),
                )
            else:
                # Empty chỉ vẽ nhẹ để không rối ảnh.
                self._draw_debug_box(
                    annotated_img,
                    global_x1,
                    global_y1,
                    global_x2,
                    global_y2,
                    "E",
                    (180, 180, 180),
                    thickness=1,
                    draw_label=False,
                )

        digits = []
        has_issue = False

        for col_idx in range(len(col_centers)):
            items = filled_by_col.get(col_idx, [])

            if len(items) == 0:
                digits.append("?")
                has_issue = True
                continue

            # Gom theo digit, tránh duplicate cùng một ô.
            best_by_digit = {}

            for item in items:
                digit = item["digit"]

                if digit not in best_by_digit or item["conf"] > best_by_digit[digit]["conf"]:
                    best_by_digit[digit] = item

            if len(best_by_digit) >= 2:
                has_issue = True
                selected_digits = sorted(best_by_digit.keys())
                digits.append("?")

                warnings.append({
                    "type": f"{field_name}_multiple",
                    "field": field_name,
                    "options": selected_digits,
                    "message": f"{field_label} có một cột tô nhiều số: {', '.join(selected_digits)}.",
                })
                continue

            best_digit = next(iter(best_by_digit.keys()))
            digits.append(best_digit)

        # GIỮ NGUYÊN vị trí từng cột: cột đọc lỗi (trống/tô đôi) là "?" đứng đúng chỗ,
        # KHÔNG xoá và dồn số lại (tránh làm MSSV/mã đề/STT bị lệch và ngắn đi).
        value = "".join(digits)

        # Nếu cả dãy chỉ toàn "?" (không đọc được số nào) thì coi như bỏ trống,
        # để phía sau xử lý theo luồng "chưa đọc được" thay vì lưu chuỗi "?????".
        if value.replace("?", "") == "":
            value = ""

        if has_issue:
            warnings.append({
                "type": f"{field_name}_warning",
                "field": field_name,
                "raw_digits": digits,
                "value": value,
                "message": f"{field_label} đọc chưa chắc chắn: {''.join(digits)}. Cần kiểm tra lại.",
            })

        self._draw_field_value(
            annotated_img,
            part_box,
            f"{field_label}: {value or '???'}",
            (255, 0, 0) if value else (0, 140, 255),
        )

        return value, warnings

    def _scan_answer_column(
        self,
        crop: np.ndarray,
        part_box: Dict,
        annotated_img: np.ndarray,
        start_question: int,
        max_question: int,
        return_debug: bool = False,
    ):
        h, w = crop.shape[:2]
        debug_img = crop.copy()

        boxes_data = self._predict_boxes(crop)

        if not boxes_data:
            return ({}, [], debug_img) if return_debug else ({}, [])

        # =====================================================
        # 1. TÌM LƯỚI ĐỘNG A/B/C/D VÀ 20 DÒNG
        # =====================================================
        cxs = [b["cx"] for b in boxes_data]
        cys = [b["cy"] for b in boxes_data]

        col_centers = self._get_1d_clusters(cxs, threshold=w * 0.08)

        if len(col_centers) == 4:
            col_centers = sorted(col_centers)
            col_source = "dynamic"
        else:
            col_centers = [w * r for r in ANSWER_COL_RATIOS]
            col_source = "fallback"

        # Hàng đọc theo LƯỚI TUYỆT ĐỐI 20 câu, neo theo hình học crop.
        # Đồng nhất với vùng số: không phụ thuộc detect đủ hàng -> không lệch câu.
        row_y0, row_step = self._build_row_lattice(
            cys, h, n_rows=QUESTIONS_PER_COLUMN,
            geo_y0_ratio=ANSWER_ROW0_RATIO, geo_step_ratio=ANSWER_STEP_RATIO,
            cluster_thr_ratio=0.012,
        )
        row_source = "lattice"

        self._draw_debug_text(
            debug_img,
            f"cols={col_source}:{len(col_centers)} rows={row_source}:{QUESTIONS_PER_COLUMN} conf={self._safe_conf():.2f}",
            x=5,
            y=16,
            color=(255, 0, 0),
        )

        if len(col_centers) >= 2:
            col_gaps = np.diff(sorted(col_centers))
            median_col_gap = float(np.median(col_gaps)) if len(col_gaps) > 0 else w * 0.16
        else:
            median_col_gap = w * 0.16

        max_col_distance = median_col_gap * 0.45

        candidates_by_question = {}

        # =====================================================
        # 2. MAP TỪ BOX YOLO SANG CÂU + ĐÁP ÁN
        # =====================================================
        for b in boxes_data:
            cls_name = b["cls_name"]

            dist_to_cols = [abs(b["cx"] - col_x) for col_x in col_centers]
            col_index = int(np.argmin(dist_to_cols))
            min_col_dist = dist_to_cols[col_index]

            if col_index < 0 or col_index >= len(ANSWER_OPTIONS):
                self._draw_local_and_global_box(
                    debug_img,
                    annotated_img,
                    part_box,
                    b,
                    "OUT-COL",
                    (120, 120, 120),
                )
                continue

            if min_col_dist > max_col_distance:
                self._draw_local_and_global_box(
                    debug_img,
                    annotated_img,
                    part_box,
                    b,
                    f"OUT-X {cls_name}",
                    (120, 120, 120),
                )
                continue

            option = ANSWER_OPTIONS[col_index]

            # Map cy -> câu theo lưới tuyệt đối; loại box lệch quá nửa bước hàng.
            row_pos = (b["cy"] - row_y0) / row_step
            row_idx = int(round(row_pos))

            if abs(row_pos - row_idx) > 0.55:
                self._draw_local_and_global_box(
                    debug_img,
                    annotated_img,
                    part_box,
                    b,
                    f"OUT-ROW {cls_name}",
                    (120, 120, 120),
                )
                continue

            if not (0 <= row_idx < QUESTIONS_PER_COLUMN):
                self._draw_local_and_global_box(
                    debug_img,
                    annotated_img,
                    part_box,
                    b,
                    f"OUT-Y {cls_name}",
                    (120, 120, 120),
                )
                continue

            question_number = start_question + row_idx

            if question_number > max_question:
                self._draw_local_and_global_box(
                    debug_img,
                    annotated_img,
                    part_box,
                    b,
                    f"OVER Q{question_number}",
                    (120, 120, 120),
                )
                continue

            if b["cls_id"] != self.filled_class_id:
                self._draw_local_and_global_box(
                    debug_img,
                    annotated_img,
                    part_box,
                    b,
                    f"E Q{question_number}-{option}",
                    (160, 160, 160),
                    thickness=1,
                    draw_global_label=False,
                )
                continue

            key = str(question_number)

            if key not in candidates_by_question:
                candidates_by_question[key] = []

            candidates_by_question[key].append({
                "question_number": question_number,
                "option": option,
                "conf": b["conf"],
                "x1": b["x1"],
                "y1": b["y1"],
                "x2": b["x2"],
                "y2": b["y2"],
            })

        # =====================================================
        # 3. XỬ LÝ TÔ ĐÔI / TRÙNG BOX / XUẤT KẾT QUẢ
        # =====================================================
        answers = {}
        warnings = []

        for key, items in candidates_by_question.items():
            best_by_option = {}

            for item in items:
                opt = item["option"]

                if opt not in best_by_option or item["conf"] > best_by_option[opt]["conf"]:
                    best_by_option[opt] = item

            unique_items = list(best_by_option.values())
            unique_options = sorted(best_by_option.keys())

            best = max(unique_items, key=lambda item: item["conf"])
            is_multiple = len(unique_options) >= 2

            if is_multiple:
                warnings.append({
                    "type": "multiple",
                    "question": best["question_number"],
                    "options": unique_options,
                    "chosen": None,
                    "message": (
                        f"Câu {best['question_number']} tô nhiều đáp án: "
                        f"{', '.join(unique_options)}. Không tự chọn đáp án, cần kiểm tra thủ công."
                    )
                })
            else:
                answers[key] = {
                    "option": best["option"],
                    "conf": best["conf"],
                }

            for item in items:
                same_box_is_best = item is best
                same_option_as_best = item["option"] == best["option"]

                if same_box_is_best:
                    label = f"Q{item['question_number']}-{item['option']} {item['conf']:.2f}"

                    if is_multiple:
                        label = f"DOUBLE {label}"

                    color = (0, 0, 255)
                else:
                    if is_multiple and not same_option_as_best:
                        label = f"DOUBLE Q{item['question_number']}-{item['option']} {item['conf']:.2f}"
                        color = (0, 180, 255)
                    else:
                        label = f"DUP Q{item['question_number']}-{item['option']} {item['conf']:.2f}"
                        color = (0, 200, 200)

                self._draw_debug_box(
                    debug_img,
                    item["x1"],
                    item["y1"],
                    item["x2"],
                    item["y2"],
                    label,
                    color,
                )

                self._draw_debug_box(
                    annotated_img,
                    part_box["x1"] + item["x1"],
                    part_box["y1"] + item["y1"],
                    part_box["x1"] + item["x2"],
                    part_box["y1"] + item["y2"],
                    label,
                    color,
                )

        final_answers = {
            question: item["option"]
            for question, item in answers.items()
        }

        if return_debug:
            return final_answers, warnings, debug_img

        return final_answers, warnings

    def _draw_part_boxes(self, image: np.ndarray, part_boxes: List[Dict]):
        for part in part_boxes:
            name = part.get("name", "")
            x1, y1, x2, y2 = part["x1"], part["y1"], part["x2"], part["y2"]

            color = (255, 0, 0) if str(name).startswith("answer") else (0, 140, 255)

            cv2.rectangle(image, (x1, y1), (x2, y2), color, 2)

            self._draw_debug_text(
                image,
                name,
                x=x1 + 3,
                y=max(18, y1 + 16),
                color=color,
            )

    def _draw_field_value(self, image: np.ndarray, part_box: Dict, text: str, color: Tuple[int, int, int]):
        x = part_box["x1"]
        y = max(20, part_box["y1"] - 8)

        self._draw_debug_text(
            image,
            text,
            x=x,
            y=y,
            color=color,
        )

    def _draw_local_and_global_box(
        self,
        local_img: np.ndarray,
        global_img: np.ndarray,
        part_box: Dict,
        box_data: Dict,
        text: str,
        color: Tuple[int, int, int],
        thickness: int = 2,
        draw_global_label: bool = True,
    ):
        self._draw_debug_box(
            local_img,
            box_data["x1"],
            box_data["y1"],
            box_data["x2"],
            box_data["y2"],
            text,
            color,
            thickness=thickness,
        )

        self._draw_debug_box(
            global_img,
            part_box["x1"] + box_data["x1"],
            part_box["y1"] + box_data["y1"],
            part_box["x1"] + box_data["x2"],
            part_box["y1"] + box_data["y2"],
            text,
            color,
            thickness=thickness,
            draw_label=draw_global_label,
        )

    def _draw_debug_text(
        self,
        image: np.ndarray,
        text: str,
        x: int = 5,
        y: int = 16,
        color: Tuple[int, int, int] = (255, 0, 0),
    ):
        font = cv2.FONT_HERSHEY_SIMPLEX
        font_scale = 0.42
        thickness = 1

        text = str(text)

        text_size, baseline = cv2.getTextSize(text, font, font_scale, thickness)
        text_w, text_h = text_size

        x = int(max(0, min(image.shape[1] - 1, x)))
        y = int(max(0, min(image.shape[0] - 1, y)))

        x2 = min(image.shape[1] - 1, x + text_w + 6)
        y1 = max(0, y - text_h - 4)
        y2 = min(image.shape[0] - 1, y + baseline + 4)

        cv2.rectangle(
            image,
            (x, y1),
            (x2, y2),
            color,
            -1,
        )

        cv2.putText(
            image,
            text,
            (x + 3, y),
            font,
            font_scale,
            (255, 255, 255),
            thickness,
            cv2.LINE_AA,
        )

    def _draw_debug_box(
        self,
        image: np.ndarray,
        x1: float,
        y1: float,
        x2: float,
        y2: float,
        text: str,
        color: Tuple[int, int, int] = (0, 0, 255),
        thickness: int = 2,
        draw_label: bool = True,
    ):
        x1, y1, x2, y2 = int(x1), int(y1), int(x2), int(y2)

        x1 = max(0, min(image.shape[1] - 1, x1))
        y1 = max(0, min(image.shape[0] - 1, y1))
        x2 = max(0, min(image.shape[1] - 1, x2))
        y2 = max(0, min(image.shape[0] - 1, y2))

        cv2.rectangle(image, (x1, y1), (x2, y2), color, thickness)

        if not draw_label:
            return

        font = cv2.FONT_HERSHEY_SIMPLEX
        font_scale = 0.42
        text_thickness = 1

        text = str(text)
        text_w, text_h = cv2.getTextSize(text, font, font_scale, text_thickness)[0]

        label_y1 = max(0, y1 - text_h - 6)
        label_y2 = min(image.shape[0] - 1, label_y1 + text_h + 7)
        label_x2 = min(image.shape[1] - 1, x1 + text_w + 6)

        cv2.rectangle(
            image,
            (x1, label_y1),
            (label_x2, label_y2),
            color,
            -1
        )

        cv2.putText(
            image,
            text,
            (x1 + 3, label_y1 + text_h + 2),
            font,
            font_scale,
            (255, 255, 255),
            text_thickness,
            cv2.LINE_AA
        )