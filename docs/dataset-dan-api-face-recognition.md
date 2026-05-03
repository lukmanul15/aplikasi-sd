# Proses Dataset dan Library/API Face Recognition

## A. OVERVIEW TEKNOLOGI YANG DIGUNAKAN

### 1. Library dan Framework Utama

#### **Face-API.js (JavaScript)**
- **Version**: v0.22.2+
- **Deskripsi**: Library JavaScript untuk face detection dan recognition
- **Repository**: https://github.com/justadudewhohacks/face-api.js
- **License**: MIT

#### **Model AI yang Digunakan**
```javascript
// Model yang dimuat oleh face-api.js
1. TinyFaceDetector Model (lightweight)
2. FaceLandmark68Net Model (landmark detection)
3. FaceRecognitionNet Model (face encoding)
4. FaceExpressionNet Model (emotion detection)
```

#### **Web APIs**
```javascript
// Browser APIs yang digunakan
1. MediaDevices.getUserMedia() - Camera access
2. Canvas API - Image processing
3. File API - Image upload handling
4. Fetch API - Server communication
```

---

## B. PROSES DATASET CREATION

### 1. Struktur Dataset

#### **File Structure**
```
uploads/faces/
├── {NIS_SISWA}/
│   ├── {NIS}_1.jpg
│   ├── {NIS}_2.jpg
│   ├── {NIS}_3.jpg
│   ├── {NIS}_4.jpg
│   └── {NIS}_5.jpg
├── S001/
│   ├── S001_1.jpg
│   ├── S001_2.jpg
│   └── S001_3.jpg
└── S002/
    ├── S002_1.jpg
    ├── S002_2.jpg
    └── S002_3.jpg
```

#### **Database Schema**
```sql
-- Tabel untuk menyimpan foto wajah
CREATE TABLE face_photos (
    id INT PRIMARY KEY AUTO_INCREMENT,
    siswa_id INT NOT NULL,
    file_path VARCHAR(255) NOT NULL,
    uploaded_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (siswa_id) REFERENCES siswa(id),
    FOREIGN KEY (uploaded_by) REFERENCES users(id)
);

-- Tabel untuk menyimpan deskriptor wajah
CREATE TABLE face_descriptors (
    id INT PRIMARY KEY AUTO_INCREMENT,
    siswa_id INT NOT NULL,
    descriptor TEXT NOT NULL,
    confidence_score DECIMAL(5,2),
    created_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabel untuk status training model
CREATE TABLE face_model_training (
    id INT PRIMARY KEY AUTO_INCREMENT,
    kelas VARCHAR(10) NOT NULL UNIQUE,
    status ENUM('processing','completed','failed') DEFAULT 'processing',
    created_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL ON UPDATE CURRENT_TIMESTAMP
);
```

### 2. Proses Input Dataset

#### **2.1 Upload Foto Manual**
```php
// Process: face_dataset.php
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['submit_foto'])) {
    $siswa_id = $_POST['siswa_id'];
    $file = $_FILES['foto'];
    
    // Validasi file
    $allowed_types = ['image/jpeg', 'image/png', 'image/jpg'];
    if (!in_array($file['type'], $allowed_types)) {
        throw new Exception("Tipe file tidak didukung");
    }
    
    // Generate path
    $upload_dir = "../../uploads/faces/{$siswa['nis']}/";
    $filename = $siswa['nis'] . "_" . $next_number . ".jpg";
    
    // Save file dan database
    move_uploaded_file($file['tmp_name'], $target_file);
    
    // Insert ke database
    $stmt = $pdo->prepare("
        INSERT INTO face_photos (siswa_id, file_path, uploaded_by, created_at)
        VALUES (?, ?, ?, NOW())
    ");
    $stmt->execute([$siswa_id, $file_path, $user_id]);
}
```

