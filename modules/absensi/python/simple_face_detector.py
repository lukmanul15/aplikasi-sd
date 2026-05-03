#!/usr/bin/env python
# -*- coding: utf-8 -*-

import sys
import os
import face_recognition
import json
from PIL import Image, ImageDraw

def detect_faces(image_path):
    """
    Deteksi wajah dalam gambar dan kembalikan lokasi wajah
    """
    try:
        # Load gambar
        image = face_recognition.load_image_file(image_path)
        
        # Deteksi wajah
        face_locations = face_recognition.face_locations(image)
        
        if not face_locations:
            return {
                "success": False,
                "message": "Tidak ada wajah terdeteksi dalam gambar",
                "face_count": 0
            }
        
        # Ekstrak fitur wajah
        face_encodings = face_recognition.face_encodings(image, face_locations)
        
        # Simpan gambar dengan kotak di sekitar wajah
        pil_image = Image.fromarray(image)
        draw = ImageDraw.Draw(pil_image)
        
        for (top, right, bottom, left) in face_locations:
            # Gambar kotak di sekitar wajah
            draw.rectangle(((left, top), (right, bottom)), outline=(0, 255, 0), width=2)
        
        # Simpan gambar dengan kotak
        output_path = os.path.splitext(image_path)[0] + "_detected.jpg"
        pil_image.save(output_path)
        
        # Ambil nama file saja tanpa path
        output_filename = os.path.basename(output_path)
        
        # Kembalikan hasil
        return {
            "success": True,
            "message": f"Berhasil mendeteksi {len(face_locations)} wajah",
            "face_count": len(face_locations),
            "descriptor_length": len(face_encodings[0]) if face_encodings else 0,
            "output_file": output_filename
        }
    except Exception as e:
        return {
            "success": False,
            "message": f"Error: {str(e)}",
            "face_count": 0
        }

def main():
    if len(sys.argv) != 2:
        print(json.dumps({
            "success": False,
            "message": "Usage: python simple_face_detector.py <image_path>"
        }))
        sys.exit(1)
    
    image_path = sys.argv[1]
    
    # Cek apakah file gambar ada
    if not os.path.exists(image_path):
        print(json.dumps({
            "success": False,
            "message": f"File not found: {image_path}"
        }))
        sys.exit(1)
    
    # Deteksi wajah
    result = detect_faces(image_path)
    
    # Output hasil dalam format JSON
    print(json.dumps(result))
    
    # Exit dengan kode 0 jika berhasil
    sys.exit(0)

if __name__ == "__main__":
    main()