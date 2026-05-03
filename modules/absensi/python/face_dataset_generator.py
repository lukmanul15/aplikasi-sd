#!/usr/bin/env python
# -*- coding: utf-8 -*-

import sys
import os
import face_recognition
import json
import mysql.connector
import numpy as np
import cv2
from datetime import datetime
import random
import math
from dataset_config import get_config

# Ambil konfigurasi dataset
CONFIG = get_config()
TOTAL_SAMPLES = CONFIG["TOTAL_SAMPLES"]
USE_AUGMENTATION = CONFIG["USE_AUGMENTATION"]
AUGMENTATION_ROTATIONS = CONFIG["AUGMENTATION_ROTATIONS"]
AUGMENTATION_SCALES = CONFIG["AUGMENTATION_SCALES"]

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

def generate_augmented_faces(image_path):
    """
    Generate augmented face images from a single image
    """
    # Load image
    image = cv2.imread(image_path)
    if image is None:
        print(f"Error: Could not load image {image_path}")
        return []
    
    # Convert to RGB (face_recognition uses RGB)
    rgb_image = cv2.cvtColor(image, cv2.COLOR_BGR2RGB)
    
    # Detect face locations
    face_locations = face_recognition.face_locations(rgb_image)
    if not face_locations:
        print("No faces detected in the image")
        return []
    
    # Use the first face
    top, right, bottom, left = face_locations[0]
    face_image = rgb_image[top:bottom, left:right]
    
    # Get original face encoding
    original_encoding = face_recognition.face_encodings(rgb_image, [face_locations[0]])[0]
    
    # List to store all encodings
    all_encodings = [original_encoding]
    
    if USE_AUGMENTATION:
        # Generate augmented images
        for rotation in AUGMENTATION_ROTATIONS:
            for scale in AUGMENTATION_SCALES:
                if rotation == 0 and scale == 1.0:
                    continue  # Skip the original image
                
                # Apply rotation
                if rotation != 0:
                    rows, cols = face_image.shape[:2]
                    M = cv2.getRotationMatrix2D((cols/2, rows/2), rotation, 1)
                    rotated = cv2.warpAffine(face_image, M, (cols, rows))
                else:
                    rotated = face_image.copy()
                
                # Apply scaling
                if scale != 1.0:
                    height, width = rotated.shape[:2]
                    new_height = int(height * scale)
                    new_width = int(width * scale)
                    scaled = cv2.resize(rotated, (new_width, new_height))
                    
                    # Create a blank image with original size
                    padded = np.zeros_like(rotated)
                    
                    # Calculate padding
                    y_offset = (height - new_height) // 2
                    x_offset = (width - new_width) // 2
                    
                    # Place the scaled image in the center
                    padded[y_offset:y_offset+new_height, x_offset:x_offset+new_width] = scaled
                else:
                    padded = rotated
                
                # Get face encoding for the augmented image
                try:
                    # Convert back to full image format for face_recognition
                    full_image = rgb_image.copy()
                    full_image[top:bottom, left:right] = padded
                    
                    # Get face encoding
                    aug_locations = face_recognition.face_locations(full_image)
                    if aug_locations:
                        aug_encoding = face_recognition.face_encodings(full_image, [aug_locations[0]])[0]
                        all_encodings.append(aug_encoding)
                except Exception as e:
                    print(f"Error generating augmented encoding: {e}")
    
    # Generate random variations to reach TOTAL_SAMPLES
    while len(all_encodings) < TOTAL_SAMPLES:
        # Create a slightly modified version of the original encoding
        variation = original_encoding.copy()
        
        # Add small random noise to each component (max 5% variation)
        for i in range(len(variation)):
            variation[i] += random.uniform(-0.05, 0.05) * variation[i]
        
        all_encodings.append(variation)
    
    # Limit to TOTAL_SAMPLES
    return all_encodings[:TOTAL_SAMPLES]

def save_face_descriptors(siswa_id, face_encodings, user_id):
    """
    Save face descriptors to database
    """
    try:
        conn = connect_to_database()
        cursor = conn.cursor()
        
        # Current time
        now = datetime.now().strftime('%Y-%m-%d %H:%M:%S')
        
        # Insert each descriptor
        for encoding in face_encodings:
            # Convert encoding to JSON string
            descriptor_json = json.dumps(encoding.tolist())
            
            # Save to database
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
        print(f"Error saving face descriptors: {e}")
        return False

def main():
    if len(sys.argv) != 4:
        print("Usage: python face_dataset_generator.py <image_path> <siswa_id> <user_id>")
        sys.exit(1)
    
    image_path = sys.argv[1]
    siswa_id = sys.argv[2]
    user_id = sys.argv[3]
    
    # Check if file exists
    if not os.path.exists(image_path):
        print(f"File not found: {image_path}")
        sys.exit(1)
    
    # Generate face encodings
    face_encodings = generate_augmented_faces(image_path)
    
    if not face_encodings:
        print("No valid face encodings generated")
        sys.exit(1)
    
    # Save to database
    if save_face_descriptors(siswa_id, face_encodings, user_id):
        print(json.dumps({
            "success": True,
            "message": f"Successfully generated and saved {len(face_encodings)} face descriptors",
            "descriptor_count": len(face_encodings),
            "descriptor_length": len(face_encodings[0])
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