/**
 * Face Recognition System for Absensi
 * Uses face-api.js for face detection and recognition
 */

class FaceRecognitionSystem {
    constructor(options = {}) {
        this.options = {
            videoElement: null,
            canvasElement: null,
            resultElement: null,
            overlayElement: null,
            modelsPath: '/assets/models',
            minConfidence: 0.5,
            ...options
        };
        
        this.faceDetector = null;
        this.faceMatcher = null;
        this.labeledFaceDescriptors = [];
        this.stream = null;
        this.isInitialized = false;
        this.isProcessing = false;
    }
    
    async initialize() {
        if (this.isInitialized) return;
        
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
    
    async loadFaceDescriptors(faceData) {
        try {
            this.labeledFaceDescriptors = [];
            
            for (const person of faceData) {
                const descriptors = [];
                
                for (const faceImage of person.images) {
                    const img = await faceapi.fetchImage(faceImage);
                    const detection = await faceapi.detectSingleFace(img, this.faceDetector)
                        .withFaceLandmarks()
                        .withFaceDescriptor();
                    
                    if (detection) {
                        descriptors.push(detection.descriptor);
                    }
                }
                
                if (descriptors.length > 0) {
                    this.labeledFaceDescriptors.push(
                        new faceapi.LabeledFaceDescriptors(person.id.toString(), descriptors)
                    );
                }
            }
            
            if (this.labeledFaceDescriptors.length > 0) {
                this.faceMatcher = new faceapi.FaceMatcher(this.labeledFaceDescriptors, 0.6);
                return true;
            }
            
            return false;
        } catch (error) {
            console.error('Error loading face descriptors:', error);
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
    }
    
    async detectFace() {
        if (!this.isInitialized || !this.options.videoElement || !this.options.videoElement.srcObject || this.isProcessing) {
            return null;
        }
        
        this.isProcessing = true;
        
        try {
            const detection = await faceapi.detectSingleFace(
                this.options.videoElement, 
                this.faceDetector
            ).withFaceLandmarks().withFaceDescriptor();
            
            this.isProcessing = false;
            return detection;
        } catch (error) {
            console.error('Error detecting face:', error);
            this.isProcessing = false;
            return null;
        }
    }
    
    async recognizeFace() {
        if (!this.faceMatcher) return null;
        
        const detection = await this.detectFace();
        if (!detection) return null;
        
        try {
            const bestMatch = this.faceMatcher.findBestMatch(detection.descriptor);
            return {
                label: bestMatch.label,
                distance: bestMatch.distance,
                detection: detection
            };
        } catch (error) {
            console.error('Error recognizing face:', error);
            return null;
        }
    }
    
    async captureImage() {
        if (!this.options.videoElement || !this.options.canvasElement) return null;
        
        const context = this.options.canvasElement.getContext('2d');
        this.options.canvasElement.width = this.options.videoElement.videoWidth;
        this.options.canvasElement.height = this.options.videoElement.videoHeight;
        context.drawImage(this.options.videoElement, 0, 0);
        
        return this.options.canvasElement.toDataURL('image/jpeg');
    }
    
    showOverlay(message) {
        if (this.options.overlayElement) {
            const overlayText = this.options.overlayElement.querySelector('#overlay-text');
            if (overlayText) {
                overlayText.textContent = message;
            }
            this.options.overlayElement.classList.add('active');
        }
    }
    
    hideOverlay() {
        if (this.options.overlayElement) {
            this.options.overlayElement.classList.remove('active');
        }
    }
    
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
    
    hideResult() {
        if (this.options.resultElement) {
            this.options.resultElement.style.display = 'none';
        }
    }
}