#### **2.2 Capture via Webcam**
```javascript
// Process: Camera capture dengan Canvas
function captureImage() {
    const video = document.getElementById('video');
    const canvas = document.createElement('canvas');
    const ctx = canvas.getContext('2d');
    
    // Set canvas dimensions
    canvas.width = video.videoWidth;
    canvas.height = video.videoHeight;
    
    // Draw video frame to canvas
    ctx.drawImage(video, 0, 0);
    
    // Convert to base64
    return canvas.toDataURL('image/jpeg');
}

// Send to server
async function saveCapture(siswa_id, imageData) {
    const response = await fetch('face_dataset.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `webcam_capture=1&siswa_id=${siswa_id}&image_data=${imageData}`
    });
    return await response.json();
}
```

#### **2.3 Batch Processing**
```php
// Process multiple photos untuk training
function processBatchPhotos($kelas) {
    global $pdo;
    
    // Get semua siswa dengan foto >= 3
    $stmt = $pdo->prepare("
        SELECT s.id, s.nis, s.nama, COUNT(fp.id) as foto_count
        FROM siswa s
        LEFT JOIN face_photos fp ON s.id = fp.siswa_id
        WHERE s.kelas = ? AND s.status = 'aktif'
        GROUP BY s.id
        HAVING foto_count >= 3
    ");
    $stmt->execute([$kelas]);
    
    return $stmt->fetchAll();
}
```

---

## C. FACE ENCODING PROCESS

### 1. JavaScript Face Encoding

#### **Load Models**
```javascript
async function loadFaceRecognitionModels() {
    const modelsPath = '/assets/models';
    
    await Promise.all([
        // Tiny Face Detector - untuk deteksi wajah cepat
        faceapi.nets.tinyFaceDetector.loadFromUri(modelsPath),
        
        // Face Landmark 68 - untuk mendeteksi titik-titik wajah
        faceapi.nets.faceLandmark68Net.loadFromUri(modelsPath),
        
        // Face Recognition - untuk encoding wajah menjadi descriptor
        faceapi.nets.faceRecognitionNet.loadFromUri(modelsPath),
        
        // Face Expression - untuk deteksi emosi
        faceapi.nets.faceExpressionNet.loadFromUri(modelsPath)
    ]);
    
    console.log('All models loaded successfully');
}
```

#### **Generate Face Descriptors**
```javascript
async function generateFaceDescriptor(imageElement) {
    // Deteksi wajah dengan landmark dan descriptor
    const detection = await faceapi
        .detectSingleFace(imageElement, new faceapi.TinyFaceDetectorOptions())
        .withFaceLandmarks()
        .withFaceDescriptor();
    
    if (!detection) {
        throw new Error('No face detected in image');
    }
    
    // Return face descriptor (128-dimensional vector)
    return detection.descriptor;
}

// Process multiple images untuk satu siswa
async function generateStudentFaceDescriptors(siswa_id, imagePaths) {
    const descriptors = [];
    
    for (const imagePath of imagePaths) {
        try {
            // Load image
            const img = await faceapi.fetchImage(imagePath);
            
            // Generate descriptor
            const descriptor = await generateFaceDescriptor(img);
            
            if (descriptor) {
                descriptors.push(Array.from(descriptor));
            }
        } catch (error) {
            console.error(`Error processing ${imagePath}:`, error);
        }
    }
    
    return descriptors;
}
```

#### **Create Labeled Face Descriptors**
```javascript
async function createLabeledFaceDescriptors(studentsData) {
    const labeledDescriptors = [];
    
    for (const student of studentsData) {
        const descriptors = [];
        
        // Process setiap foto siswa
        for (const imagePath of student.images) {
            const img = await faceapi.fetchImage(imagePath);
            const detection = await faceapi
                .detectSingleFace(img, new faceapi.TinyFaceDetectorOptions())
                .withFaceLandmarks()
                .withFaceDescriptor();
            
            if (detection) {
                descriptors.push(detection.descriptor);
            }
        }
        
        if (descriptors.length > 0) {
            // Create labeled descriptor dengan ID siswa sebagai label
            labeledDescriptors.push(
                new faceapi.LabeledFaceDescriptors(
                    student.id.toString(), 
                    descriptors
                )
            );
        }
    }
    
    return labeledDescriptors;
}
```

### 2. Database Storage untuk Descriptors

