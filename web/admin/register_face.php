<?php
// Register Student Face (FR06, thesis Figure 3.12).
// The page takes camera pictures in the browser and sends them here one at a time.
// This page passes them to the face service, which keeps only the cropped face.
require __DIR__ . '/../includes/auth.php';
require __DIR__ . '/../includes/layout.php';
require __DIR__ . '/../includes/face_service.php';

$me = require_role('admin');

const MAX_UPLOAD = 2 * 1024 * 1024;

// Camera actions: the page's JavaScript posts here and gets JSON back.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    header('Content-Type: application/json');
    $student_id = (int) ($_POST['student_id'] ?? 0);
    try {
        $st = db()->prepare('SELECT id FROM students WHERE id = ?');
        $st->execute([$student_id]);
        if (!$st->fetch()) {
            throw new RuntimeException('Choose a student first.');
        }

        switch ($_POST['action'] ?? '') {
            case 'capture':
                $file = $_FILES['image'] ?? null;
                if (!$file || $file['error'] !== UPLOAD_ERR_OK || $file['size'] > MAX_UPLOAD
                    || !in_array(mime_content_type($file['tmp_name']), ['image/jpeg', 'image/png'], true)) {
                    throw new RuntimeException('The camera picture could not be read. Try again.');
                }
                $result = face_service('POST', "/faces/$student_id", file_get_contents($file['tmp_name']));
                save_face_count($student_id, $result['count']);
                echo json_encode(['count' => $result['count'], 'box' => $result['box']]);
                break;

            case 'reset':
                face_service('DELETE', "/faces/$student_id");
                save_face_count($student_id, 0);
                echo json_encode(['count' => 0, 'message' => 'Images deleted. Take them again.']);
                break;

            case 'train':
                // The model holds every student, so it is trained again as a whole.
                $used = face_service('POST', '/train')['students'];
                $pdo = db();
                $pdo->beginTransaction();
                $pdo->exec('UPDATE face_data SET trained_at = NULL');
                $mark = $pdo->prepare('INSERT INTO face_data (student_id, image_count, trained_at) VALUES (?, ?, NOW())
                                       ON DUPLICATE KEY UPDATE image_count = VALUES(image_count), trained_at = NOW()');
                foreach ($used as $sid => $count) {
                    $mark->execute([(int) $sid, (int) $count]);
                }
                $pdo->commit();
                echo json_encode(['message' => 'Model trained with ' . count($used) . ' student(s). This student can now be recognised.']);
                break;

            default:
                throw new RuntimeException('Unknown action.');
        }
    } catch (RuntimeException $e) {
        http_response_code(422);
        echo json_encode(['error' => $e->getMessage()]);
    }
    exit;
}

