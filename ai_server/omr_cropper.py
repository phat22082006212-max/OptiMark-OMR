from pathlib import Path
import cv2
import numpy as np


BASE_DIR = Path(__file__).resolve().parent
TEMPLATE_PATH = BASE_DIR / "templates" / "00001.jpg"


TOP_PART_NAMES = [
    "student_id",
    "exam_code",
    "sheet_number",
]

ANSWER_PART_NAMES = [
    "answer_col_1",
    "answer_col_2",
    "answer_col_3",
    "answer_col_4",
    "answer_col_5",
]

# ROI cố định của 8 vùng trong hệ toạ độ template (ảnh đã align), đo trung vị từ 112 ảnh thật.
# Mỗi giá trị là (x1, y1, x2, y2) theo TỈ LỆ chiều rộng/cao ảnh đã align (std < 0.002 -> rất ổn định).
# Nhờ align đưa mọi ảnh về đúng khung template nên có thể cắt thẳng theo ROI này,
# không phải dò lại từng vùng -> bỏ hẳn điểm gãy "Không tìm thấy khối trên / 5 cột đáp án".
PART_ROI_RATIOS = {
    "student_id":   (0.4188, 0.0996, 0.7544, 0.3173),
    "exam_code":    (0.7506, 0.0987, 0.8500, 0.3164),
    "sheet_number": (0.8644, 0.0982, 0.9319, 0.3164),
    "answer_col_1": (0.0619, 0.5624, 0.2500, 0.9743),
    "answer_col_2": (0.2263, 0.5615, 0.4250, 0.9697),
    "answer_col_3": (0.4019, 0.5613, 0.6000, 0.9699),
    "answer_col_4": (0.5766, 0.5615, 0.7756, 0.9772),
    "answer_col_5": (0.7519, 0.5615, 0.9513, 0.9878),
}


def align_image(img, template_img):
    if img is None or template_img is None:
        return None

    gray_img = cv2.cvtColor(img, cv2.COLOR_BGR2GRAY)
    gray_template = cv2.cvtColor(template_img, cv2.COLOR_BGR2GRAY)

    sift = cv2.SIFT_create()
    kp1, des1 = sift.detectAndCompute(gray_img, None)
    kp2, des2 = sift.detectAndCompute(gray_template, None)

    if des1 is None or des2 is None:
        return None

    if len(kp1) < 10 or len(kp2) < 10:
        return None

    index_params = dict(algorithm=1, trees=5)
    search_params = dict(checks=50)

    flann = cv2.FlannBasedMatcher(index_params, search_params)

    try:
        matches = flann.knnMatch(des1, des2, k=2)
    except Exception:
        return None

    good_matches = []

    for pair in matches:
        if len(pair) < 2:
            continue

        m, n = pair

        if m.distance < 0.7 * n.distance:
            good_matches.append(m)

    if len(good_matches) > 50:
        src_pts = np.float32([kp1[m.queryIdx].pt for m in good_matches]).reshape(-1, 1, 2)
        dst_pts = np.float32([kp2[m.trainIdx].pt for m in good_matches]).reshape(-1, 1, 2)

        matrix, _ = cv2.findHomography(src_pts, dst_pts, cv2.RANSAC, 5.0)

        if matrix is None:
            return None

        h, w = template_img.shape[:2]
        aligned_img = cv2.warpPerspective(img, matrix, (w, h))

        return aligned_img

    return None


def binarize_inv(image):
    gray = cv2.cvtColor(image, cv2.COLOR_BGR2GRAY)

    th = cv2.adaptiveThreshold(
        gray,
        255,
        cv2.ADAPTIVE_THRESH_MEAN_C,
        cv2.THRESH_BINARY_INV,
        31,
        15
    )

    return th


