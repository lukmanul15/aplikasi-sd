# AI Wellness System - Technical Summary

## 🎯 System Overview
**AI Wellness System** adalah modul kecerdasan buatan yang menganalisis data akademik, kehadiran, dan emosi siswa untuk mendeteksi siswa berisiko dan memberikan rekomendasi intervensi yang tepat sasaran.

## 🏗️ Core Architecture

### Database Schema
```sql
-- Primary tables used
siswa (id, nis, nama, kelas, status)
nilai_siswa (siswa_id, nilai, jenis_nilai, tanggal, created_at)
absensi (siswa_id, tanggal, status, keterangan)
siswa_emosi (siswa_id, tanggal, emosi, catatan)
siswa_intervensi (siswa_id, tanggal, jenis, tingkat_risiko, rekomendasi, status, created_by)
siswa_perkembangan (siswa_id, periode, akademik_skor, kehadiran_skor, emosi_skor, total_skor, narasi)
```

### Data Flow
```
Input Data → Preprocessing → AI Analysis → Scoring → Recommendations → Output
    ↓             ↓            ↓          ↓           ↓             ↓
Values      Validation    Academic   Score 0-100  Rules       Dashboard
Attendance  Normalization Attendance  Categories  Engine      Reports
Emotion     Aggregation   Emotion     Risk Level  ML Logic    Interventions
```

## 🤖 WellnessAI Class - Core Engine

### Key Methods
- **`analyzeStudent($siswa_id)`** - Main analysis method
- **`analyzeAcademic($siswa_id)`** - Academic performance analysis
- **`analyzeAttendance($siswa_id)`** - Attendance pattern analysis
- **`generateRecommendations($academic, $attendance)`** - AI-based recommendations
- **`saveInterventions($siswa_id, $recommendations, $user_id)`** - Save interventions

### Risk Assessment Algorithm
```php
// Multi-factor risk calculation
if ($akademik_skor < 60 || $kehadiran_skor < 70) {
    $risiko = 'tinggi';
} else if ($akademik_skor < 75 || $kehadiran_skor < 85) {
    $risiko = 'sedang';
} else {
    $risiko = 'rendah';
}
```

## 📊 Scoring System

### Weighted Scoring
- **Academic (60%)**: Grade averages and trends
- **Attendance (30%)**: Attendance rates and patterns
- **Emotion (10%)**: Emotional state indicators

### Trend Analysis
- **Moving Average**: 3-month periods for trend detection
- **Trend Classification**: Naik (>5% increase), Turun (<-5% decrease), Stabil (±5%)

## 🎯 Key Features

### 1. Dashboard AI Wellness
- Class overview and health monitoring
- At-risk student identification
- Trend visualization and analytics
- Filter and navigation controls

### 2. Student Detail Analysis
- Individual student profiles
- Academic and attendance deep-dive
- Automated progress reports
- Risk indicators and charts

### 3. Intervention Management
- AI-generated recommendations
- Status tracking (Baru → Diproses → Selesai)
- Filter and search capabilities
- Progress monitoring

## 🔄 System Integration

### Auto-Triggers
```php
// After attendance saved
after_attendance_saved($siswa_id) → re-analyze → update risk → notify

// After grade saved  
after_grade_saved($siswa_id) → re-analyze → check changes → generate recommendations
```

### Dashboard Integration
- Widget displaying total at-risk students
- Quick access to wellness data
- Alert notifications for high-risk students

## 🛡️ Security & Privacy

### Data Protection
- Student data anonymization during analysis
- Role-based access control
- Audit trail for all AI operations
- Encrypted data storage

### Access Control
- **Admin**: Full access to all wellness data
- **Guru**: Class-specific wellness data
- **Kepala Sekolah**: School-wide reports and analytics

## 📈 AI Algorithms