#### **Save Face Descriptors**
```php
// Save descriptor ke database
function saveFaceDescriptor($siswa_id, $descriptor, $confidence, $user_id) {
    global $pdo;
    
    // Convert array descriptor ke JSON string
    $descriptor_json = json_encode($descriptor);
    
    $stmt = $pdo->prepare("
        INSERT INTO face_descriptors (siswa_id, descriptor, confidence_score, created_by, created_at)
        VALUES (?, ?, ?, ?, NOW())
    ");
    
    return $stmt->execute([$siswa_id, $descriptor_json, $confidence, $user_id]);
}

// Load descriptors dari database
function loadFaceDescriptors($kelas) {
    global $pdo;
    
    $stmt = $pdo->prepare("
        SELECT s.id, s.nis, s.nama, fd.descriptor, fd.confidence_score
        FROM siswa s
        JOIN face_descriptors fd ON s.id = fd.siswa_id
        WHERE s.kelas = ? AND s.status = 'aktif'
        ORDER BY s.nama, fd.created_at DESC
    ");
    $stmt->execute([$kelas]);
    
    $results = $stmt->fetchAll();
    $grouped_data = [];
    
    foreach ($results as $row) {
        $siswa_id = $row['id'];
        if (!isset($grouped_data[$siswa_id])) {
            $grouped_data[$siswa_id] = [
                'id' => $row['id'],
                'nis' => $row['nis'],
                'nama' => $row['nama'],
                'descriptors' => []
            ];
        }
        
        // Parse JSON descriptor back to array
        $descriptor = json_decode($row['descriptor'], true);
        $grouped_data[$siswa_id]['descriptors'][] = $descriptor;
    }
    
    return array_values($grouped_data);
}
```

---

## D. FACE RECOGNITION PROCESS

### 1. Initialize Face Matcher

#### **Create Face Matcher**
```javascript
class FaceRecognitionSystem {
    constructor(options = {}) {
        this.faceMatcher = null;
        this.labeledDescriptors = [];
        this.confidenceThreshold = options.threshold || 0.6;
    }
    
    async loadStudentData(kelas) {
        try {
            // Fetch data dari server
            const response = await fetch(`modules/absensi/get_face_data.php?kelas=${kelas}`);
            const data = await response.json();
            
            if (!data.success) {
                throw new Error(data.error);
            }
            
            // Create labeled descriptors
            this.labeledDescriptors = await this.createLabeledDescriptors(data.data);
            
            // Initialize face matcher
            if (this.labeledDescriptors.length > 0) {
                this.faceMatcher = new faceapi.FaceMatcher(
                    this.labeledDescriptors, 
                    this.confidenceThreshold
                );
                return true;
            }
            
            return false;
        } catch (error) {
            console.error('Error loading student data:', error);
            return false;
        }
    }
    
    async createLabeledDescriptors(studentsData) {
        const labeled = [];
        
        for (const student of studentsData) {
            const descriptors = [];
            
            for (const imagePath of student.images) {
                const img = await faceapi.fetchImage(imagePath);
                const detection = await faceapi
                    .detectSingleFace(img, new faceapi.TinyFaceDetectorOptions())
                    .withFaceLandmarks()
                    .withFaceDescriptor();
                
                if (detection) {
                    descriptors.push(detection.descriptor);
                }
            }
            
            if (descriptors.length > 0) {
                labeled.push(
                    new faceapi.LabeledFaceDescriptors(student.id, descriptors)
                );
            }
        }
        
        return labeled;
    }
}
```

### 2. Real-time Recognition

