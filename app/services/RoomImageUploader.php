<?php
class RoomImageUploader
{
    private const MAX_SIZE = 5242880;
    private const MAX_FILES = 8;
    private const MIME_EXTENSIONS = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    public function __construct(private string $directory) {}

    public function store(?array $files): array
    {
        if (!$files || !isset($files['name'])) {
            return [];
        }
        if (!is_array($files['name']) || !is_array($files['tmp_name'] ?? null)
            || !is_array($files['error'] ?? null) || !is_array($files['size'] ?? null)) {
            throw new InvalidArgumentException('Dữ liệu ảnh tải lên không hợp lệ.');
        }
        $entries = $this->normalize($files);
        if (count($entries) > self::MAX_FILES) {
            throw new InvalidArgumentException('Bạn chỉ được tải lên tối đa 8 ảnh mỗi lần.');
        }

        $validated = [];
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        foreach ($entries as $entry) {
            if ($entry['error'] === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            if ($entry['error'] !== UPLOAD_ERR_OK || !is_file($entry['tmp_name'])) {
                throw new InvalidArgumentException('Không thể nhận một trong các ảnh đã tải lên.');
            }
            if ($entry['size'] < 1 || $entry['size'] > self::MAX_SIZE) {
                throw new InvalidArgumentException('Mỗi ảnh phải có dung lượng tối đa 5 MB.');
            }
            $mime = $finfo->file($entry['tmp_name']);
            if (!isset(self::MIME_EXTENSIONS[$mime]) || @getimagesize($entry['tmp_name']) === false) {
                throw new InvalidArgumentException('Chỉ chấp nhận ảnh JPG, PNG hoặc WEBP hợp lệ.');
            }
            $validated[] = ['tmp_name' => $entry['tmp_name'], 'extension' => self::MIME_EXTENSIONS[$mime]];
        }

        if (!$validated) {
            return [];
        }
        if (!is_dir($this->directory) && !mkdir($this->directory, 0755, true) && !is_dir($this->directory)) {
            throw new RuntimeException('Không thể tạo thư mục lưu ảnh phòng.');
        }

        $stored = [];
        try {
            foreach ($validated as $file) {
                $filename = bin2hex(random_bytes(16)) . '.' . $file['extension'];
                $destination = $this->directory . DIRECTORY_SEPARATOR . $filename;
                if (!is_uploaded_file($file['tmp_name']) || !move_uploaded_file($file['tmp_name'], $destination)) {
                    throw new RuntimeException('Không thể lưu ảnh đã tải lên.');
                }
                $stored[] = 'uploads/rooms/' . $filename;
            }
        } catch (Throwable $exception) {
            $this->delete($stored);
            throw $exception;
        }
        return $stored;
    }

    public function delete(array $paths): void
    {
        foreach ($paths as $path) {
            if (!is_string($path) || !preg_match('~^uploads/rooms/[a-f0-9]{32}\.(jpg|png|webp)$~', $path)) {
                continue;
            }
            $file = $this->directory . DIRECTORY_SEPARATOR . basename($path);
            if (is_file($file) && !unlink($file)) {
                error_log('Unable to remove room image: ' . $file);
            }
        }
    }

    private function normalize(array $files): array
    {
        $entries = [];
        foreach ((array) $files['name'] as $index => $name) {
            $entries[] = [
                'name' => $name,
                'tmp_name' => (string) ($files['tmp_name'][$index] ?? ''),
                'error' => (int) ($files['error'][$index] ?? UPLOAD_ERR_NO_FILE),
                'size' => (int) ($files['size'][$index] ?? 0),
            ];
        }
        return $entries;
    }
}
