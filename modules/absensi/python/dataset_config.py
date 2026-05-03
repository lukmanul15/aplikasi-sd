#!/usr/bin/env python
# -*- coding: utf-8 -*-

# Konfigurasi dataset untuk pengenalan wajah
DATASET_CONFIG = {
    # Jumlah sampel wajah yang harus diambil per siswa
    "TOTAL_SAMPLES": 128,
    
    # Minimal jumlah sampel yang diperlukan untuk pengenalan yang baik
    "MIN_SAMPLES": 64,
    
    # Threshold untuk pengenalan wajah (0-1)
    # Nilai lebih rendah = lebih ketat, nilai lebih tinggi = lebih longgar
    "RECOGNITION_THRESHOLD": 0.6,
    
    # Ukuran gambar untuk penyimpanan (width, height)
    "IMAGE_SIZE": (320, 240),
    
    # Rotasi gambar untuk augmentasi data (dalam derajat)
    "AUGMENTATION_ROTATIONS": [-5, 0, 5],
    
    # Faktor skala untuk augmentasi data
    "AUGMENTATION_SCALES": [0.95, 1.0, 1.05],
    
    # Apakah menggunakan augmentasi data
    "USE_AUGMENTATION": True
}

def get_config():
    """
    Mengembalikan konfigurasi dataset
    """
    return DATASET_CONFIG