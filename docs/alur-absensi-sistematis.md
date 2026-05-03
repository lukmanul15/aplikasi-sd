# Alur Sistematis Absensi dengan Kamera dan Face Recognition

## A. OVERVIEW SISTEM

### 1. Tipe Absensi yang Tersedia
- **Absensi Manual**: Input manual melalui form interface
- **Absensi Kamera**: Otomatis menggunakan face recognition

### 2. Teknologi yang Digunakan
- **Face-API.js**: Library JavaScript untuk face detection dan recognition
- **TinyFaceDetector**: Model lightweight untuk deteksi wajah
- **FaceRecognitionNet**: Neural network untuk face encoding
- **MediaDevices API**: Akses kamera perangkat

---

## B. ALUR ABSENSI MANUAL

### 1. Persiapan
```
[Login User] → [Pilih Kelas] → [Pilih Tanggal] → [Tampilkan Daftar Siswa]
```

### 2. Proses Input Manual
```
[Pilih Siswa] → [Pilih Status] → [Tambah Keterangan] → [Simpan Absensi]
     ↓              ↓              ↓                    ↓
  - Dari list   - Hadir       - Optional           - Database
  - Cari nama   - Sakit       - Alasan sakit       - Log activity  
  - Filter      - Izin        - Keterangan         - Update UI
                - Alpha       - Catatan guru
```

### 3. Validasi Manual
- Cek siswa belum diabsen pada tanggal tersebut
- Validasi status absensi
- Simpan dengan user_id sebagai created_by

---

## C. ALUR ABSENSI DENGAN KAMERA (FACE RECOGNITION)

### 1. TAHAP PERSIAPAN SISTEM

#### 1.1 Inisialisasi Environment
```
[User Login] 
    ↓
[Cek Permission]
    ↓
[Load Halaman Absensi]
    ↓
[Pilih Tab Kamera]
    ↓
[Display Camera Interface]
```

#### 1.2 Setup Face Recognition Models
```
[Load face-api.js]
    ↓
[Download Models] (jika belum ada)
    ├── TinyFaceDetector Model
    ├── FaceLandmark68Net Model  
    ├── FaceRecognitionNet Model
    └── FaceExpressionNet Model
    ↓
[Initialize FaceDetector Options]
    ├── inputSize: 512
    ├── scoreThreshold: 0.5
    └── confidence: 0.6
```

#### 1.3 Load Student Face Dataset
```
[Query Database]
    ↓
[Get Student Face Encodings]
    ↓
[Create LabeledFaceDescriptors]
    ↓
[Initialize FaceMatcher]
    ↓
[Ready for Recognition]
```

### 2. TAHAP AKTIVASI KAMERA

#### 2.1 Camera Initialization
```
[User Click "Mulai Kamera"]
    ↓
[Request Camera Permission]
    ↓
[navigator.mediaDevices.getUserMedia()]
    ├── video: true
    ├── width: 640px
    ├── height: 480px
    └── facingMode: "user"
    ↓
[Stream to Video Element]
    ↓
[Show Fullscreen Camera View]
```

#### 2.2 Real-time Face Detection Setup
```
[Start Video Stream]
    ↓
[Initialize Canvas Overlay]
    ↓
[Start Detection Loop]
    ├── Interval: 100ms
    ├── detectAllFaces()
    ├── withFaceLandmarks()
    └── withFaceDescriptors()
```

### 3. TAHAP DETEKSI DAN PENGENALAN

#### 3.1 Face Detection Process
```
[Real-time Video Feed]
    ↓
[TinyFaceDetector.detectSingleFace()]
    ↓
[Check Face Found?]
    ├── YES → [Extract Face Landmarks]
    └── NO → [Show "Posisikan wajah di kamera"]
    ↓
[Calculate Face Descriptor]
    ↓
[Validate Face Quality]
    ├── Check face size
    ├── Check face angle
    └── Check lighting
```

#### 3.2 Face Recognition Process
```
[Face Descriptor Ready]
    ↓
[FaceMatcher.findBestMatch()]
    ↓
[Compare with Student Dataset]
    ↓
[Calculate Distance/Confidence]
    ↓
[Check Threshold (< 0.6)]
    ├── MATCH FOUND → [Get Student Data]
    └── NO MATCH → [Show "Wajah tidak dikenali"]
```

#### 3.3 Anti-Spoofing Validation
```
[Face Detected]
    ↓
[Liveness Detection]
    ├── Check for real face movement
    ├── Analyze face texture
    ├── Detect photo/screen attacks
    └── Verify 3D face structure
    ↓
[Spoofing Check Result]
    ├── REAL → [Continue Recognition]
    └── FAKE → [Reject & Alert]
```

### 4. TAHAP CAPTURE DAN PENYIMPANAN

#### 4.1 Photo Capture Process
```
[User Click "Ambil Foto"]
    ↓
[Capture Current Video Frame]
    ↓
[Canvas.drawImage(video)]
    ↓
[Convert to Base64/Blob]
    ↓
[Perform Final Recognition]
    ↓
[Validate Recognition Result]
```

#### 4.2 Attendance Recording
```
[Recognition Successful]
    ↓
[Prepare Attendance Data]
    ├── siswa_id: from recognition
    ├── tanggal: current date
    ├── waktu_masuk: current time
    ├── status: 'hadir'
    ├── emotion_detected: from AI
    ├── confidence_score: match confidence
    ├── is_spoofing: false
    └── created_by: user_id
    ↓
[Send to save_face_attendance.php]
```

