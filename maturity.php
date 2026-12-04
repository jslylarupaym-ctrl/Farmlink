<?php

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

require_role('farmer');

$u = $_SESSION['user'];

$msg = '';
$err = '';

$uploadDir = __DIR__ . '/uploads/maturity';

if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0775, true);
}

if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    ($_POST['action'] ?? '') === 'upload'
) {

    // Validate uploaded file
    if (
        empty($_FILES['photo']['tmp_name']) ||
        $_FILES['photo']['error'] !== UPLOAD_ERR_OK
    ) {

        $err = 'Please choose a Saba banana photo.';

    } else {

        $tmp = $_FILES['photo']['tmp_name'];

        // Check image information
        $info = @getimagesize($tmp);

        $allowed = [
            'image/jpeg' => 'jpg',
            'image/png'  => 'png',
            'image/webp' => 'webp'
        ];

        $mime = $info['mime'] ?? '';


        // Validate image type and size
        if (
            !$info ||
            !isset($allowed[$mime]) ||
            $_FILES['photo']['size'] > 8 * 1024 * 1024
        ) {

            $err = 'Upload a JPG, PNG, or WEBP image up to 8 MB.';

        } else {

            // Generate unique filename
            $filename = 'saba_' .
                $u['id'] . '_' .
                bin2hex(random_bytes(8)) . '.' .
                $allowed[$mime];

            $dest = $uploadDir . '/' . $filename;


            // Save uploaded image
            if (move_uploaded_file($tmp, $dest)) {

                $rel = 'uploads/maturity/' . $filename;


                // Save scan information to database
                $sql = "
                    INSERT INTO maturity_scans (
                        farmer_id,
                        image_path,
                        image_quality,
                        model_status
                    )
                    VALUES (
                        ?,
                        ?,
                        'Pending Review',
                        'Pending Model'
                    )
                ";

                $stmt = $pdo->prepare($sql);

                $stmt->execute([
                    $u['id'],
                    $rel
                ]);


                $msg = 'Photo uploaded. It is saved for image-quality review and CNN model processing. No maturity prediction is generated until the trained model is connected.';

            } else {

                $err = 'Unable to save the uploaded photo.';

            }

        }

    }

}

if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    ($_POST['action'] ?? '') === 'correct'
) {

    $id = (int) ($_POST['detection_id'] ?? 0);

    $stage = $_POST['stage'] ?? '';


    // Validate maturity stage
    $validStages = [
        'Unripe',
        'Semi-ripe',
        'Ripe'
    ];


    if (!in_array($stage, $validStages, true)) {

        $err = 'Choose a valid maturity stage.';

    } else {

        // Verify that the detection belongs to the farmer
        $sql = "
            SELECT d.id
            FROM maturity_detections d
            JOIN maturity_scans s
                ON s.id = d.scan_id
            WHERE d.id = ?
            AND s.farmer_id = ?
        ";

        $stmt = $pdo->prepare($sql);

        $stmt->execute([
            $id,
            $u['id']
        ]);


        if ($stmt->fetch()) {

            // Save farmer correction
            $sql = "
                UPDATE maturity_detections
                SET
                    farmer_corrected_stage = ?,
                    reviewed_at = NOW()
                WHERE id = ?
            ";

            $stmt = $pdo->prepare($sql);

            $stmt->execute([
                $stage,
                $id
            ]);


            $msg = 'Farmer correction saved.';

        }

    }

}

$sql = "
    SELECT
        s.*,
        d.id AS detection_id,
        d.banana_number,
        d.estimated_stage,
        d.confidence,
        d.farmer_corrected_stage

    FROM maturity_scans s

    LEFT JOIN maturity_detections d
        ON d.scan_id = s.id

    WHERE s.farmer_id = ?

    ORDER BY
        s.created_at DESC,
        d.banana_number
";

$stmt = $pdo->prepare($sql);

$stmt->execute([
    $u['id']
]);

$rows = $stmt->fetchAll();

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1">

    <title>Maturity Scan | FarmLink</title>

    <link rel="stylesheet" href="assets/style.css">

</head>

<body class="app-body">