#### **Continuous Face Detection**
```javascript
class RealtimeFaceRecognition extends FaceRecognitionSystem {
    startRealtimeRecognition(videoElement, canvasElement) {
        const displaySize = {
            width: videoElement.videoWidth,
            height: videoElement.videoHeight
        };
        
        // Match canvas size to video
        faceapi.matchDimensions(canvasElement, displaySize);
        
        // Start detection interval
        this.detectionInterval = setInterval(async () => {
            if (!this.faceMatcher) return;
            
            try {
                // Detect all faces in video
                const detections = await faceapi
                    .detectAllFaces(videoElement, new faceapi.TinyFaceDetectorOptions())
                    .withFaceLandmarks()
                    .withFaceDescriptors();
                
                // Clear canvas
                const ctx = canvasElement.getContext('2d');
                ctx.clearRect(0, 0, canvasElement.width, canvasElement.height);
                
                // Process each detection
                detections.forEach(detection => {
                    // Find best match
                    const bestMatch = this.faceMatcher.findBestMatch(detection.descriptor);
                    
                    // Draw bounding box
                    const box = detection.detection.box;
                    ctx.strokeStyle = bestMatch.label !== 'unknown' ? '#00ff00' : '#ff0000';
                    ctx.lineWidth = 2;
                    ctx.strokeRect(box.x, box.y, box.width, box.height);
                    
                    // Draw label
                    if (bestMatch.label !== 'unknown') {
                        const confidence = Math.round((1 - bestMatch.distance) * 100);
                        const label = `ID: ${bestMatch.label} (${confidence}%)`;
                        
                        ctx.fillStyle = '#00ff00';
                        ctx.font = '16px Arial';
                        ctx.fillText(label, box.x, box.y - 10);
                    }
                });
                
            } catch (error) {
                console.error('Detection error:', error);
            }
        }, 100); // 10 FPS
    }
    
    async recognizeFace(videoElement) {
        if (!this.faceMatcher) {
            throw new Error('Face matcher not initialized');
        }
        
        // Detect single face
        const detection = await faceapi
            .detectSingleFace(videoElement, new faceapi.TinyFaceDetectorOptions())
            .withFaceLandmarks()
            .withFaceDescriptor();
        
        if (!detection) {
            throw new Error('No face detected');
        }
        
        // Find best match
        const bestMatch = this.faceMatcher.findBestMatch(detection.descriptor);
        
        if (bestMatch.label === 'unknown') {
            throw new Error('Face not recognized');
        }
        
        const confidence = Math.round((1 - bestMatch.distance) * 100);
        
        return {
            siswa_id: bestMatch.label,
            confidence: confidence,
            distance: bestMatch.distance
        };
    }
}
```

---

## E. API ENDPOINTS

### 1. Dataset Management APIs

#### **GET Face Data**
```php
// modules/absensi/get_face_data.php
<?php
// Response format untuk JavaScript
function getFaceData($kelas) {
    global $pdo;
    
    $stmt = $pdo->prepare("
        SELECT s.id, s.nis, s.nama 
        FROM siswa s 
        WHERE s.kelas = ? AND s.status = 'aktif'
        ORDER BY s.nama
    ");
    $stmt->execute([$kelas]);
    $siswa_list = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $face_data = [];
    
    foreach ($siswa_list as $siswa) {
        // Get foto-foto siswa
        $stmt = $pdo->prepare("
            SELECT fp.file_path
            FROM face_photos fp
            WHERE fp.siswa_id = ?
            ORDER BY fp.created_at DESC
            LIMIT 5
        ");
        $stmt->execute([$siswa['id']]);
        $faces = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        if (!empty($faces)) {
            // Convert path ke URL
            $face_urls = array_map(function($path) {
                return str_replace('../../', '/', $path);
            }, $faces);
            
            $face_data[] = [
                'id' => $siswa['id'],
                'nis' => $siswa['nis'],
                'nama' => $siswa['nama'],
                'images' => $face_urls
            ];
        }
    }
    
    return [
        'success' => true,
        'data' => $face_data
    ];
}
?>
```

#### **POST Save Face Descriptor**
```php
// modules/absensi/save_face_descriptor.php
<?php
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $siswa_id = $_POST['siswa_id'];
    $descriptor = $_POST['descriptor']; // JSON array
    $confidence = $_POST['confidence'];
    
    // Validate descriptor
    $descriptor_array = json_decode($descriptor, true);
    if (!is_array($descriptor_array) || count($descriptor_array) !== 128) {
        throw new Exception('Invalid face descriptor format');
    }
    
    // Save to database
    $stmt = $pdo->prepare("
        INSERT INTO face_descriptors (siswa_id, descriptor, confidence_score, created_by, created_at)
        VALUES (?, ?, ?, ?, NOW())
    ");
    
    $result = $stmt->execute([$siswa_id, $descriptor, $confidence, $_SESSION['user_id']]);
    
    echo json_encode([
        'success' => $result,
        'message' => 'Face descriptor saved successfully'
    ]);
}
?>
```