#### 4.3 Database Operations
```
[Receive Attendance Data]
    ↓
[Check Existing Attendance]
    ├── EXISTS → [UPDATE absensi SET...]
    └── NEW → [INSERT INTO absensi...]
    ↓
[Log AI Activity]
    ├── module: 'face_recognition'
    ├── action: 'attendance_recorded'
    ├── confidence_score: recognition confidence
    └── processing_time: detection time
    ↓
[Return Success Response]
```

### 5. TAHAP PENYELESAIAN

#### 5.1 Result Display
```
[Database Save Successful]
    ↓
[Show Success Message]
    ├── "Absensi berhasil untuk [Nama Siswa]"
    ├── Display student photo
    ├── Show confidence score
    └── Show timestamp
    ↓
[Auto-close Camera (3 seconds)]
    ↓
[Return to Attendance List]
    ↓
[Refresh Data Display]
```

#### 5.2 Cleanup Process
```
[Stop Video Stream]
    ↓
[Release Camera Resources]
    ↓
[Clear Detection Intervals]
    ↓
[Reset UI State]
    ↓
[Update Statistics]
```

---

## D. ERROR HANDLING DAN VALIDASI

### 1. Camera Access Errors
```
[Camera Permission Denied]
    ↓
[Show Permission Request Dialog]
    ↓
[Guide User to Enable Camera]

[Camera Not Available]
    ↓
[Fallback to Manual Mode]
    ↓
[Show Manual Input Form]
```

### 2. Face Recognition Errors
```
[Model Loading Failed]
    ↓
[Download Models Again]
    ↓
[Retry Initialization]

[No Face Detected]
    ↓
[Show Positioning Guide]
    ↓
[Retry Detection]

[Multiple Faces Detected]
    ↓
[Ask User to Position Single Face]
    ↓
[Highlight Face Boundary]
```

### 3. Network and Database Errors
```
[Network Connection Failed]
    ↓
[Cache Data Locally]
    ↓
[Sync When Online]

[Database Error]
    ↓
[Retry Save Operation]
    ↓
[Log Error for Admin]
```

---

## E. ALUR TEKNIS IMPLEMENTASI

### 1. File Structure
```
modules/absensi/
├── index.php (Main interface)
├── camera_tab.php (Camera UI)
├── save_face_attendance.php (Save endpoint)
├── get_face_data.php (Load face dataset)
└── face_training.php (Train new faces)

assets/js/
├── face-recognition.js (Core recognition)
├── face-recognition-realtime.js (Real-time detection)
└── face-recognition-integration.js (Integration logic)

assets/models/
├── tiny_face_detector_model-*
├── face_landmark_68_model-*
├── face_recognition_model-*
└── face_expression_model-*
```

### 2. Database Tables
```sql
-- Main attendance table
absensi (
    id, siswa_id, tanggal, waktu_masuk, status,
    emotion_detected, confidence_score, is_spoofing,
    foto_absensi, created_by, created_at
)

-- Student face encodings
siswa (
    id, nis, nama, kelas, face_encoding, status
)

-- AI activity logs
ai_logs (
    id, module, action, confidence_score, 
    processing_time, user_id, created_at
)
```

### 3. API Endpoints
```
GET  /modules/absensi/get_face_data.php?kelas=5A
POST /modules/absensi/save_face_attendance.php
POST /modules/absensi/face_training.php
GET  /modules/absensi/check_models.php
```

---

## F. KEAMANAN DAN PRIVACY

### 1. Data Protection
- Face encodings disimpan sebagai hash, bukan gambar asli
- Enkripsi transmisi data attendance
- Audit trail untuk semua operasi face recognition
- Automatic cleanup untuk temporary face images

### 2. Anti-Spoofing Measures
- Liveness detection untuk mencegah photo attacks
- Texture analysis untuk detect screen replays
- Movement detection untuk verify real person
- Multiple angle verification

### 3. Privacy Compliance
- Informed consent untuk penggunaan biometric data
- Data minimization - hanya simpan face encoding
- Right to erasure - hapus data jika diminta
- Access logging untuk audit purposes

---

## G. MONITORING DAN MAINTENANCE

### 1. Performance Monitoring
- Recognition accuracy tracking
- Processing time measurement
- Error rate monitoring
- User experience metrics

### 2. Model Maintenance
- Periodic model retraining
- Dataset quality assessment
- Accuracy improvement tracking
- New student enrollment

### 3. System Health Checks
- Camera functionality tests
- Model availability checks
- Database connectivity monitoring
- Error log analysis

---

## H. INTEGRASI DENGAN MODUL LAIN

### 1. AI Wellness Integration
```
[Attendance Recorded]
    ↓
[Trigger Wellness Analysis]
    ├── Analyze attendance patterns
    ├── Check emotional state
    ├── Calculate risk scores
    └── Generate interventions
```

### 2. Academic Performance Integration
```
[Attendance Data]
    ↓
[Correlate with Grades]
    ├── Attendance vs Performance
    ├── Pattern recognition
    └── Predictive analytics
```

### 3. Parent Notification Integration
```
[Attendance Status]
    ↓
[Check Notification Rules]
    ├── Absent without notice
    ├── Pattern of tardiness
    └── Send alerts to parents
```

Sistem ini dirancang untuk memberikan solusi absensi yang komprehensif, akurat, dan aman dengan memanfaatkan teknologi AI terdepan sambil mempertahankan privacy dan keamanan data siswa.
