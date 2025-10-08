<?php

namespace App\Core;

use Illuminate\Database\Eloquent\Model;
use PDO;

abstract class BaseModel extends Model
{
    protected PDO $db;
    //

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM {$this->table} WHERE id = :id");
        $stmt->execute(['id' => $id]);
        $result = $stmt->fetch();
        return $result ?: null;
    }

    public function findAll(array $conditions = []): array
    {
        $query = "SELECT * FROM {$this->table}";

        if (!empty($conditions)) {
            $where = [];
            foreach (array_keys($conditions) as $key) {
                $where[] = "{$key} = :{$key}";
            }
            $query .= " WHERE " . implode(' AND ', $where);
        }

        $stmt = $this->db->prepare($query);
        $stmt->execute($conditions);
        return $stmt->fetchAll();
    }

    public function create(array $data): int
    {
        $columns = array_keys($data);
        $placeholders = array_map(fn($col) => ":{$col}", $columns);

        $query = sprintf(
            "INSERT INTO {$this->table} (%s) VALUES (%s)",
            implode(', ', $columns),
            implode(', ', $placeholders)
        );

        $stmt = $this->db->prepare($query);
        $stmt->execute($data);
        return (int) $this->db->lastInsertId();
    }

   public function update(array $attributes = [], array $options = []): bool
    {
        // For backward compatibility with your existing code
        if (func_num_args() === 2 && is_int($attributes) && is_array($options)) {
            // Old signature: update(int $id, array $data)
            $id = $attributes;
            $data = $options;

            $set = [];
            foreach (array_keys($data) as $key) {
                $set[] = "{$key} = :{$key}";
            }

            $query = "UPDATE {$this->table} SET " . implode(', ', $set) . " WHERE id = :id";
            $data['id'] = $id;

            $stmt = $this->db->prepare($query);
            return $stmt->execute($data);
        }


        return parent::update($attributes, $options);
    }

    public function delete(): ?bool
{
    // Check if this model exists and has an ID
    if (!$this->exists || !$this->getKey()) {
        return false;
    }

    // Use your custom PDO implementation
    $stmt = $this->db->prepare("DELETE FROM {$this->table} WHERE id = :id");
    return $stmt->execute(['id' => $this->getKey()]);
}

    protected function findOne(array $conditions): ?array
    {
        $where = [];
        foreach (array_keys($conditions) as $key) {
            $where[] = "{$key} = :{$key}";
        }

        $query = "SELECT * FROM {$this->table} WHERE " . implode(' AND ', $where) . " LIMIT 1";
        $stmt = $this->db->prepare($query);
        $stmt->execute($conditions);
        $result = $stmt->fetch();
        return $result ?: null;
    }
}
