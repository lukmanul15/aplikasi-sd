# Flowchart Alur Sistem Data Siswa

## 1. FLOWCHART UTAMA - ASCII Format

```
                    [START]
                       |
                   [Login User]
                       |
              [Cek Role & Permission]
                       |
           ┌───────────┼───────────┐
           │           │           │
    [Admin/Petugas] [Guru]   [Siswa/Ortu]
           │           │           │
    [Full Access] [Limited]  [View Only]
           │           │           │
           └───────────┼───────────┘
                       |
              [Pilih Menu Data Siswa]
                       |
                  [Pilih Action]
                       |
        ┌──────────────┼──────────────┐
        │              │              │
    [Tambah]       [Edit]        [Hapus]
        │              │              │
    [Form Input]   [Load Data]    [Konfirmasi]
        │              │              │
    [Validasi]     [Form Edit]    [Soft Delete]
        │              │              │
        └──────────────┼──────────────┘
                       |
              [Proses ke Database]
                       |
               [Validasi Data]
                       |
              ┌────────┴────────┐
              │                 │
          [Valid]           [Invalid]
              │                 │
    [Simpan ke Database]  [Show Error]
              │                 │
    [Update File Storage]       │
              │                 │
    [Log Activity]              │
              │                 │
    [Success Message]           │
              │                 │
              └─────────────────┘
                       |
              [Update UI Display]
                       |
              [Integration Process]
                       |
        ┌──────────────┼──────────────┐
        │              │              │
    [Absensi]      [Nilai]      [Keuangan]
        │              │              │
    [Face Rec]   [Grade Entry] [Transaction]
        │              │              │
        └──────────────┼──────────────┘
                       |
                [AI Processing]
                       |
              [Wellness Analysis]
                       |
                    [END]
```

## 2. FLOWCHART DETAIL - Input Data Siswa

```
                [User Akses Form]
                       |
              [Cek Authentication]
                       |
              ┌────────┴────────┐
              │                 │
          [Logged In]      [Not Logged]
              │                 │
              │           [Redirect Login]
              │                 │
    [Load Form Data Siswa]      └─── [END]
              |
    [Display Form Fields]
              |
    ┌─────────┼─────────┐
    │         │         │
[NIS]    [Nama]    [Kelas] ... [Other Fields]
    │         │         │
    └─────────┼─────────┘
              |
    [User Fill Form Data]
              |
    [Submit Form (Client Side)]
              |
    [JavaScript Validation]
              |
    ┌─────────┴─────────┐
    │                   │
[Valid]            [Invalid]
    │                   │
    │            [Show Error Message]
    │                   │
    │            [Focus Error Field]
    │                   │
[Send to Server]        │
    │                   │
[PHP Validation]        │
    │                   │
[Check NIS Unique]      │
    │                   │
┌───┴───┐               │
│       │               │
[Unique] [Duplicate]    │
│       │               │
│   [Return Error]      │
│       │               │
[Process Data]          │
│                       │
[Insert to Database]    │
│                       │
[Handle File Upload]    │
│                       │
[Face Encoding Process] │
│                       │
[Log Activity]          │
│                       │
[Return Success]        │
│                       │
└───────────────────────┘
              |
    [Update Client Interface]
              |
    [Show Success Message]
              |
    [Refresh Data List]
              |
            [END]
```

## 3. FLOWCHART EDIT DATA SISWA

```
                [Select Student]
                       |
              [Load Student Data]
                       |
              [Populate Form Fields]
                       |
              [User Modify Data]
                       |
              [Submit Changes]
                       |
              [Validate Changes]
                       |
              ┌────────┴────────┐
              │                 │
          [Valid]           [Invalid]
              │                 │
              │         [Show Validation Error]
              │                 │
    [Check Data Conflicts]      │
              │                 │
    ┌─────────┴─────────┐       │
    │                   │       │
[No Conflict]      [Conflict]   │
    │                   │       │
    │           [Show Conflict Error]
    │                   │       │
[Update Database]       │       │
    │                   │       │
[Update Related Data]   │       │
    │                   │       │
[Log Changes]          │       │
    │                   │       │
[Success Response]      │       │
    │                   │       │
    └───────────────────┼───────┘
                        |
            [Update UI Display]
                        |
                     [END]
```

