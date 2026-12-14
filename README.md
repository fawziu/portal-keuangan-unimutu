---
title: Portal Keuangan UNIMUTU
emoji: 🏛️
colorFrom: green
colorTo: yellow
sdk: docker
app_port: 7860
pinned: false
---

# Portal Keuangan UNIMUTU

Sistem Monitoring Keuangan Universitas Muhammadiyah Teluk Bintuni (UNIMUTU) berbasis Laravel.

- **Kas Host**: Rekening Induk Bank (tidak bergerak untuk belanja operasional harian; menerima Kredit & menyalurkan *dropping*).
- **Kas Lokal**: Kas Operasional harian (menerima *dropping* dari Kas Host dan mencatat Debet/uang keluar harian).
- **Kas Umum**: Pusat kontrol dan konsolidasi gabungan (`Kas Host + Kas Lokal`).
- **Fitur**: Buku Kas Umum, Pemindahan Dana Antarkas (*Dropping*), Rekonsiliasi Kas, Rekapitulasi Keuangan, dan 7 Laporan Otomatis (ekspor PDF & Excel).
