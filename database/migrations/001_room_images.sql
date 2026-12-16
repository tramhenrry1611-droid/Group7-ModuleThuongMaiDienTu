CREATE TABLE IF NOT EXISTS room_images (
  id INT AUTO_INCREMENT PRIMARY KEY,
  room_id INT NOT NULL,
  path VARCHAR(255) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (room_id) REFERENCES rooms(id) ON DELETE CASCADE
);

INSERT INTO room_images (room_id, path)
SELECT r.id, r.image
FROM rooms r
WHERE r.image IS NOT NULL
  AND r.image <> ''
  AND NOT EXISTS (
    SELECT 1
    FROM room_images i
    WHERE i.room_id = r.id AND i.path = r.image
  );
