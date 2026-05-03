#!/usr/bin/env python
# -*- coding: utf-8 -*-

import sys
import os
import face_recognition
import json
import mysql.connector
import numpy as np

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

# Fungsi untuk mendapatkan semua descriptor wajah dari database
def get_all_face_descriptors():
    try:
        conn = connect_to_database()
        cursor = conn.cursor(dictionary=True)
        
        # Ambil semua descriptor wajah
        query = """
        SELECT fd.id, fd.siswa_id, fd.descriptor, s.nama, s.nis, s.kelas
        FROM face_descriptors fd
        JOIN siswa s ON fd.siswa_id = s.id
        """
        
        cursor.execute(query)
        results = cursor.fetchall()
        
        cursor.close()
        conn.close()
        
        # Kelompokkan descriptor berdasarkan siswa_id
        descriptors_by_student = {}
        for row in results:
            siswa_id = row['siswa_id']
            descriptor_str = row['descriptor']
            
            try:
                descriptor = json.loads(descriptor_str)
                
                # Validasi descriptor
                if len(descriptor) != 128:
                    continue
                
                if siswa_id not in descriptors_by_student:
                    descriptors_by_student[siswa_id] = {
                        'siswa_id': siswa_id,
                        'nama': row['nama'],
                        'nis': row['nis'],
                        'kelas': row['kelas'],
                        'descriptors': []
                    }
                
                descriptors_by_student[siswa_id]['descriptors'].append(descriptor)
            except:
                # Skip descriptor yang tidak valid
                continue
        
        return descriptors_by_student
    except Exception as e:
        print(f"Error getting face descriptors: {e}")
        sys.exit(1)

# Fungsi untuk mengenali wajah
def recognize_face(image_path):
    try:
        # Load gambar
        image = face_recognition.load_image_file(image_path)
        
        # Deteksi wajah
        face_locations = face_recognition.face_locations(image)
        
        if not face_locations:
            return {
                "recognized": False,
                "message": "Tidak ada wajah terdeteksi dalam gambar"
            }
        
        # Ambil wajah pertama jika ada lebih dari satu
        face_encoding = face_recognition.face_encodings(image, face_locations)[0]
        
        # Ambil semua descriptor wajah dari database
        descriptors_by_student = get_all_face_descriptors()
        
        if not descriptors_by_student:
            return {
                "recognized": False,
                "message": "Tidak ada data wajah yang tersedia untuk pengenalan"
            }
        
        # Cari kecocokan terbaik
        best_match = None
        best_confidence = 0
        
        for siswa_id, student_data in descriptors_by_student.items():
            # Konversi descriptor ke numpy array
            known_encodings = [np.array(desc) for desc in student_data['descriptors']]
            
            # Hitung jarak (distance) antara wajah yang dideteksi dengan semua descriptor
            distances = face_recognition.face_distance(known_encodings, face_encoding)
            
            # Ambil jarak terkecil (kecocokan terbaik)
            if len(distances) > 0:
                min_distance = min(distances)
                confidence = 1 - min_distance  # Konversi jarak ke confidence (0-1)
                
                if confidence > best_confidence:
                    best_confidence = confidence
                    best_match = student_data
        
        # Threshold untuk menentukan apakah wajah dikenali
        threshold = 0.6
        
        if best_match and best_confidence >= threshold:
            return {
                "recognized": True,
                "siswa_id": best_match['siswa_id'],
                "nama": best_match['nama'],
                "nis": best_match['nis'],
                "kelas": best_match['kelas'],
                "confidence": best_confidence
            }
        else:
            return {
                "recognized": False,
                "message": "Wajah tidak dikenali",
                "best_confidence": best_confidence if best_match else 0
            }
    except Exception as e:
        return {
            "recognized": False,
            "message": f"Error recognizing face: {e}"
        }

# Main function
def main():
    if len(sys.argv) != 2:
        print("Usage: python recognize_face.py <image_path>")
        sys.exit(1)
    
    image_path = sys.argv[1]
    
    # Cek apakah file gambar ada
    if not os.path.exists(image_path):
        print(json.dumps({
            "recognized": False,
            "message": f"File not found: {image_path}"
        }))
        sys.exit(1)
    
    # Kenali wajah
    result = recognize_face(image_path)
    
    # Output hasil dalam format JSON
    print(json.dumps(result))
    
    # Exit dengan kode 0 jika berhasil
    sys.exit(0)

if __name__ == "__main__":
    main()