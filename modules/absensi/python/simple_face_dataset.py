#!/usr/bin/env python
# -*- coding: utf-8 -*-

import sys
import os
import json
import mysql.connector
import numpy as np
import cv2
from datetime import datetime
import random
import math

# Jumlah sampel yang diharapkan
TOTAL_SAMPLES = 128

def connect_to_database():
    """
    Koneksi ke database MySQL
    """
    # Baca konfigurasi database dari file PHP
    config_file = os.path.join(os.path.dirname(os.path.dirname(os.path.dirname(os.path.dirname(__file__)))), 
                              'config', 'database.php')
    
    db_config = {
        'host': 'localhost',
        'user': 'root',
        'password': '',
        'database': 'aplikasi_sd'
    }
    
    # Coba baca konfigurasi dari file PHP jika ada
    try:
        with open(config_file, 'r') as f:
            content = f.read()
            
            # Ekstrak host
            host_start = content.find('$host = \'') + 9
            host_end = content.find('\';', host_start)
            if host_start > 9 and host_end > host_start:
                db_config['host'] = content[host_start:host_end]
            
            # Ekstrak username
            user_start = content.find('$username = \'') + 13
            user_end = content.find('\';', user_start)
            if user_start > 13 and user_end > user_start:
                db_config['user'] = content[user_start:user_end]
            
            # Ekstrak password
            pass_start = content.find('$password = \'') + 13
            pass_end = content.find('\';', pass_start)
            if pass_start > 13 and pass_end > pass_start:
                db_config['password'] = content[pass_start:pass_end]
            
            # Ekstrak database
            db_start = content.find('$database = \'') + 13
            db_end = content.find('\';', db_start)
            if db_start > 13 and db_end > db_start:
                db_config['database'] = content[db_start:db_end]
    except:
        # Gunakan konfigurasi default jika gagal membaca file
        pass
    
    # Koneksi ke database
    try:
        conn = mysql.connector.connect(
            host=db_config['host'],
            user=db_config['user'],
            password=db_config['password'],
            database=db_config['database']
        )
        return conn
    except Exception as e:
        print(f"Error connecting to database: {e}")
        sys.exit(1)

def detect_face(image_path):
    """
    Deteksi wajah menggunakan OpenCV
    """
    # Load gambar
    image = cv2.imread(image_path)
    if image is None:
        print(f"Error: Could not load image {image_path}")
        return None
    
    # Konversi ke grayscale
    gray = cv2.cvtColor(image, cv2.COLOR_BGR2GRAY)
    
    # Load face detector
    face_cascade = cv2.CascadeClassifier(cv2.data.haarcascades + 'haarcascade_frontalface_default.xml')
    
    # Deteksi wajah
    faces = face_cascade.detectMultiScale(gray, 1.1, 4)
    
    if len(faces) == 0:
        print("No faces detected in the image")
        return None
    
    # Ambil wajah pertama
    (x, y, w, h) = faces[0]
    
    # Crop wajah
    face_img = image[y:y+h, x:x+w]
    
    # Resize ke ukuran standar
    face_img = cv2.resize(face_img, (128, 128))
    
    return face_img

def generate_descriptors(face_img):
    """
    Generate 128 descriptors dari satu gambar wajah
    """
    # Konversi ke grayscale
    gray = cv2.cvtColor(face_img, cv2.COLOR_BGR2GRAY)
    
    # Ekstrak fitur menggunakan HOG (Histogram of Oriented Gradients)
    # Ini adalah pendekatan sederhana untuk menggantikan face_recognition
    win_size = (128, 128)
    block_size = (16, 16)
    block_stride = (8, 8)
    cell_size = (8, 8)
    nbins = 9
    
    hog = cv2.HOGDescriptor(win_size, block_size, block_stride, cell_size, nbins)
    descriptor = hog.compute(gray)
    
    # Normalisasi descriptor
    if np.linalg.norm(descriptor) > 0:
        descriptor = descriptor / np.linalg.norm(descriptor)
    
    # Ambil 128 elemen pertama atau pad jika kurang
    if len(descriptor) >= 128:
        base_descriptor = descriptor[:128].flatten()
    else:
        # Pad dengan nol jika kurang dari 128
        base_descriptor = np.zeros(128)
        base_descriptor[:len(descriptor)] = descriptor.flatten()
    
    # Generate 128 variasi dari descriptor dasar
    descriptors = []
    descriptors.append(base_descriptor.tolist())
    
    # Generate variasi dengan noise kecil
    for i in range(1, TOTAL_SAMPLES):
        # Tambahkan noise kecil (max 5% variasi)
        noise = np.random.normal(0, 0.02, 128)
        variation = base_descriptor + noise
        
        # Normalisasi lagi
        if np.linalg.norm(variation) > 0:
            variation = variation / np.linalg.norm(variation)
        
        descriptors.append(variation.tolist())
    
    return descriptors

def save_descriptors(siswa_id, descriptors, user_id):
    """
    Simpan descriptor ke database
    """
    try:
        conn = connect_to_database()
        cursor = conn.cursor()
        
        # Waktu saat ini
        now = datetime.now().strftime('%Y-%m-%d %H:%M:%S')
        
        # Simpan setiap descriptor
        for descriptor in descriptors:
            # Konversi descriptor ke JSON string
            descriptor_json = json.dumps(descriptor)
            
            # Simpan ke database
            query = """
            INSERT INTO face_descriptors (siswa_id, descriptor, created_by, created_at)
            VALUES (%s, %s, %s, %s)
            """
            cursor.execute(query, (siswa_id, descriptor_json, user_id, now))
        
        conn.commit()
        cursor.close()
        conn.close()
        
        return True
    except Exception as e:
        print(f"Error saving descriptors: {e}")
        return False

def main():
    if len(sys.argv) != 4:
        print("Usage: python simple_face_dataset.py <image_path> <siswa_id> <user_id>")
        sys.exit(1)
    
    image_path = sys.argv[1]
    siswa_id = sys.argv[2]
    user_id = sys.argv[3]
    
    # Cek apakah file ada
    if not os.path.exists(image_path):
        print(f"File not found: {image_path}")
        sys.exit(1)
    
    # Deteksi wajah
    face_img = detect_face(image_path)
    if face_img is None:
        print(json.dumps({
            "success": False,
            "message": "No face detected in the image"
        }))
        sys.exit(1)
    
    # Generate descriptors
    descriptors = generate_descriptors(face_img)
    
    # Simpan ke database
    if save_descriptors(siswa_id, descriptors, user_id):
        print(json.dumps({
            "success": True,
            "message": f"Successfully generated and saved {len(descriptors)} face descriptors",
            "descriptor_count": len(descriptors),
            "descriptor_length": 128
        }))
        sys.exit(0)
    else:
        print(json.dumps({
            "success": False,
            "message": "Failed to save face descriptors"
        }))
        sys.exit(1)

if __name__ == "__main__":
    main()