## 4. FLOWCHART HAPUS DATA SISWA

```
                [Select Delete Action]
                       |
              [Show Confirmation Dialog]
                       |
              [User Confirm/Cancel]
                       |
              ┌────────┴────────┐
              │                 │
          [Confirm]         [Cancel]
              │                 │
              │              [END]
              │
    [Check Related Data]
              |
    ┌─────────┴─────────┐
    │                   │
[Has Related]     [No Related]
    │                   │
[Soft Delete]     [Hard Delete]
    │                   │
[Set Status =     [DELETE FROM
 'tidak_aktif']    Database]
    │                   │
    └─────────┼─────────┘
              |
        [Log Activity]
              |
        [Success Message]
              |
        [Refresh List]
              |
            [END]
```

## 5. FLOWCHART INTEGRASI DENGAN FITUR LAIN

```
            [Data Siswa Updated]
                    |
            [Trigger Integration]
                    |
    ┌───────────────┼───────────────┐
    │               │               │
[Absensi]       [Nilai]       [Keuangan]
    │               │               │
[Update Face]   [Link Grades]  [Update Account]
[Recognition]   [to Student]   [Information]
    │               │               │
    └───────────────┼───────────────┘
                    |
            [AI Wellness Process]
                    |
    ┌───────────────┼───────────────┐
    │               │               │
[Analyze]      [Calculate]    [Generate]
[Patterns]     [Risk Score]   [Recommendations]
    │               │               │
    └───────────────┼───────────────┘
                    |
            [Update Wellness DB]
                    |
            [Notify if High Risk]
                    |
                  [END]
```

## 6. MERMAID FLOWCHART - Untuk Visualisasi Web

```mermaid
flowchart TD
    A[Start] --> B[User Login]
    B --> C{Check Role}
    C -->|Admin| D[Full Access]
    C -->|Guru| E[Limited Access]
    C -->|Siswa| F[View Only]
    
    D --> G[Choose Action]
    E --> G
    F --> H[View Data Only]
    
    G --> I{Select Action}
    I -->|Add| J[Form Input]
    I -->|Edit| K[Load Data]
    I -->|Delete| L[Confirmation]
    
    J --> M[Validate Input]
    K --> N[Edit Form]
    L --> O[Soft/Hard Delete]
    
    M --> P{Valid?}
    P -->|Yes| Q[Save to Database]
    P -->|No| R[Show Error]
    
    N --> S[Update Data]
    O --> T[Remove/Deactivate]
    
    Q --> U[File Processing]
    S --> U
    T --> U
    
    U --> V[Face Encoding]
    V --> W[Log Activity]
    W --> X[Success Message]
    
    X --> Y[Integration Process]
    Y --> Z[AI Analysis]
    Z --> AA[End]
    
    R --> G
    H --> AA
```

## 7. FLOWCHART HAK AKSES

```
                [User Request Access]
                       |
              [Authenticate User]
                       |
              ┌────────┴────────┐
              │                 │
          [Valid]           [Invalid]
              │                 │
              │           [Access Denied]
              │                 │
        [Get User Role]         │
              │                 │
    ┌─────────┼─────────┐       │
    │         │         │       │
[Admin]   [Guru]   [Siswa]     │
    │         │         │       │
[CRUD All] [Read+    [View      │
[Students] Limited]  Only]      │
    │         │         │       │
    └─────────┼─────────┘       │
              │                 │
    [Grant Appropriate Access]  │
              │                 │
              └─────────────────┘
                       |
                [Process Request]
                       |
                    [END]
```

## 8. FLOWCHART BACKUP & RECOVERY

```
            [System Maintenance]
                    |
    ┌───────────────┼───────────────┐
    │               │               │
[Daily Backup]  [Weekly Full]   [Monthly Archive]
    │               │               │
[Student Data]  [Complete DB]   [Historical Data]
    │               │               │
    └───────────────┼───────────────┘
                    |
            [Verify Backup]
                    |
            ┌───────┴───────┐
            │               │
        [Success]       [Failed]
            │               │
            │         [Retry Backup]
            │               │
    [Log Success]     [Alert Admin]
            │               │
            └───────────────┘
                    |
                  [END]
```
