-- Create attendance table for face recognition attendance system
CREATE TABLE IF NOT EXISTS `attendance` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `type` enum('in','out') NOT NULL,
  `attendance_date` datetime NOT NULL,
  `face_data` text,
  `location` varchar(255) DEFAULT NULL,
  `status` enum('present','absent','late') DEFAULT 'present',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `attendance_date` (`attendance_date`),
  KEY `type` (`type`),
  CONSTRAINT `attendance_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Add indexes for better performance
CREATE INDEX idx_user_date ON attendance(user_id, attendance_date);
CREATE INDEX idx_date_type ON attendance(attendance_date, type);

-- Insert sample data (optional)
-- INSERT INTO `attendance` (`user_id`, `type`, `attendance_date`, `face_data`, `location`, `status`) VALUES
-- (1, 'in', '2024-01-15 07:30:00', 'sample_face_data_string', '-6.2088,106.8456', 'present'),
-- (1, 'out', '2024-01-15 15:30:00', 'sample_face_data_string', '-6.2088,106.8456', 'present');
