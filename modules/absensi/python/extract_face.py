#!/usr/bin/env python
# -*- coding: utf-8 -*-

import sys
import os
import face_recognition
import json
import mysql.connector
from datetime import datetime

# Fungsi untuk koneksi ke database
def connect_to_database():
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

# Fungsi untuk ekstraksi fitur wajah
def extract_face_features(image_path):
    try:
        # Load gambar
        image = face_recognition.load_image_file(image_path)
        
        # Deteksi wajah
        face_locations = face_recognition.face_locations(image)
        
        if not face_locations:
            print("Tidak ada wajah terdeteksi dalam gambar")
            sys.exit(1)
        
        # Ambil wajah pertama jika ada lebih dari satu
        face_encoding = face_recognition.face_encodings(image, face_locations)[0]
        
        # Konversi ke list untuk JSON serialization
        return face_encoding.tolist()
    except Exception as e:
        print(f"Error extracting face features: {e}")
        sys.exit(1)

# Fungsi untuk menyimpan fitur wajah ke database
def save_face_features(siswa_id, face_encoding):
    try:
        conn = connect_to_database()
        cursor = conn.cursor()
        
        # Simpan encoding wajah ke database
        query = """
        INSERT INTO face_descriptors (siswa_id, descriptor, created_by, created_at)
        VALUES (%s, %s, 1, %s)
        """
        
        # Konversi encoding ke JSON string
        descriptor_json = json.dumps(face_encoding)
        
        # Waktu saat ini
        now = datetime.now().strftime('%Y-%m-%d %H:%M:%S')
        
        cursor.execute(query, (siswa_id, descriptor_json, now))
        conn.commit()
        
        cursor.close()
        conn.close()
        
        return True
    except Exception as e:
        print(f"Error saving face features: {e}")
        sys.exit(1)

# Main function
def main():
    if len(sys.argv) != 3:
        print("Usage: python extract_face.py <image_path> <siswa_id>")
        sys.exit(1)
    
    image_path = sys.argv[1]
    siswa_id = sys.argv[2]
    
    # Cek apakah file gambar ada
    if not os.path.exists(image_path):
        print(f"File not found: {image_path}")
        sys.exit(1)
    
    # Ekstrak fitur wajah
    face_encoding = extract_face_features(image_path)
    
    # Simpan ke database
    if save_face_features(siswa_id, face_encoding):
        print(json.dumps({
            "success": True,
            "message": "Face features extracted and saved successfully",
            "descriptor_length": len(face_encoding)
        }))
        sys.exit(0)
    else:
        print(json.dumps({
            "success": False,
            "message": "Failed to save face features"
        }))
        sys.exit(1)

if __name__ == "__main__":
    main()