### 1. Risk Prediction Model
```php
function calculateRiskLevel($factors) {
    $risk_score = 0;
    
    // Academic risk (0-3 points)
    if ($factors['akademik'] < 60) $risk_score += 3;
    elseif ($factors['akademik'] < 75) $risk_score += 2;
    elseif ($factors['akademik'] < 85) $risk_score += 1;
    
    // Attendance risk (0-3 points)
    if ($factors['kehadiran'] < 70) $risk_score += 3;
    elseif ($factors['kehadiran'] < 85) $risk_score += 2;
    elseif ($factors['kehadiran'] < 95) $risk_score += 1;
    
    // Emotional risk (0-2 points if available)
    if (isset($factors['emosi'])) {
        if ($factors['emosi'] === 'sedih' || $factors['emosi'] === 'marah') $risk_score += 2;
        elseif ($factors['emosi'] === 'cemas') $risk_score += 1;
    }
    
    // Determine final risk level
    if ($risk_score >= 5) return 'tinggi';
    if ($risk_score >= 3) return 'sedang';
    return 'rendah';
}
```

### 2. Recommendation Engine
```php
// Academic recommendations
if ($akademik_skor < 60) {
    return [
        'jenis' => 'akademik',
        'tingkat_risiko' => 'tinggi',
        'rekomendasi' => 'Program remedial intensif dan pendampingan khusus'
    ];
}

// Attendance recommendations
if ($kehadiran_skor < 70) {
    return [
        'jenis' => 'kehadiran',
        'tingkat_risiko' => 'tinggi',
        'rekomendasi' => 'Komunikasi intensif dengan orang tua dan kunjungan rumah'
    ];
}
```

## 📊 Performance Monitoring

### Key Metrics
- **Prediction Accuracy**: Track AI prediction success rate
- **Processing Time**: Monitor analysis performance
- **Intervention Success**: Measure effectiveness of recommendations
- **Model Consistency**: Validate AI output reliability

### Maintenance Tasks
- Regular model validation with test cases
- Performance metrics logging
- Alert system for model drift
- Data quality monitoring

## 🔮 Future Enhancements

### Advanced AI Features
- **Deep Learning**: Neural networks for more accurate predictions
- **NLP Integration**: Auto-generate narrative reports
- **Predictive Analytics**: Future performance forecasting
- **Real-time Processing**: Live data analysis and alerts

### Enhanced Capabilities
- **Multi-modal Analysis**: Integrate more data sources
- **Personalized Learning**: Adaptive intervention strategies  
- **Parent Integration**: Automated parent notifications
- **Mobile Dashboard**: Real-time monitoring on mobile devices

## 🎯 Benefits

### For Teachers
- **Early Warning System**: Detect at-risk students before problems escalate
- **Data-Driven Decisions**: Objective analysis rather than subjective assessment
- **Time Efficiency**: Automated analysis and reporting
- **Targeted Interventions**: Specific recommendations for each student

### For Students
- **Personalized Support**: Tailored interventions based on individual needs
- **Proactive Help**: Early identification prevents academic failure
- **Holistic Monitoring**: Academic, attendance, and emotional well-being
- **Continuous Improvement**: Regular monitoring and adjustment

### For School Administration
- **Class Overview**: School-wide wellness monitoring
- **Resource Allocation**: Data-driven resource planning
- **Performance Tracking**: Monitor intervention effectiveness
- **Compliance**: Automated documentation and reporting

## 📝 Implementation Notes

### Requirements
- PHP 7.4+ with PDO support
- MySQL/MariaDB database
- Web server (Apache/Nginx)
- JavaScript for frontend interactivity

### Installation Steps
1. Deploy WellnessAI.php class
2. Create required database tables
3. Implement dashboard interfaces
4. Configure auto-triggers for data updates
5. Set up user permissions and access control

### Best Practices
- Regular model validation and calibration
- Secure handling of sensitive student data
- User training for proper system utilization
- Continuous monitoring of system performance

---

**This AI Wellness System transforms traditional student monitoring into an intelligent, proactive approach that helps ensure every student receives the support they need to succeed.**
