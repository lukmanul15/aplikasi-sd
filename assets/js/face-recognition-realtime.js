/**
 * Real-time Face Recognition System for Absensi
 * Uses face-api.js for face detection and recognition
 */

class RealtimeFaceRecognition {
    constructor(options = {}) {
        this.options = {
            videoElement: null,
            overlayElement: null,
            resultElement: null,
            modelsPath: '/assets/models',
            minConfidence: 0.5,
            ...options
        };
        
        this.faceDetector = null;
        this.faceMatcher = null;
        this.labeledDescriptors = [];
        this.stream = null;
        this.isInitialized = false;
        this.isProcessing = false;
        this.detectionInterval = null;
    }
    
    async initialize() {
        if (this.isInitialized) return true;
        
        try {
            // Load required models
            await Promise.all([
                faceapi.nets.tinyFaceDetector.loadFromUri(this.options.modelsPath),
                faceapi.nets.faceLandmark68Net.loadFromUri(this.options.modelsPath),
                faceapi.nets.faceRecognitionNet.loadFromUri(this.options.modelsPath),
                faceapi.nets.faceExpressionNet.loadFromUri(this.options.modelsPath)
            ]);
            
            this.faceDetector = new faceapi.TinyFaceDetectorOptions({ 
                inputSize: 512, 
                scoreThreshold: this.options.minConfidence 
            });
            
            this.isInitialized = true;
            return true;
        } catch (error) {
            console.error('Error initializing face recognition:', error);
            return false;
        }
    }
    
    async startCamera() {
        if (!this.options.videoElement) return false;
        
        try {
            this.stream = await navigator.mediaDevices.getUserMedia({ 
                video: { 
                    width: { ideal: 640 },
                    height: { ideal: 480 },
                    facingMode: "user"
                } 
            });
            
            this.options.videoElement.srcObject = this.stream;
            return true;
        } catch (error) {
            console.error('Error starting camera:', error);
            return false;
        }
    }
    
    stopCamera() {
        if (this.stream) {
            this.stream.getTracks().forEach(track => track.stop());
            if (this.options.videoElement) {
                this.options.videoElement.srcObject = null;
            }
            this.stream = null;
        }
        
        if (this.detectionInterval) {
            clearInterval(this.detectionInterval);
            this.detectionInterval = null;
        }
    }
    
    // Tambahkan wajah ke dataset secara real-time
    async addFaceToDataset(label) {
        if (!this.isInitialized || !this.options.videoElement || !this.options.videoElement.srcObject) {
            return false;
        }
        
        try {
            // Deteksi wajah dari video
            const detection = await faceapi.detectSingleFace(
                this.options.videoElement, 
                this.faceDetector
            ).withFaceLandmarks().withFaceDescriptor();
            
            if (!detection) {
                return false;
            }
            
            // Cek apakah label sudah ada di dataset
            const existingLabel = this.labeledDescriptors.find(ld => ld.label === label);
            
            if (existingLabel) {
                // Tambahkan deskriptor ke label yang sudah ada
                existingLabel.descriptors.push(detection.descriptor);
            } else {
                // Buat label baru
                this.labeledDescriptors.push(
                    new faceapi.LabeledFaceDescriptors(label, [detection.descriptor])
                );
            }
            
            // Update face matcher
            this.faceMatcher = new faceapi.FaceMatcher(this.labeledDescriptors, 0.6);
            
            return true;
        } catch (error) {
            console.error('Error adding face to dataset:', error);
            return false;
        }
    }
    
    // Tambahkan beberapa wajah sekaligus dari array data
    addMultipleFaces(facesData) {
        try {
            this.labeledDescriptors = [];
            
            // Format data: [{ id: '1', name: 'Nama Siswa', descriptors: [...] }, ...]
            for (const face of facesData) {
                if (face.descriptors && face.descriptors.length > 0) {
                    this.labeledDescriptors.push(
                        new faceapi.LabeledFaceDescriptors(face.id, face.descriptors)
                    );
                }
            }
            
            if (this.labeledDescriptors.length > 0) {
                this.faceMatcher = new faceapi.FaceMatcher(this.labeledDescriptors, 0.6);
                return true;
            }
            
            return false;
        } catch (error) {
            console.error('Error adding multiple faces:', error);
            return false;
        }
    }
    