#### **POST Train Model**
```php
// modules/absensi/train_model.php
<?php
function trainFaceModel($kelas) {
    global $pdo;
    
    // Update training status
    $stmt = $pdo->prepare("
        INSERT INTO face_model_training (kelas, status, created_by, created_at)
        VALUES (?, 'processing', ?, NOW())
        ON DUPLICATE KEY UPDATE status = 'processing', updated_at = NOW()
    ");
    $stmt->execute([$kelas, $_SESSION['user_id']]);
    
    // Get students with enough photos
    $stmt = $pdo->prepare("
        SELECT s.id, s.nis, s.nama, COUNT(fp.id) as foto_count
        FROM siswa s
        LEFT JOIN face_photos fp ON s.id = fp.siswa_id
        WHERE s.kelas = ? AND s.status = 'aktif'
        GROUP BY s.id
        HAVING foto_count >= 3
    ");
    $stmt->execute([$kelas]);
    $students = $stmt->fetchAll();
    
    if (count($students) < 1) {
        throw new Exception('Insufficient training data');
    }
    
    // Process each student's photos (this would call Python script in real implementation)
    foreach ($students as $student) {
        // Get photo paths
        $stmt = $pdo->prepare("
            SELECT file_path FROM face_photos 
            WHERE siswa_id = ? 
            ORDER BY created_at DESC 
            LIMIT 5
        ");
        $stmt->execute([$student['id']]);
        $photos = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        // Generate descriptors (simplified - in real app this calls Python)
        $descriptors = generateFaceDescriptors($photos);
        
        // Save descriptors
        foreach ($descriptors as $descriptor) {
            saveFaceDescriptor($student['id'], $descriptor, 0.95, $_SESSION['user_id']);
        }
    }
    
    // Update training status to completed
    $stmt = $pdo->prepare("
        UPDATE face_model_training
        SET status = 'completed', updated_at = NOW()
        WHERE kelas = ?
    ");
    $stmt->execute([$kelas]);
    
    return [
        'success' => true,
        'message' => 'Model training completed',
        'students_trained' => count($students)
    ];
}
?>
```

---

## F. INTEGRASI DENGAN PYTHON (OPSIONAL)

### 1. Python Script untuk Advanced Processing

#### **Face Encoding dengan Python**
```python
# modules/absensi/python/face_encoder.py
import face_recognition
import numpy as np
import json
import sys
import os

def encode_faces_from_directory(student_id, image_directory):
    """
    Encode semua wajah dalam direktori untuk satu siswa
    """
    encodings = []
    
    # Get semua file gambar
    image_files = [f for f in os.listdir(image_directory) 
                   if f.lower().endswith(('.jpg', '.jpeg', '.png'))]
    
    for image_file in image_files:
        image_path = os.path.join(image_directory, image_file)
        
        try:
            # Load image
            image = face_recognition.load_image_file(image_path)
            
            # Get face encodings
            face_encodings = face_recognition.face_encodings(image)
            
            if len(face_encodings) > 0:
                # Ambil encoding pertama (asumsi 1 wajah per foto)
                encoding = face_encodings[0]
                encodings.append(encoding.tolist())
                
        except Exception as e:
            print(f"Error processing {image_file}: {str(e)}")
    
    return {
        'student_id': student_id,
        'encodings': encodings,
        'total_faces': len(encodings)
    }

def batch_encode_students(base_directory):
    """
    Batch encoding untuk semua siswa
    """
    results = []
    
    for student_dir in os.listdir(base_directory):
        student_path = os.path.join(base_directory, student_dir)
        
        if os.path.isdir(student_path):
            result = encode_faces_from_directory(student_dir, student_path)
            if result['total_faces'] > 0:
                results.append(result)
    
    return results

if __name__ == "__main__":
    if len(sys.argv) < 2:
        print("Usage: python face_encoder.py <base_directory>")
        sys.exit(1)
    
    base_dir = sys.argv[1]
    results = batch_encode_students(base_dir)
    
    # Output JSON untuk PHP
    print(json.dumps(results))
```