// New images make the old model out of date, so trained_at is cleared until Train is pressed.
function save_face_count(int $student_id, int $count): void
{
    db()->prepare('INSERT INTO face_data (student_id, image_count, trained_at) VALUES (?, ?, NULL)
                   ON DUPLICATE KEY UPDATE image_count = VALUES(image_count), trained_at = NULL')
        ->execute([$student_id, $count]);
}

$students = db()->query('SELECT s.id, s.student_no, s.name, COALESCE(f.image_count, 0) AS images, f.trained_at
                         FROM students s LEFT JOIN face_data f ON f.student_id = s.id
                         ORDER BY s.name')->fetchAll();
$selected = (int) ($_GET['student_id'] ?? 0);

page_start('Register Student Face', $me);
?>
<h1>Register Student Face</h1>
<div class="register">
    <div class="card pad">
        <div class="camera">
            <video id="video" autoplay playsinline muted></video>
            <canvas id="overlay"></canvas>
            <p id="camera-hint" class="camera-hint">Camera view</p>
        </div>
        <div class="actions">
            <button type="button" class="btn primary" id="start">Start camera</button>
            <button type="button" class="btn outline" id="capture" disabled>Capture</button>
        </div>
        <p class="muted small">Tips: one student only, face straight at the camera, good light. Turn the head a little between pictures.</p>
    </div>

    <div class="card pad">
        <label for="student">Student</label>
        <select id="student">
            <option value="">Choose a student</option>
            <?php foreach ($students as $s): ?>
                <option value="<?= $s['id'] ?>" data-images="<?= (int) $s['images'] ?>"<?= $selected === (int) $s['id'] ? ' selected' : '' ?>>
                    <?= h($s['name'] . ' (' . $s['student_no'] . ')') ?><?= $s['trained_at'] ? ' – registered' : '' ?>
                </option>
            <?php endforeach; ?>
        </select>
        <p class="progress-label">Images captured: <span id="count">0</span> / 10</p>
        <div class="progress"><div id="bar"></div></div>
        <p id="message" class="message" role="status" aria-live="polite"></p>
        <div class="actions">
            <button type="button" class="btn green" id="train" disabled>Train model</button>
            <button type="button" class="btn outline" id="reset" disabled>Start again</button>
        </div>
    </div>
</div>

<script>
const MAX = 10;
const csrf = <?= json_encode(csrf_token()) ?>;
const $ = id => document.getElementById(id);
const video = $('video'), overlay = $('overlay'), student = $('student');
let count = 0, cameraOn = false, busy = false;

function show(text, isError) {
    $('message').textContent = text;
    $('message').className = 'message' + (isError ? ' error' : '');
}

function refresh() {
    $('count').textContent = count;
    $('bar').style.width = (count / MAX * 100) + '%';
    const chosen = student.value !== '';
    $('capture').disabled = !cameraOn || !chosen || busy || count >= MAX;
    $('train').disabled = !chosen || busy || count === 0;
    $('reset').disabled = !chosen || busy || count === 0;
}

async function send(action, image) {
    const form = new FormData();
    form.append('csrf', csrf);
    form.append('action', action);
    form.append('student_id', student.value);
    if (image) form.append('image', image, 'face.jpg');
    busy = true; refresh();
    try {
        const res = await fetch('register_face.php', { method: 'POST', body: form });
        const data = await res.json().catch(() => ({ error: 'The server did not answer. Reload the page.' }));
        if (data.error) throw new Error(data.error);
        return data;
    } finally {
        busy = false; refresh();
    }
}

function drawBox(box) {
    overlay.width = video.videoWidth; overlay.height = video.videoHeight;
    const ctx = overlay.getContext('2d');
    ctx.clearRect(0, 0, overlay.width, overlay.height);
    if (!box) return;
    ctx.strokeStyle = '#16a34a'; ctx.lineWidth = 4;
    ctx.strokeRect(...box);
    setTimeout(() => ctx.clearRect(0, 0, overlay.width, overlay.height), 1200);
}

student.addEventListener('change', () => {
    const option = student.selectedOptions[0];
    count = Number(option.dataset.images || 0);
    show(count >= MAX ? 'This student already has 10 images. Train the model, or start again to retake them.' : '');
    refresh();
});

$('start').addEventListener('click', async () => {
    try {
        video.srcObject = await navigator.mediaDevices.getUserMedia({ video: { width: 640, height: 480 } });
        cameraOn = true;
        $('camera-hint').hidden = true;
        $('start').disabled = true;
        refresh();
    } catch (e) {
        show('The camera could not start. Allow camera access, and open the site as http://localhost.', true);
    }
});

$('capture').addEventListener('click', () => {
    const canvas = document.createElement('canvas');
    canvas.width = video.videoWidth; canvas.height = video.videoHeight;
    canvas.getContext('2d').drawImage(video, 0, 0);
    canvas.toBlob(async blob => {
        try {
            const data = await send('capture', blob);
            count = data.count;
            student.selectedOptions[0].dataset.images = count;
            drawBox(data.box);
            show(count >= MAX ? 'All 10 images saved. Click Train model.' : 'Saved. Turn the head a little and capture again.');
        } catch (e) {
            drawBox(null);
            show(e.message, true);
        }
        refresh();
    }, 'image/jpeg', 0.9);
});

$('train').addEventListener('click', async () => {
    show('Training, please wait...');
    try { show((await send('train')).message); } catch (e) { show(e.message, true); }
});

$('reset').addEventListener('click', async () => {
    if (!confirm('Delete all face images of this student?')) return;
    try {
        const data = await send('reset');
        count = 0;
        student.selectedOptions[0].dataset.images = 0;
        show(data.message);
    } catch (e) { show(e.message, true); }
    refresh();
});

student.dispatchEvent(new Event('change'));
</script>
<?php page_end();