def get_line_masks(image):
    h_img, w_img = image.shape[:2]

    th = binarize_inv(image)

    horizontal_kernel = cv2.getStructuringElement(
        cv2.MORPH_RECT,
        (max(25, w_img // 55), 1)
    )

    vertical_kernel = cv2.getStructuringElement(
        cv2.MORPH_RECT,
        (1, max(25, h_img // 75))
    )

    horizontal = cv2.morphologyEx(th, cv2.MORPH_OPEN, horizontal_kernel, iterations=1)
    vertical = cv2.morphologyEx(th, cv2.MORPH_OPEN, vertical_kernel, iterations=1)

    return horizontal, vertical


def group_true_runs(mask_1d, min_len=3):
    groups = []
    start = None

    for i, v in enumerate(mask_1d):
        if v and start is None:
            start = i
        elif not v and start is not None:
            if i - start >= min_len:
                groups.append((start, i - 1))
            start = None

    if start is not None and len(mask_1d) - start >= min_len:
        groups.append((start, len(mask_1d) - 1))

    return groups


def count_line_peaks(line_img, axis=0, min_ratio=0.22):
    if axis == 0:
        projection = np.sum(line_img > 0, axis=0)
        threshold = line_img.shape[0] * min_ratio
    else:
        projection = np.sum(line_img > 0, axis=1)
        threshold = line_img.shape[1] * min_ratio

    runs = group_true_runs(projection > threshold, min_len=2)

    return len(runs)


def crop_box(image, box, pad=0):
    h_img, w_img = image.shape[:2]
    x, y, w, h = box

    x1 = max(0, int(x - pad))
    y1 = max(0, int(y - pad))
    x2 = min(w_img, int(x + w + pad))
    y2 = min(h_img, int(y + h + pad))

    return image[y1:y2, x1:x2]


def box_to_dict(name, box, index):
    x, y, w, h = box

    return {
        "index": index,
        "name": name,
        "x": int(x),
        "y": int(y),
        "w": int(w),
        "h": int(h),
        "x1": int(x),
        "y1": int(y),
        "x2": int(x + w),
        "y2": int(y + h),
    }


def refine_box_by_grid_lines(image, box, pad=3):
    h_img, w_img = image.shape[:2]
    x, y, w, h = box

    margin_x = max(10, int(w * 0.08))
    margin_y = max(10, int(h * 0.05))

    x1 = max(0, x - margin_x)
    y1 = max(0, y - margin_y)
    x2 = min(w_img, x + w + margin_x)
    y2 = min(h_img, y + h + margin_y)

    roi = image[y1:y2, x1:x2]

    horizontal, vertical = get_line_masks(roi)

    v_proj = np.sum(vertical > 0, axis=0)
    v_thr = vertical.shape[0] * 0.25
    v_runs = group_true_runs(v_proj > v_thr, min_len=2)

    h_proj = np.sum(horizontal > 0, axis=1)
    h_thr = horizontal.shape[1] * 0.25
    h_runs = group_true_runs(h_proj > h_thr, min_len=2)

    if len(v_runs) >= 2:
        left = v_runs[0][0]
        right = v_runs[-1][1]
    else:
        left = margin_x
        right = margin_x + w

    if len(h_runs) >= 2:
        top = h_runs[0][0]
        bottom = h_runs[-1][1]
    else:
        top = margin_y
        bottom = margin_y + h

    new_x = x1 + left
    new_y = y1 + top
    new_w = right - left + 1
    new_h = bottom - top + 1

    final_x = max(0, new_x - pad)
    final_y = max(0, new_y - pad)
    final_w = min(w_img - final_x, new_w + pad * 2)
    final_h = min(h_img - final_y, new_h + pad * 2)

    return final_x, final_y, final_w, final_h


def expand_box(image, box, pad_x=8, pad_y=8):
    h_img, w_img = image.shape[:2]
    x, y, w, h = box

    x1 = max(0, x - pad_x)
    y1 = max(0, y - pad_y)
    x2 = min(w_img, x + w + pad_x)
    y2 = min(h_img, y + h + pad_y)

    return x1, y1, x2 - x1, y2 - y1


def safe_refine_answer_box(image, box, pad=8):
    h_img, w_img = image.shape[:2]
    ox, oy, ow, oh = box

    refined = refine_box_by_grid_lines(image, box, pad=pad)

    rx, ry, rw, rh = refined

    too_narrow = rw < ow * 0.70 or rw < w_img * 0.06
    too_short = rh < oh * 0.80 or rh < h_img * 0.25

    center_old_x = ox + ow / 2
    center_new_x = rx + rw / 2
    shifted_too_much = abs(center_old_x - center_new_x) > ow * 0.35

    if too_narrow or too_short or shifted_too_much:
        return expand_box(image, box, pad_x=8, pad_y=8)

    return refined


def find_components_in_roi(image, roi_box, dilate_size=3, dilate_iter=1):
    h_img, w_img = image.shape[:2]

    rx, ry, rw, rh = roi_box
    rx = max(0, rx)
    ry = max(0, ry)
    rw = min(w_img - rx, rw)
    rh = min(h_img - ry, rh)

    roi = image[ry:ry + rh, rx:rx + rw]

    horizontal, vertical = get_line_masks(roi)
    lines = cv2.add(horizontal, vertical)

    kernel = cv2.getStructuringElement(cv2.MORPH_RECT, (dilate_size, dilate_size))
    connected = cv2.dilate(lines, kernel, iterations=dilate_iter)

    contours, _ = cv2.findContours(connected, cv2.RETR_EXTERNAL, cv2.CHAIN_APPROX_SIMPLE)

    items = []

    for c in contours:
        x, y, w, h = cv2.boundingRect(c)

        if w < 20 or h < 20:
            continue

        h_crop = horizontal[y:y + h, x:x + w]
        v_crop = vertical[y:y + h, x:x + w]

        hc = count_line_peaks(h_crop, axis=1, min_ratio=0.20)
        vc = count_line_peaks(v_crop, axis=0, min_ratio=0.20)

        gx = x + rx
        gy = y + ry

        items.append({
            "box": (gx, gy, w, h),
            "horizontal_count": hc,
            "vertical_count": vc,
            "area": w * h
        })

    return items


def find_top_boxes(image):
    h_img, w_img = image.shape[:2]

    roi_x = int(w_img * 0.37)
    roi_y = int(h_img * 0.10)
    roi_w = int(w_img * 0.60)
    roi_h = int(h_img * 0.25)

    items = find_components_in_roi(
        image,
        (roi_x, roi_y, roi_w, roi_h),
        dilate_size=2,
        dilate_iter=1
    )

    candidates = []

    for item in items:
        x, y, w, h = item["box"]
        hc = item["horizontal_count"]

        if hc < 7:
            continue

        if h < h_img * 0.10 or h > h_img * 0.23:
            continue

        if w < w_img * 0.035:
            continue

        if w > w_img * 0.40:
            continue

        candidates.append(item)

    candidates = sorted(candidates, key=lambda item: item["box"][0])

    if len(candidates) >= 3:
        mssv = sorted(candidates, key=lambda item: item["box"][2], reverse=True)[0]

        right_items = [
            item for item in candidates
            if item["box"][0] > mssv["box"][0] + mssv["box"][2] * 0.65
        ]

        right_items = sorted(right_items, key=lambda item: item["box"][0])

        if len(right_items) >= 2:
            return [mssv, right_items[0], right_items[1]]

        return sorted(candidates, key=lambda item: item["box"][0])[:3]

    return None


def find_answer_boxes_by_components(image):
    h_img, w_img = image.shape[:2]

    roi_x = int(w_img * 0.025)
    roi_y = int(h_img * 0.49)
    roi_w = int(w_img * 0.96)
    roi_h = int(h_img * 0.49)

    items = find_components_in_roi(
        image,
        (roi_x, roi_y, roi_w, roi_h),
        dilate_size=3,
        dilate_iter=1
    )

    candidates = []

    for item in items:
        x, y, w, h = item["box"]
        area = w * h

        if h < h_img * 0.24:
            continue

        if h > h_img * 0.55:
            continue

        if w < w_img * 0.06 or w > w_img * 0.25:
            continue

        if area < w_img * h_img * 0.015:
            continue

        candidates.append(item)

    candidates = sorted(
        candidates,
        key=lambda item: item["box"][2] * item["box"][3],
        reverse=True
    )

    candidates = candidates[:5]

    if len(candidates) < 5:
        return None

    candidates = sorted(candidates, key=lambda item: item["box"][0])

    return candidates


def find_answer_boxes_by_projection(image):
    h_img, w_img = image.shape[:2]

    roi_x = int(w_img * 0.030)
    roi_y = int(h_img * 0.505)
    roi_w = int(w_img * 0.95)
    roi_h = int(h_img * 0.47)

    roi = image[roi_y:roi_y + roi_h, roi_x:roi_x + roi_w]

    horizontal, vertical = get_line_masks(roi)
    lines = cv2.add(horizontal, vertical)

    col_proj = np.sum(lines > 0, axis=0)
    threshold = max(10, int(lines.shape[0] * 0.055))

    mask = col_proj > threshold
    mask_uint = mask.astype(np.uint8) * 255

    close_kernel = cv2.getStructuringElement(cv2.MORPH_RECT, (35, 1))
    mask_uint = cv2.morphologyEx(mask_uint.reshape(1, -1), cv2.MORPH_CLOSE, close_kernel)

    mask = mask_uint.flatten() > 0

    runs = group_true_runs(mask, min_len=35)

    good_runs = []

    for a, b in runs:
        width = b - a + 1

        if w_img * 0.055 < width < w_img * 0.25:
            good_runs.append((a, b))

    if len(good_runs) < 5:
        return None

    good_runs = sorted(good_runs, key=lambda t: t[0])[:5]

    items = []

    for a, b in good_runs:
        sub = lines[:, a:b + 1]

        row_proj = np.sum(sub > 0, axis=1)
        row_thr = max(8, int(sub.shape[1] * 0.15))

        row_runs = group_true_runs(row_proj > row_thr, min_len=2)

        if len(row_runs) >= 2:
            top = row_runs[0][0]
            bottom = row_runs[-1][1]
        else:
            top = 0
            bottom = roi_h - 1

        x = roi_x + a
        y = roi_y + top
        w = b - a + 1
        h = bottom - top + 1

        items.append({
            "box": (x, y, w, h),
            "horizontal_count": 21,
            "vertical_count": 6,
            "area": w * h
        })

    return items


def find_answer_boxes_by_layout_fallback(image):
    h_img, w_img = image.shape[:2]

    y1 = int(h_img * 0.535)
    y2 = int(h_img * 0.955)

    x_positions = [
        (0.060, 0.275),
        (0.255, 0.465),
        (0.450, 0.660),
        (0.645, 0.855),
        (0.835, 0.975)
    ]

    fallback_items = []

    for x1_ratio, x2_ratio in x_positions:
        x1 = int(w_img * x1_ratio)
        x2 = int(w_img * x2_ratio)

        box = (x1, y1, x2 - x1, y2 - y1)

        fallback_items.append({
            "box": box,
            "horizontal_count": 21,
            "vertical_count": 6,
            "area": (x2 - x1) * (y2 - y1)
        })

    return fallback_items


def find_answer_boxes(image):
    boxes = find_answer_boxes_by_components(image)

    if boxes is not None:
        return boxes

    boxes = find_answer_boxes_by_projection(image)

    if boxes is not None:
        return boxes

    return find_answer_boxes_by_layout_fallback(image)


def save_debug_boxes(image, items, out_path):
    debug = image.copy()

    for i, item in enumerate(items, start=1):
        x, y, w, h = item["box"]
        hc = item.get("horizontal_count", 0)
        vc = item.get("vertical_count", 0)
        name = item.get("name", str(i))

        cv2.rectangle(debug, (x, y), (x + w, y + h), (0, 0, 255), 3)
        cv2.putText(
            debug,
            f"{i} {name} H{hc} V{vc}",
            (x + 5, y + 30),
            cv2.FONT_HERSHEY_SIMPLEX,
            0.55,
            (0, 0, 255),
            2
        )

    cv2.imwrite(out_path, debug)


def safe_refine_top_box(image, box, pad=2):
    """Refine vùng số theo đường kẻ, nhưng nếu kết quả lệch/méo bất thường thì giữ ROI gốc."""
    ox, oy, ow, oh = box

    rx, ry, rw, rh = refine_box_by_grid_lines(image, box, pad=pad)

    too_small = rw < ow * 0.75 or rh < oh * 0.75
    too_big = rw > ow * 1.30 or rh > oh * 1.30
    shifted = (abs((ox + ow / 2) - (rx + rw / 2)) > ow * 0.25
               or abs((oy + oh / 2) - (ry + rh / 2)) > oh * 0.25)

    if too_small or too_big or shifted:
        return box

    return (rx, ry, rw, rh)


def parts_from_fixed_roi(image):
    """
    Cắt 8 vùng theo ROI template cố định (ảnh đã align), rồi refine nhẹ có bảo vệ.

    Không dò lại bằng line-component nên không có điểm gãy trả None.
    """
    h_img, w_img = image.shape[:2]
    top_names = set(TOP_PART_NAMES)

    items = []

    for name, (x1r, y1r, x2r, y2r) in PART_ROI_RATIOS.items():
        x = int(round(x1r * w_img))
        y = int(round(y1r * h_img))
        w = int(round((x2r - x1r) * w_img))
        h = int(round((y2r - y1r) * h_img))
        base_box = (x, y, w, h)

        if name in top_names:
            box = safe_refine_top_box(image, base_box, pad=2)
        else:
            box = safe_refine_answer_box(image, base_box, pad=8)

        items.append({"box": box, "name": name})

    return items


def _extract_parts_form2_core(image, template_img=None, debug_path=None):
    if image is None:
        return None, [], []

    if template_img is None:
        if not TEMPLATE_PATH.exists():
            print(f"Không tìm thấy template: {TEMPLATE_PATH}")
            return None, [], []

        template_img = cv2.imread(str(TEMPLATE_PATH))

    if template_img is None:
        print("Lỗi đọc file template.")
        return None, [], []

    paper = align_image(image, template_img)

    if paper is None:
        print("Căn chỉnh thất bại.")
        return None, [], []

    # Ảnh đã align về đúng khung template -> cắt trực tiếp 8 vùng theo ROI cố định.
    # (Không còn dò lại bằng find_top_boxes/find_answer_boxes nên không có điểm gãy trả None.)
    final_items = parts_from_fixed_roi(paper)

    if debug_path is not None:
        save_debug_boxes(paper, final_items, debug_path)

    crops = []
    part_boxes = []

    for index, item in enumerate(final_items):
        crops.append(crop_box(paper, item["box"], pad=0))
        part_boxes.append(box_to_dict(item["name"], item["box"], index))

    return paper, crops, part_boxes


def extract_parts_form2_with_boxes_from_image(image, template_img=None, debug_path=None):
    """
    Hàm mới dùng cho YOLO scanner.

    Return:
        paper: ảnh đã align/làm phẳng theo template
        crops: danh sách crop parts[0..7]
        part_boxes: tọa độ từng crop trên paper

    part_boxes thứ tự:
        0 = student_id
        1 = exam_code
        2 = sheet_number
        3 = answer_col_1
        4 = answer_col_2
        5 = answer_col_3
        6 = answer_col_4
        7 = answer_col_5
    """
    return _extract_parts_form2_core(
        image=image,
        template_img=template_img,
        debug_path=debug_path
    )


def extract_parts_form2_with_boxes_from_bytes(image_bytes, debug_path=None):
    np_arr = np.frombuffer(image_bytes, np.uint8)
    image = cv2.imdecode(np_arr, cv2.IMREAD_COLOR)

    return extract_parts_form2_with_boxes_from_image(
        image=image,
        template_img=None,
        debug_path=debug_path
    )


def extract_parts_form2_from_image(image, template_img=None, debug_path=None):
    """
    Hàm cũ giữ lại để không làm hư code đang chạy.
    Chỉ trả:
        paper, crops
    """
    paper, crops, _ = _extract_parts_form2_core(
        image=image,
        template_img=template_img,
        debug_path=debug_path
    )

    return paper, crops


def extract_parts_form2_from_bytes(image_bytes, debug_path=None):
    """
    Hàm cũ giữ lại để không làm hư code đang chạy.
    Chỉ trả:
        paper, crops
    """
    paper, crops, _ = extract_parts_form2_with_boxes_from_bytes(
        image_bytes=image_bytes,
        debug_path=debug_path
    )

    return paper, crops