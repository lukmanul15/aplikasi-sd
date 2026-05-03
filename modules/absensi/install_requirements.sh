#!/bin/bash

echo "Menginstal library Python yang diperlukan..."
echo

# Cek apakah Python tersedia
if ! command -v python3 &> /dev/null; then
    echo "Python tidak ditemukan. Silakan instal Python terlebih dahulu."
    echo "Download Python di: https://www.python.org/downloads/"
    read -p "Tekan Enter untuk keluar..."
    exit 1
fi

echo "Python ditemukan. Melanjutkan instalasi..."
echo

# Instal library yang diperlukan
echo "Menginstal face_recognition..."
pip3 install face_recognition
if [ $? -ne 0 ]; then
    echo "Gagal menginstal face_recognition."
    read -p "Tekan Enter untuk keluar..."
    exit 1
fi

echo
echo "Menginstal mysql-connector-python..."
pip3 install mysql-connector-python
if [ $? -ne 0 ]; then
    echo "Gagal menginstal mysql-connector-python."
    read -p "Tekan Enter untuk keluar..."
    exit 1
fi

echo
echo "Menginstal numpy..."
pip3 install numpy
if [ $? -ne 0 ]; then
    echo "Gagal menginstal numpy."
    read -p "Tekan Enter untuk keluar..."
    exit 1
fi

echo
echo "Semua library berhasil diinstal!"
echo
echo "Silakan refresh halaman setup_python.php untuk melihat status instalasi."
read -p "Tekan Enter untuk keluar..."