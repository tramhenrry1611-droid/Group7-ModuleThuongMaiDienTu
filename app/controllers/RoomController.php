<?php
class RoomController
{
    public function __construct(private Room $rooms, private RoomImageUploader $uploader) {}

    public function home(): void
    {
        $result = $this->rooms->listPublic([], 1, 6);
        view('home', ['rooms' => $result['items']]);
    }

    public function index(): void
    {
        $filters = [];
        foreach (['q', 'location', 'min_price', 'max_price', 'min_area', 'max_area', 'sort'] as $key) {
            $value = $_GET[$key] ?? null;
            if (is_string($value) && trim($value) !== '') {
                $filters[$key] = trim($value);
            }
        }
        $page = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT);
        $result = $this->rooms->listPublic($filters, max(1, $page ?: 1));
        view('rooms/index', ['result' => $result, 'filters' => $filters]);
    }

    public function detail(): void
    {
        $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
        $room = $this->rooms->findById((int) $id, true);
        if (!$room) {
            http_response_code(404);
            view('errors/404');
            return;
        }
        view('rooms/detail', ['room' => $room]);
    }

    public function create(): void
    {
        require_role('landlord');
        view('rooms/form', ['room' => null, 'error' => null]);
    }

    public function store(): void
    {
        require_role('landlord');
        $this->requirePost();
        $paths = [];
        try {
            $paths = $this->uploader->store($_FILES['images'] ?? null);
            $id = $this->rooms->create((int) current_user()['id'], $_POST, $paths);
        } catch (InvalidArgumentException $exception) {
            $this->uploader->delete($paths);
            view('rooms/form', ['room' => $_POST, 'error' => $exception->getMessage()]);
            return;
        } catch (Throwable $exception) {
            $this->uploader->delete($paths);
            throw $exception;
        }
        redirect('landlord-rooms&created=1');
    }

    public function edit(): void
    {
        require_role('landlord');
        $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
        $room = $this->rooms->findOwned((int) $id, (int) current_user()['id']);
        if (!$room) {
            http_response_code(404);
            view('errors/404');
            return;
        }
        view('rooms/form', ['room' => $room, 'error' => null]);
    }

    public function update(): void
    {
        require_role('landlord');
        $this->requirePost();
        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
        if (!$id) {
            http_response_code(404);
            view('errors/404');
            return;
        }
        $ownerId = (int) current_user()['id'];
        $existing = $this->rooms->findOwned((int) $id, $ownerId);
        if (!$existing) {
            http_response_code(404);
            view('errors/404');
            return;
        }

        $paths = [];
        try {
            $paths = $this->uploader->store($_FILES['images'] ?? null);
            $removedPaths = $this->rooms->updateOwned(
                (int) $id,
                $ownerId,
                $_POST,
                $paths,
                is_array($_POST['remove_images'] ?? null) ? $_POST['remove_images'] : []
            );
            if ($removedPaths === false) {
                $this->uploader->delete($paths);
                http_response_code(404);
                view('errors/404');
                return;
            }
        } catch (InvalidArgumentException $exception) {
            $this->uploader->delete($paths);
            $existing = array_merge($existing, $_POST);
            view('rooms/form', ['room' => $existing, 'error' => $exception->getMessage()]);
            return;
        } catch (Throwable $exception) {
            $this->uploader->delete($paths);
            throw $exception;
        }

        $this->uploader->delete($removedPaths);
        redirect('landlord-rooms&updated=1');
    }

    public function delete(): void
    {
        require_role('landlord');
        $this->requirePost();
        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
        if (!$id) {
            http_response_code(404);
            view('errors/404');
            return;
        }
        try {
            $paths = $this->rooms->deleteOwned((int) $id, (int) current_user()['id']);
        } catch (DomainException $exception) {
            http_response_code(409);
            view('errors/message', ['message' => $exception->getMessage()]);
            return;
        }
        if ($paths === false) {
            http_response_code(404);
            view('errors/404');
            return;
        }
        $this->uploader->delete($paths);
        redirect('landlord-rooms&deleted=1');
    }

    private function requirePost(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Allow: POST');
            http_response_code(405);
            exit('Phương thức không được hỗ trợ.');
        }
    }
}