#### **PHP Integration dengan Python**
```php
// modules/absensi/python_face_recognition.php
function runPythonFaceEncoding($base_directory) {
    $python_script = __DIR__ . '/python/face_encoder.py';
    $command = "python $python_script " . escapeshellarg($base_directory);
    
    // Execute Python script
    $output = shell_exec($command);
    
    if ($output === null) {
        throw new Exception('Failed to execute Python script');
    }
    
    // Parse JSON output
    $results = json_decode($output, true);
    
    if ($results === null) {
        throw new Exception('Invalid JSON output from Python script');
    }
    
    return $results;
}

// Usage
try {
    $encodings = runPythonFaceEncoding('../../uploads/faces/');
    
    // Save encodings ke database
    foreach ($encodings as $student_encoding) {
        $siswa_id = getSiswaIdByNis($student_encoding['student_id']);
        
        foreach ($student_encoding['encodings'] as $encoding) {
            saveFaceDescriptor($siswa_id, $encoding, 0.95, $_SESSION['user_id']);
        }
    }
    
    echo json_encode(['success' => true, 'message' => 'Encodings saved']);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
```

---

## G. PERFORMANCE OPTIMIZATION

### 1. Optimasi Dataset

#### **Image Preprocessing**
```javascript
// Optimasi gambar sebelum processing
function preprocessImage(imageElement) {
    const canvas = document.createElement('canvas');
    const ctx = canvas.getContext('2d');
    
    // Resize image ke ukuran optimal (640x480)
    const targetWidth = 640;
    const targetHeight = 480;
    
    canvas.width = targetWidth;
    canvas.height = targetHeight;
    
    // Draw dan resize
    ctx.drawImage(imageElement, 0, 0, targetWidth, targetHeight);
    
    return canvas;
}

// Face crop untuk akurasi yang lebih baik
async function cropFaceFromImage(imageElement) {
    const detection = await faceapi
        .detectSingleFace(imageElement, new faceapi.TinyFaceDetectorOptions())
        .withFaceLandmarks();
    
    if (!detection) return null;
    
    const canvas = document.createElement('canvas');
    const ctx = canvas.getContext('2d');
    
    const box = detection.detection.box;
    const margin = 50; // Margin around face
    
    // Calculate crop area
    const cropX = Math.max(0, box.x - margin);
    const cropY = Math.max(0, box.y - margin);
    const cropWidth = Math.min(imageElement.width - cropX, box.width + 2 * margin);
    const cropHeight = Math.min(imageElement.height - cropY, box.height + 2 * margin);
    
    // Set canvas size
    canvas.width = cropWidth;
    canvas.height = cropHeight;
    
    // Draw cropped face
    ctx.drawImage(
        imageElement,
        cropX, cropY, cropWidth, cropHeight,
        0, 0, cropWidth, cropHeight
    );
    
    return canvas;
}
```

### 2. Caching Strategy

#### **Browser Cache untuk Models**
```javascript
// Cache models di IndexedDB
class ModelCache {
    static async cacheModel(modelName, modelData) {
        const dbName = 'FaceRecognitionModels';
        const db = await this.openDB(dbName);
        
        const transaction = db.transaction(['models'], 'readwrite');
        const store = transaction.objectStore('models');
        
        await store.put({
            name: modelName,
            data: modelData,
            timestamp: Date.now()
        });
    }
    
    static async getCachedModel(modelName) {
        const dbName = 'FaceRecognitionModels';
        const db = await this.openDB(dbName);
        
        const transaction = db.transaction(['models'], 'readonly');
        const store = transaction.objectStore('models');
        
        return await store.get(modelName);
    }
    
    static async openDB(dbName) {
        return new Promise((resolve, reject) => {
            const request = indexedDB.open(dbName, 1);
            
            request.onerror = () => reject(request.error);
            request.onsuccess = () => resolve(request.result);
            
            request.onupgradeneeded = (event) => {
                const db = event.target.result;
                if (!db.objectStoreNames.contains('models')) {
                    db.createObjectStore('models', { keyPath: 'name' });
                }
            };
        });
    }
}
```

Sistem ini menggunakan kombinasi teknologi web modern dan AI untuk memberikan pengalaman face recognition yang akurat dan efisien dalam lingkungan sekolah dasar.
