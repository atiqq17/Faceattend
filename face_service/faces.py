"""Face detection, saving and LBPH training (thesis Figure 3.6).

Detection uses a Haar cascade and recognition uses LBPH, both from OpenCV.
Each student's face images are kept in data/faces/<student_id>/.
"""
from pathlib import Path

import cv2
import numpy as np

DATA_DIR = Path(__file__).parent / "data"
FACES_DIR = DATA_DIR / "faces"
MODEL_FILE = DATA_DIR / "model.yml"

FACE_SIZE = (200, 200)   # every saved face is resized to this, so LBPH compares like with like
MAX_IMAGES = 10          # FR06: about ten images per student

_detector = cv2.CascadeClassifier(cv2.data.haarcascades + "haarcascade_frontalface_default.xml")  # pyright: ignore[reportAttributeAccessIssue]


class FaceError(ValueError):
    """The image cannot be used: not an image, no face, or more than one face."""


def decode_image(data: bytes) -> np.ndarray:
    image = cv2.imdecode(np.frombuffer(data, np.uint8), cv2.IMREAD_COLOR)
    if image is None:
        raise FaceError("The file is not a readable image.")
    return image


def find_faces(image: np.ndarray) -> list[tuple[int, int, int, int]]:
    """Return (x, y, w, h) of each face found, biggest first."""
    gray = cv2.cvtColor(image, cv2.COLOR_BGR2GRAY)
    faces = _detector.detectMultiScale(gray, scaleFactor=1.1, minNeighbors=5, minSize=(80, 80))
    boxes = [(int(x), int(y), int(w), int(h)) for x, y, w, h in faces]
    return sorted(boxes, key=lambda b: b[2] * b[3], reverse=True)


def prepare_face(image: np.ndarray, box: tuple[int, int, int, int]) -> np.ndarray:
    """Crop the face, make it grey, resize it and even out the light."""
    x, y, w, h = box
    gray = cv2.cvtColor(image[y:y + h, x:x + w], cv2.COLOR_BGR2GRAY)
    return cv2.equalizeHist(cv2.resize(gray, FACE_SIZE))


def one_face(image: np.ndarray) -> tuple[int, int, int, int]:
    faces = find_faces(image)
    if not faces:
        raise FaceError("No face found. Face the camera in good light.")
    if len(faces) > 1:
        raise FaceError("More than one face found. Only the student should be in front of the camera.")
    return faces[0]


def student_dir(student_id: int) -> Path:
    return FACES_DIR / str(int(student_id))


def image_count(student_id: int) -> int:
    folder = student_dir(student_id)
    return len(list(folder.glob("*.png"))) if folder.is_dir() else 0


def save_face(student_id: int, data: bytes) -> dict:
    """Save one face image of a student. Returns the face box and the new image count."""
    count = image_count(student_id)
    if count >= MAX_IMAGES:
        raise FaceError(f"This student already has {MAX_IMAGES} images. Start again to retake them.")
    image = decode_image(data)
    box = one_face(image)
    folder = student_dir(student_id)
    folder.mkdir(parents=True, exist_ok=True)
    cv2.imwrite(str(folder / f"{count + 1:02d}.png"), prepare_face(image, box))
    return {"box": box, "count": count + 1}


def delete_faces(student_id: int) -> None:
    folder = student_dir(student_id)
    if folder.is_dir():
        for file in folder.glob("*.png"):
            file.unlink()
        folder.rmdir()


def train() -> dict[int, int]:
    """Train LBPH on all saved faces and write the model file.
    Returns {student_id: number of images used}. An empty dict means there was nothing to train."""
    images, labels, used = [], [], {}
    if FACES_DIR.is_dir():
        for folder in FACES_DIR.iterdir():
            if not folder.name.isdigit():
                continue
            files = sorted(folder.glob("*.png"))
            for file in files:
                images.append(cv2.imread(str(file), cv2.IMREAD_GRAYSCALE))
                labels.append(int(folder.name))
            if files:
                used[int(folder.name)] = len(files)
    if not images:
        MODEL_FILE.unlink(missing_ok=True)
        return {}
    model = cv2.face.LBPHFaceRecognizer_create()  # pyright: ignore[reportAttributeAccessIssue]  (in opencv-contrib)
    model.train(images, np.array(labels, dtype=np.int32))
    DATA_DIR.mkdir(parents=True, exist_ok=True)
    model.write(str(MODEL_FILE))
    return used