    // Mulai deteksi wajah secara real-time
    startRealtimeDetection(callback) {
        if (!this.isInitialized || !this.options.videoElement || !this.options.videoElement.srcObject) {
            return false;
        }
        
        if (this.detectionInterval) {
            clearInterval(this.detectionInterval);
        }
        
        this.detectionInterval = setInterval(async () => {
            if (this.isProcessing) return;
            
            this.isProcessing = true;
            
            try {
                // Deteksi wajah dari video
                const detections = await faceapi.detectAllFaces(
                    this.options.videoElement, 
                    this.faceDetector
                ).withFaceLandmarks().withFaceDescriptors();
                
                if (detections.length > 0) {
                    // Jika ada face matcher, lakukan pengenalan
                    if (this.faceMatcher) {
                        const results = detections.map(detection => {
                            const match = this.faceMatcher.findBestMatch(detection.descriptor);
                            return {
                                detection: detection,
                                match: match
                            };
                        });
                        
                        // Panggil callback dengan hasil
                        if (callback && typeof callback === 'function') {
                            callback(results);
                        }
                    } else {
                        // Jika tidak ada face matcher, hanya kembalikan deteksi
                        if (callback && typeof callback === 'function') {
                            callback(detections.map(detection => ({ detection })));
                        }
                    }
                }
            } catch (error) {
                console.error('Error in real-time detection:', error);
            }
            
            this.isProcessing = false;
        }, 500); // Deteksi setiap 500ms
        
        return true;
    }
    
    // Ekstrak deskriptor wajah dari gambar
    async extractFaceDescriptor(imageElement) {
        if (!this.isInitialized) {
            return null;
        }
        
        try {
            const detection = await faceapi.detectSingleFace(
                imageElement, 
                this.faceDetector
            ).withFaceLandmarks().withFaceDescriptor();
            
            return detection ? detection.descriptor : null;
        } catch (error) {
            console.error('Error extracting face descriptor:', error);
            return null;
        }
    }
    
    // Kenali wajah dari video
    async recognizeFace() {
        if (!this.isInitialized || !this.faceMatcher || !this.options.videoElement || !this.options.videoElement.srcObject) {
            return null;
        }
        
        try {
            // Deteksi wajah dari video
            const detection = await faceapi.detectSingleFace(
                this.options.videoElement, 
                this.faceDetector
            ).withFaceLandmarks().withFaceDescriptor();
            
            if (!detection) {
                return null;
            }
            
            // Cari kecocokan terbaik
            const match = this.faceMatcher.findBestMatch(detection.descriptor);
            
            return {
                label: match.label,
                distance: match.distance,
                detection: detection
            };
        } catch (error) {
            console.error('Error recognizing face:', error);
            return null;
        }
    }
    
    // Tampilkan overlay dengan pesan
    showOverlay(message) {
        if (this.options.overlayElement) {
            const overlayText = this.options.overlayElement.querySelector('#overlay-text');
            if (overlayText) {
                overlayText.textContent = message;
            }
            this.options.overlayElement.classList.add('active');
        }
    }
    
    // Sembunyikan overlay
    hideOverlay() {
        if (this.options.overlayElement) {
            this.options.overlayElement.classList.remove('active');
        }
    }
    
    // Tampilkan hasil
    showResult(html, isSuccess = true) {
        if (this.options.resultElement) {
            this.options.resultElement.innerHTML = html;
            this.options.resultElement.style.display = 'block';
            
            if (isSuccess) {
                this.options.resultElement.className = 'recognition-result success';
            } else {
                this.options.resultElement.className = 'recognition-result error';
            }
        }
    }
    
    // Sembunyikan hasil
    hideResult() {
        if (this.options.resultElement) {
            this.options.resultElement.style.display = 'none';
        }
    }
}