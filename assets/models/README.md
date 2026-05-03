# Face Recognition Models Setup

## Required Models for Face Recognition

Download the following model files from the face-api.js repository and place them in this directory:

### Required Files:
1. `tiny_face_detector_model-weights_manifest.json`
2. `tiny_face_detector_model-shard1`
3. `face_landmark_68_model-weights_manifest.json`
4. `face_landmark_68_model-shard1`
5. `face_recognition_model-weights_manifest.json`
6. `face_recognition_model-shard1`
7. `face_recognition_model-shard2`

### Download Links:
You can download these files from:
- GitHub: https://github.com/justadudewhohacks/face-api.js/tree/master/weights
- CDN: https://cdn.jsdelivr.net/npm/face-api.js@0.22.2/weights/

### Manual Download Commands:
```bash
# Navigate to this directory
cd assets/models

# Download tiny face detector
wget https://cdn.jsdelivr.net/npm/face-api.js@0.22.2/weights/tiny_face_detector_model-weights_manifest.json
wget https://cdn.jsdelivr.net/npm/face-api.js@0.22.2/weights/tiny_face_detector_model-shard1

# Download face landmarks
wget https://cdn.jsdelivr.net/npm/face-api.js@0.22.2/weights/face_landmark_68_model-weights_manifest.json
wget https://cdn.jsdelivr.net/npm/face-api.js@0.22.2/weights/face_landmark_68_model-shard1

# Download face recognition
wget https://cdn.jsdelivr.net/npm/face-api.js@0.22.2/weights/face_recognition_model-weights_manifest.json
wget https://cdn.jsdelivr.net/npm/face-api.js@0.22.2/weights/face_recognition_model-shard1
wget https://cdn.jsdelivr.net/npm/face-api.js@0.22.2/weights/face_recognition_model-shard2
```

### Alternative Setup:
If you can't download the files, you can modify the JavaScript to load from CDN:
```javascript
// In face-recognition.js, replace the loadFromUri calls with:
await faceapi.nets.tinyFaceDetector.loadFromUri('https://cdn.jsdelivr.net/npm/face-api.js@0.22.2/weights');
await faceapi.nets.faceLandmark68Net.loadFromUri('https://cdn.jsdelivr.net/npm/face-api.js@0.22.2/weights');
await faceapi.nets.faceRecognitionNet.loadFromUri('https://cdn.jsdelivr.net/npm/face-api.js@0.22.2/weights');
```

### File Structure:
```
assets/models/
├── README.md (this file)
├── tiny_face_detector_model-weights_manifest.json
├── tiny_face_detector_model-shard1
├── face_landmark_68_model-weights_manifest.json
├── face_landmark_68_model-shard1
├── face_recognition_model-weights_manifest.json
├── face_recognition_model-shard1
└── face_recognition_model-shard2
```

### Notes:
- Total file size is approximately 6-8 MB
- Models are required for face detection and recognition to work
- Without these files, the face recognition feature will not function
- Make sure your web server can serve these files (check MIME types if needed)
