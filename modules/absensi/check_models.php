<?php
// Cek keberadaan model face-api.js

$models_path = '../../assets/models';
$required_models = [
    'face_detection_model-weights_manifest.json',
    'face_landmark_68_model-weights_manifest.json',
    'face_recognition_model-weights_manifest.json',
    'face_expression_model-weights_manifest.json',
    'tiny_face_detector_model-weights_manifest.json'
];

$all_models_exist = true;
$missing_models = [];

foreach ($required_models as $model) {
    $model_path = $models_path . '/' . $model;
    if (!file_exists($model_path)) {
        $all_models_exist = false;
        $missing_models[] = $model;
    }
}

header('Content-Type: application/json');
echo json_encode([
    'success' => $all_models_exist,
    'missing_models' => $missing_models
]);