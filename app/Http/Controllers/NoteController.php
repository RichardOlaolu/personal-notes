<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Note;

class NoteController extends Controller
{
    private Note $noteModel;
    private int $userId;

    public function __construct(Note $noteModel, int $userId)
    {
        $this->noteModel = $noteModel;
        $this->userId = $userId;
    }

    public function index(): void
    {
        $includeArchived = isset($_GET['archived']) && $_GET['archived'] === 'true';
        $notes = $this->noteModel->findByUser($this->userId, $includeArchived);
        $this->jsonResponse(['notes' => $notes], 200);
    }

    public function show(int $id): void
    {
        $note = $this->noteModel->findByIdAndUser($id, $this->userId);

        if (!$note) {
            $this->jsonResponse(['error' => 'Note not found'], 404);
            return;
        }

        $this->jsonResponse(['note' => $note], 200);
    }

    public function store(): void
    {
        $input = $this->getJsonInput();

        $title = trim($input['title'] ?? '');
        $content = trim($input['content'] ?? '');

        $errors = $this->validateNote($title, $content);
        if (!empty($errors)) {
            $this->jsonResponse(['errors' => $errors], 422);
            return;
        }

        try {
            $noteId = $this->noteModel->createNote($this->userId, $title, $content);
            $note = $this->noteModel->findById($noteId);
            $this->jsonResponse(['note' => $note, 'message' => 'Note created'], 201);
        } catch (\Exception $e) {
            $this->jsonResponse(['error' => 'Failed to create note'], 500);
        }
    }

    public function update(int $id): void
    {
        $input = $this->getJsonInput();

        $title = isset($input['title']) ? trim($input['title']) : null;
        $content = isset($input['content']) ? trim($input['content']) : null;

        $updateData = [];
        if ($title !== null) {
            if (empty($title)) {
                $this->jsonResponse(['errors' => ['title' => 'Title cannot be empty']], 422);
                return;
            }
            $updateData['title'] = $title;
        }

        if ($content !== null) {
            if (empty($content)) {
                $this->jsonResponse(['errors' => ['content' => 'Content cannot be empty']], 422);
                return;
            }
            $updateData['content'] = $content;
        }

        if (empty($updateData)) {
            $this->jsonResponse(['error' => 'No valid fields to update'], 422);
            return;
        }

        $success = $this->noteModel->updateNote($id, $this->userId, $updateData);

        if (!$success) {
            $this->jsonResponse(['error' => 'Note not found or update failed'], 404);
            return;
        }

        $note = $this->noteModel->findById($id);
        $this->jsonResponse(['note' => $note, 'message' => 'Note updated'], 200);
    }

    public function archive(int $id): void
    {
        $success = $this->noteModel->toggleArchive($id, $this->userId);

        if (!$success) {
            $this->jsonResponse(['error' => 'Note not found'], 404);
            return;
        }

        $note = $this->noteModel->findById($id);
        $message = $note['is_archived'] ? 'Note archived' : 'Note unarchived';
        $this->jsonResponse(['note' => $note, 'message' => $message], 200);
    }

    public function destroy(int $id): void
    {
        $success = $this->noteModel->deleteNote($id, $this->userId);

        if (!$success) {
            $this->jsonResponse(['error' => 'Note not found or delete failed'], 404);
            return;
        }

        $this->jsonResponse(['message' => 'Note deleted successfully'], 200);
    }

    /**
     * Send JSON response
     */
    private function jsonResponse(array $data, int $statusCode = 200): void
    {
        http_response_code($statusCode);
        header('Content-Type: application/json');
        echo json_encode($data);
        exit;
    }

    /**
     * Get JSON input from request body
     */
    private function getJsonInput(): array
    {
        $input = file_get_contents('php://input');
        return json_decode($input, true) ?? [];
    }

    /**
     * Validate note data
     */
    private function validateNote(string $title, string $content): array
    {
        $errors = [];

        if (empty($title)) {
            $errors['title'] = 'Title is required';
        } elseif (strlen($title) > 255) {
            $errors['title'] = 'Title cannot exceed 255 characters';
        }

        if (empty($content)) {
            $errors['content'] = 'Content is required';
        }

        return $errors;
    }
    }


