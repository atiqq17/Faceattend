"""FaceAttend face service (thesis Figure 3.2).

Only the PHP application calls this service. It listens on 127.0.0.1, so other
computers cannot reach it. The PHP pages check the login and the role first.

Run: start.bat   (Python environment: %USERPROFILE%\\.venvs\\faceattend)
"""
from flask import Flask, jsonify, request

import faces

app = Flask(__name__)
app.config["MAX_CONTENT_LENGTH"] = 4 * 1024 * 1024   # one camera image is far smaller than this


@app.errorhandler(faces.FaceError)
def face_error(error):
    return jsonify(error=str(error)), 422


@app.get("/health")
def health():
    return jsonify(ok=True, model=faces.MODEL_FILE.is_file())


@app.get("/faces/<int:student_id>")
def count(student_id):
    return jsonify(count=faces.image_count(student_id), max=faces.MAX_IMAGES)


@app.post("/faces/<int:student_id>")
def capture(student_id):
    """Body: one JPEG or PNG image from the camera."""
    result = faces.save_face(student_id, request.get_data())
    return jsonify(result)


@app.delete("/faces/<int:student_id>")
def delete(student_id):
    faces.delete_faces(student_id)
    return jsonify(count=0)


@app.post("/train")
def train():
    used = faces.train()
    return jsonify(students={str(k): v for k, v in used.items()})


if __name__ == "__main__":
    # shortcut: Flask's own server, fine for one laptop; use waitress if many lecturers share one server
    app.run(host="127.0.0.1", port=5000)
