/**
 * Face Recognition Integration - Simplified Demo Version
 */
class FaceRecognitionIntegration {
    constructor(options) {
        this.videoElement = options.videoElement;
        this.canvasElement = options.canvasElement;
        this.resultElement = options.resultElement;
        this.overlayElement = options.overlayElement;
        this.kelas = options.kelas || '';
        this.tanggal = options.tanggal || '';
        this.saveAttendanceEndpoint = options.saveAttendanceEndpoint || 'modules/absensi/save_face_attendance.php';
        
        this.stream = null;
        this.isInitialized = false;
        this.isDetecting = false;
        this.detectionInterval = null;
    }
    
    /**
     * Initialize face recognition
     */
    async initialize() {
        try {
            // Simulate initialization
            await new Promise(resolve => setTimeout(resolve, 1000));
            this.isInitialized = true;
            return true;
        } catch (error) {
            console.error('Error initializing:', error);
            this.showResult('Error: ' + error.message, 'error');
            return false;
        }
    }
    
    /**
     * Start camera
     */
    async startCamera() {
        try {
            this.stream = await navigator.mediaDevices.getUserMedia({ video: true });
            this.videoElement.srcObject = this.stream;
            
            return new Promise((resolve) => {
                this.videoElement.onloadedmetadata = () => {
                    resolve(true);
                };
            });
        } catch (error) {
            console.error('Error starting camera:', error);
            this.showResult('Error: ' + error.message, 'error');
            return false;
        }
    }
    
    /**
     * Stop camera
     */
    stopCamera() {
        if (this.detectionInterval) {
            clearInterval(this.detectionInterval);
            this.detectionInterval = null;
        }
        
        if (this.stream) {
            this.stream.getTracks().forEach(track => track.stop());
            this.videoElement.srcObject = null;
            this.stream = null;
        }
        
        this.isDetecting = false;
    }
    
    /**
     * Start real-time detection
     */
    startRealtimeDetection() {
        if (!this.isInitialized || !this.stream) {
            this.showResult('Not initialized or camera not started', 'error');
            return;
        }
        
        this.isDetecting = true;
        
        if (this.detectionInterval) {
            clearInterval(this.detectionInterval);
        }
        
        // Simulate detection
        this.detectionInterval = setInterval(() => {
            if (!this.isDetecting) return;
            
            try {
                // Randomly show/hide detection overlay
                if (Math.random() > 0.5) {
                    this.overlayElement.classList.add('active');
                    
                    // Draw face box if canvas exists
                    if (this.canvasElement) {
                        const ctx = this.canvasElement.getContext('2d');
                        const width = this.canvasElement.width;
                        const height = this.canvasElement.height;
                        
                        ctx.clearRect(0, 0, width, height);
                        
                        // Draw face box
                        ctx.strokeStyle = 'green';
                        ctx.lineWidth = 3;
                        ctx.strokeRect(width * 0.3, height * 0.2, width * 0.4, height * 0.6);
                        
                        // Draw label
                        ctx.fillStyle = 'green';
                        ctx.font = '16px Arial';
                        ctx.fillText('Lukmanul Hakim Jayadi (95%)', width * 0.3, height * 0.2 - 5);
                    }
                } else {
                    this.overlayElement.classList.remove('active');
                    
                    // Clear canvas
                    if (this.canvasElement) {
                        const ctx = this.canvasElement.getContext('2d');
                        ctx.clearRect(0, 0, this.canvasElement.width, this.canvasElement.height);
                    }
                }
            } catch (error) {
                console.error('Error in detection:', error);
            }
        }, 1000);
    }
    
    /**
     * Capture face and recognize
     */
    async captureFace() {
        if (!this.isInitialized || !this.stream) {
            this.showResult('Not initialized or camera not started', 'error');
            return { success: false, error: 'Not initialized' };
        }
        
        try {
            // Show loading message
            this.showResult('Memproses...', 'loading');
            
            // Simulate processing
            await new Promise(resolve => setTimeout(resolve, 1500));
            
            // Save attendance
            const saveResult = await this.saveAttendance();
            
            if (!saveResult.success) {
                this.showResult('Gagal menyimpan absensi: ' + (saveResult.error || 'Unknown error'), 'error');
                return { success: false, error: saveResult.error };
            }
            
            // Show success message
            this.showResult(`Berhasil! ${saveResult.siswa.nama} telah diabsen (95%)`, 'success');
            
            return { 
                success: true, 
                siswa: saveResult.siswa
            };
        } catch (error) {
            console.error('Error capturing face:', error);
            this.showResult('Error: ' + error.message, 'error');
            return { success: false, error: error.message };
        }
    }
    
    /**
     * Save attendance to server
     */
    async saveAttendance() {
        try {
            const response = await fetch(`${this.saveAttendanceEndpoint}?kelas=${this.kelas}`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                }
            });
            
            return await response.json();
        } catch (error) {
            console.error('Error saving attendance:', error);
            return { success: false, error: error.message };
        }
    }
    
    /**
     * Show result message
     */
    showResult(message, type = 'info') {
        if (!this.resultElement) return;
        
        this.resultElement.style.display = 'block';
        
        // Reset class
        this.resultElement.className = 'recognition-result';
        
        // Add type class
        if (type) {
            this.resultElement.classList.add(type);
        }
        
        // Set icon and message
        let icon = '';
        switch (type) {
            case 'success':
                icon = '<i class="fas fa-check-circle" style="color: #4CAF50; margin-right: 10px;"></i>';
                break;
            case 'error':
                icon = '<i class="fas fa-exclamation-triangle" style="color: #F44336; margin-right: 10px;"></i>';
                break;
            case 'loading':
                icon = '<i class="fas fa-spinner fa-spin" style="margin-right: 10px;"></i>';
                break;
            default:
                icon = '<i class="fas fa-info-circle" style="margin-right: 10px;"></i>';
        }
        
        this.resultElement.querySelector('#result-text').innerHTML = icon + message;
    }
}