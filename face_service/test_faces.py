# pyright: reportOptionalSubscript=false
"""Tests for the face service. Run: %USERPROFILE%\\.venvs\\faceattend\\Scripts\\python -m unittest -v test_faces.py

Real face detection needs a real photo, so that part is checked by hand on the
Register Face page. These tests check everything around it, in a temporary folder.
"""
import tempfile
import unittest
from pathlib import Path
from unittest import mock

import cv2
import numpy as np

import app
import faces


def png(image: np.ndarray) -> bytes:
    return cv2.imencode(".png", image)[1].tobytes()


class FaceServiceTest(unittest.TestCase):
    def setUp(self):
        self.tmp = tempfile.TemporaryDirectory()
        data = Path(self.tmp.name)
        self.patches = [
            mock.patch.object(faces, "DATA_DIR", data),
            mock.patch.object(faces, "FACES_DIR", data / "faces"),
            mock.patch.object(faces, "MODEL_FILE", data / "model.yml"),
        ]
        for p in self.patches:
            p.start()
        self.client = app.app.test_client()

    def tearDown(self):
        for p in self.patches:
            p.stop()
        self.tmp.cleanup()

    def fake_faces(self, student_id: int, n: int, seed: int):
        """Write n noise images as if they were saved faces (skips detection)."""
        rng = np.random.default_rng(seed)
        folder = faces.student_dir(student_id)
        folder.mkdir(parents=True)
        for i in range(n):
            cv2.imwrite(str(folder / f"{i + 1:02d}.png"), rng.integers(0, 255, faces.FACE_SIZE, dtype=np.uint8))

    def test_not_an_image_is_refused(self):
        res = self.client.post("/faces/1", data=b"hello")
        self.assertEqual(res.status_code, 422)
        self.assertIn("not a readable image", res.json["error"])

    def test_picture_without_face_is_refused_and_not_saved(self):
        res = self.client.post("/faces/1", data=png(np.full((480, 640, 3), 200, np.uint8)))
        self.assertEqual(res.status_code, 422)
        self.assertIn("No face", res.json["error"])
        self.assertEqual(faces.image_count(1), 0)

    def test_eleventh_image_is_refused(self):
        self.fake_faces(1, faces.MAX_IMAGES, seed=1)
        res = self.client.post("/faces/1", data=png(np.zeros((10, 10, 3), np.uint8)))
        self.assertEqual(res.status_code, 422)
        self.assertIn("already has 10", res.json["error"])

    def test_saved_face_is_cropped_grey_and_numbered(self):
        image = np.full((480, 640, 3), 120, np.uint8)
        with mock.patch.object(faces, "find_faces", return_value=[(100, 50, 160, 160)]):
            res = self.client.post("/faces/7", data=png(image))
        self.assertEqual(res.json, {"box": [100, 50, 160, 160], "count": 1})
        saved = cv2.imread(str(faces.student_dir(7) / "01.png"), cv2.IMREAD_UNCHANGED)
        self.assertEqual(saved.shape, faces.FACE_SIZE)   # one channel = grey

    def test_two_faces_are_refused(self):
        with mock.patch.object(faces, "find_faces", return_value=[(0, 0, 90, 90), (200, 0, 90, 90)]):
            res = self.client.post("/faces/1", data=png(np.zeros((480, 640, 3), np.uint8)))
        self.assertIn("More than one face", res.json["error"])

    def test_train_uses_every_student_and_delete_removes_images(self):
        self.fake_faces(3, 10, seed=3)
        self.fake_faces(4, 6, seed=4)
        res = self.client.post("/train")
        self.assertEqual(res.json, {"students": {"3": 10, "4": 6}})
        self.assertTrue(faces.MODEL_FILE.is_file())

        model = cv2.face.LBPHFaceRecognizer_create()  # pyright: ignore[reportAttributeAccessIssue]
        model.read(str(faces.MODEL_FILE))
        own = cv2.imread(str(faces.student_dir(4) / "02.png"), cv2.IMREAD_GRAYSCALE)
        self.assertEqual(model.predict(own)[0], 4)   # a trained image is matched to its own student

        self.client.delete("/faces/4")
        self.assertEqual(self.client.get("/faces/4").json["count"], 0)
        self.assertEqual(self.client.post("/train").json, {"students": {"3": 10}})

    def test_train_with_no_images_removes_old_model(self):
        faces.MODEL_FILE.write_text("old")
        self.assertEqual(self.client.post("/train").json, {"students": {}})
        self.assertFalse(faces.MODEL_FILE.exists())


if __name__ == "__main__":
    unittest.main()