<div class="app-layout">

    <?php include __DIR__ . '/includes/sidebar.php'; ?>


    <main class="app-main">

        <div class="page-top">

            <div>

                <span class="eyebrow">
                    IMAGE PROCESSING & AI
                </span>


                <h1>
                    Saba Banana Maturity Scan
                </h1>


                <p class="muted">
                    Upload one photo that may contain multiple Saba bananas.
                </p>

            </div>

        </div>

        <?php if ($msg): ?>

            <div class="alert success">
                <?= h($msg) ?>
            </div>

        <?php endif; ?>


        <?php if ($err): ?>

            <div class="alert error">
                <?= h($err) ?>
            </div>

        <?php endif; ?>

        <section class="panel">


            <h2>
                Upload Saba Banana Photo
            </h2>


            <p class="muted">

                Use a clear, well-lit photo.

                The proposed workflow checks image quality,
                then applies resizing, noise reduction,
                color normalization, and background segmentation
                before CNN detection and maturity classification.

            </p>


            <!-- PHOTO UPLOAD FORM -->

            <form
                method="post"
                enctype="multipart/form-data"
                class="product-form"
            >

                <input
                    type="hidden"
                    name="action"
                    value="upload"
                >


                <!-- IMAGE INPUT -->

                <label class="wide">

                    Choose image (JPG, PNG, WEBP; maximum 8 MB)

                    <input
                        type="file"
                        name="photo"
                        accept="image/jpeg,image/png,image/webp"
                        required
                    >

                </label>


                <!-- UPLOAD BUTTON -->

                <div class="wide">

                    <button
                        type="submit"
                        class="btn btn-primary"
                    >

                        Upload Photo

                    </button>

                </div>

            </form>


            <!-- IMPLEMENTATION INFORMATION -->

            <p class="note muted">

                Implementation status: photo storage and scan records
                are active. Automatic image-quality checks, preprocessing,
                multi-object CNN inference, confidence scores, and
                automatic detections require the trained model/service
                and are not simulated here.

            </p>

        </section>

        <section class="panel">


            <h2>
                My Scan History & Review
            </h2>


            <div class="table-wrap">

                <table>


                    <!-- TABLE HEADER -->

                    <thead>

                        <tr>

                            <th>Photo</th>

                            <th>Uploaded</th>

                            <th>Image Quality</th>

                            <th>Model Status</th>

                            <th>Detected Banana</th>

                            <th>Estimate</th>

                            <th>Confidence</th>

                            <th>Farmer Correction</th>

                        </tr>

                    </thead>


                    <!-- TABLE BODY -->

                    <tbody>

                        <?php foreach ($rows as $r): ?>

                            <tr>


                                <!-- PHOTO -->

                                <td>

                                    <a
                                        href="<?= h($r['image_path']) ?>"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                    >

                                        View Photo

                                    </a>

                                </td>


                                <!-- UPLOAD DATE -->

                                <td>

                                    <?= date(
                                        'M d, Y',
                                        strtotime($r['created_at'])
                                    ) ?>

                                </td>


                                <!-- IMAGE QUALITY -->

                                <td>

                                    <?= h($r['image_quality']) ?>

                                </td>


                                <!-- MODEL STATUS -->

                                <td>

                                    <?= h($r['model_status']) ?>

                                </td>


                                <!-- DETECTED BANANA -->

                                <td>

                                    <?= $r['banana_number']
                                        ? '#' . h($r['banana_number'])
                                        : 'Awaiting detection'
                                    ?>

                                </td>


                                <!-- ESTIMATED MATURITY -->

                                <td>

                                    <?= h(
                                        $r['estimated_stage'] ?? 'Awaiting CNN'
                                    ) ?>

                                </td>


                                <!-- CONFIDENCE SCORE -->

                                <td>

                                    <?= $r['confidence'] !== null
                                        ? number_format(
                                            (float) $r['confidence'],
                                            1
                                        ) . '%'
                                        : '—'
                                    ?>

                                </td>


                                <!-- FARMER CORRECTION -->

                                <td>

                                    <?php if ($r['detection_id']): ?>

                                        <form
                                            method="post"
                                            class="inline-form"
                                        >

                                            <input
                                                type="hidden"
                                                name="action"
                                                value="correct"
                                            >


                                            <input
                                                type="hidden"
                                                name="detection_id"
                                                value="<?= (int) $r['detection_id'] ?>"
                                            >


                                            <select name="stage">

                                                <option value="Unripe">
                                                    Unripe
                                                </option>

                                                <option value="Semi-ripe">
                                                    Semi-ripe
                                                </option>

                                                <option value="Ripe">
                                                    Ripe
                                                </option>

                                            </select>


                                            <button
                                                type="submit"
                                                class="btn btn-soft small-btn"
                                            >

                                                Save

                                            </button>

                                        </form>

                                    <?php else: ?>

                                        Not available yet

                                    <?php endif; ?>

                                </td>

                            </tr>

                        <?php endforeach; ?>


                        <!-- EMPTY TABLE MESSAGE -->

                        <?php if (!$rows): ?>

                            <tr>

                                <td colspan="8" class="empty">

                                    No photos uploaded yet.

                                </td>

                            </tr>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </section>


    </main>

</div>

</body>

</html>
