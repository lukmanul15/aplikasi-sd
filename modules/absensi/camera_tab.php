<!-- Tab Content: Absensi Kamera -->
<div class="tab-content" id="camera-tab">
    <div class="card">
        <div class="card-header">
            <h3><i class="fas fa-camera"></i> Absensi dengan Kamera</h3>
        </div>
        
        <!-- Tampilan awal - hanya ikon kamera -->
        <div id="camera-start-screen" style="text-align: center; padding: 30px 0;">
            <div style="width: 120px; height: 120px; margin: 0 auto 20px; background: #4CAF50; border-radius: 50%; display: flex; align-items: center; justify-content: center; box-shadow: 0 5px 15px rgba(76, 175, 80, 0.3); cursor: pointer;" id="cameraIcon">
                <i class="fas fa-camera" style="font-size: 60px; color: white;"></i>
            </div>
            <h3 style="margin-bottom: 10px; color: #333;">Absensi dengan Kamera</h3>
            <p style="color: #666; margin-bottom: 20px;">Tap ikon kamera untuk memulai</p>
            <button id="initCamera" class="btn btn-primary" style="padding: 10px 20px; font-size: 16px;">
                <i class="fas fa-play"></i> Mulai Kamera
            </button>
        </div>
        
        <!-- Tampilan kamera fullscreen - awalnya tersembunyi -->
        <div id="camera-view" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: #000; z-index: 9999;">
            <!-- Header bar -->
            <div class="header-bar" style="position: absolute; top: 0; left: 0; right: 0; height: 50px; background: rgba(0,0,0,0.7); display: flex; align-items: center; padding: 0 15px; z-index: 10;">
                <button id="closeCamera" style="background: none; border: none; color: white; font-size: 24px; cursor: pointer;">
                    <i class="fas fa-times"></i>
                </button>
                <span style="color: white; margin-left: 15px; font-size: 18px;">Absensi Kamera</span>
            </div>
            
            <!-- Camera view -->
            <div style="position: relative; width: 100%; height: 100%; display: flex; flex-direction: column; justify-content: center; padding-top: 50px; box-sizing: border-box;">
                <div class="camera-container" style="width: 100%; max-width: 640px; margin: 0 auto 20px; position: relative;">
                    <video id="video" autoplay playsinline style="width: 100%; border-radius: 10px; border: 2px solid #4CAF50;"></video>
                    <canvas id="faceCanvas" style="position: absolute; top: 0; left: 0; width: 100%; height: 100%; border-radius: 10px;"></canvas>
                </div>
                
                <div class="camera-overlay" id="camera-overlay" style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); text-align: center; color: white; z-index: 5;">
                    <div id="overlay-text">Mendeteksi wajah...</div>
                </div>
                
                <div id="recognition-result" class="recognition-result" style="display: none; margin: 15px auto; width: 80%; max-width: 640px; text-align: center; padding: 15px; border-radius: 10px; background: #f5f5f5; z-index: 20;">
                    <div id="result-text"></div>
                </div>
                
                <!-- Camera controls -->
                <div class="camera-controls" style="display: flex; justify-content: center; gap: 15px; margin-top: 15px;">
                    <button id="capturePhoto" class="btn btn-primary" style="padding: 10px 20px; font-size: 16px;">
                        <i class="fas fa-camera"></i> Ambil Foto
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
    .camera-overlay {
        display: none;
        padding: 15px 25px;
        background: rgba(0, 0, 0, 0.7);
        border-radius: 30px;
        animation: pulse 1.5s infinite;
    }
    
    .camera-overlay.active {
        display: block;
    }
    
    @keyframes pulse {
        0% { transform: translate(-50%, -50%) scale(1); }
        50% { transform: translate(-50%, -50%) scale(1.05); }
        100% { transform: translate(-50%, -50%) scale(1); }
    }
    
    .recognition-result {
        padding: 15px;
        border-radius: 10px;
        font-weight: 600;
        font-size: 16px;
    }
    
    .recognition-result.success {
        background: #e8f5e9;
        color: #2e7d32;
        border: 1px solid #4caf50;
    }
    
    .recognition-result.error {
        background: #ffebee;
        color: #c62828;
        border: 1px solid #f44336;
    }
    
    .recognition-result.loading {
        background: #e3f2fd;
        color: #1565c0;
        border: 1px solid #2196f3;
    }
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Camera functionality
    const video = document.getElementById('video');
    const initCameraBtn = document.getElementById('initCamera');
    const cameraOverlay = document.getElementById('camera-overlay');
    const recognitionResult = document.getElementById('recognition-result');
    const resultText = document.getElementById('result-text');
    const cameraStartScreen = document.getElementById('camera-start-screen');
    const cameraView = document.getElementById('camera-view');
    
    // Init camera - tampilkan layar kamera fullscreen
    if (initCameraBtn) {
        initCameraBtn.addEventListener('click', function() {
            if (cameraView) {
                cameraView.style.display = 'block';
                document.body.style.overflow = 'hidden'; // Mencegah scroll
                startCamera();
            }
        });
    }
    
    // Juga aktifkan kamera saat mengklik ikon kamera
    const cameraIcon = document.getElementById('cameraIcon');
    if (cameraIcon) {
        cameraIcon.addEventListener('click', function() {
            if (cameraView) {
                cameraView.style.display = 'block';
                document.body.style.overflow = 'hidden'; // Mencegah scroll
                startCamera();
            }
        });
    }
    
    // Close camera dengan tombol X
    const closeCamera = document.getElementById('closeCamera');
    if (closeCamera) {
        closeCamera.addEventListener('click', function() {
            stopCamera();
            if (cameraView) cameraView.style.display = 'none';
            document.body.style.overflow = ''; // Kembalikan scroll
        });
    }
    
    // Capture photo
    const capturePhoto = document.getElementById('capturePhoto');
    if (capturePhoto) {
        capturePhoto.addEventListener('click', async function() {
            if (video && video.srcObject && faceRecognition) {
                // Lakukan pengenalan wajah
                const result = await faceRecognition.captureFace();
                
                if (result && result.success) {
                    // Otomatis tutup kamera setelah 3 detik
                    setTimeout(function() {
                        if (cameraView) cameraView.style.display = 'none';
                        stopCamera();
                        // Reload halaman untuk memperbarui data
                        window.location.reload();
                    }, 3000);
                }
            }
        });
    }
    
    // Start camera
    async function startCamera() {
        try {
            // Inisialisasi sistem pengenalan wajah jika belum
            if (!faceRecognition) {
                const canvas = document.getElementById('faceCanvas');
                
                if (canvas) {
                    faceRecognition = new FaceRecognitionIntegration({
                        videoElement: video,
                        canvasElement: canvas,
                        resultElement: recognitionResult,
                        overlayElement: cameraOverlay,
                        kelas: '<?php echo $filter_kelas; ?>',
                        tanggal: '<?php echo $filter_date; ?>',
                        saveAttendanceEndpoint: 'modules/absensi/save_face_attendance.php'
                    });
                    
                    // Inisialisasi sistem
                    if (recognitionResult) recognitionResult.style.display = 'block';
                    if (resultText) resultText.innerHTML = '<i class="fas fa-spinner fa-spin" style="margin-right: 10px;"></i> Memuat sistem pengenalan wajah...';
                    
                    const initialized = await faceRecognition.initialize();
                    if (!initialized) {
                        throw new Error('Gagal menginisialisasi sistem pengenalan wajah');
                    }
                }
            }
            
            // Mulai kamera
            if (faceRecognition) {
                const cameraStarted = await faceRecognition.startCamera();
                if (!cameraStarted) {
                    throw new Error('Gagal memulai kamera');
                }
                
                stream = faceRecognition.stream;
                
                // Mulai deteksi wajah real-time
                faceRecognition.startRealtimeDetection();
                
                if (recognitionResult) recognitionResult.style.display = 'block';
                if (recognitionResult) recognitionResult.className = 'recognition-result';
                if (resultText) resultText.innerHTML = '<i class="fas fa-info-circle" style="margin-right: 10px;"></i> Kamera aktif. Arahkan wajah ke kamera dan tap tombol untuk mengambil foto.';
            }
            
        } catch (err) {
            console.error('Error accessing camera:', err);
            if (recognitionResult) {
                recognitionResult.style.display = 'block';
                recognitionResult.className = 'recognition-result error';
            }
            if (resultText) resultText.innerHTML = '<i class="fas fa-exclamation-triangle" style="color: #F44336; margin-right: 10px;"></i> Error: ' + err.message;
        }
    }
});
</script>